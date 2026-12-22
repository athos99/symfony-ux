<?php

declare(strict_types=1);

namespace App\Tests\Ai;

use App\Ai\OpenRouterModelCatalog;
use App\Ai\QwenModelCatalog;
use App\Tests\Mock\ClockAwareFilesystemAdapter;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Couverture de l'adaptateur réellement utilisé en production pour les
 * catalogues de modèles : le pool `cache.app` est un `FilesystemAdapter`
 * avec une durée de vie par défaut nulle. Chaque test utilise un répertoire
 * de cache isolé pour son exécution. L'expiration est pilotée par une horloge
 * injectée : le `FilesystemAdapter` de Symfony n'acceptant pas d'horloge, les
 * tests passent par `ClockAwareFilesystemAdapter` (alimenté par un `MockClock`)
 * et ne réécrivent plus l'horodatage d'expiration dans le fichier. Les tests
 * reposant sur l'`ArrayAdapter` sont dans `ModelCatalogCacheTest`.
 */
final class ModelCatalogFilesystemCacheTest extends TestCase
{
    private MockClock $clock;
    private string $directory;

    protected function setUp(): void
    {
        $this->clock = new MockClock('2026-01-01 00:00:00', 'UTC');
        $this->directory = sys_get_temp_dir().'/symfony-ux-model-catalog-'.bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->directory)) {
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            self::assertInstanceOf(\SplFileInfo::class, $file);

            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->directory);
    }

    public function testValidCatalogResponseIsPersistedAndReusedByANewInstance(): void
    {
        $body = '{"data":[{"id":"demo/vega:free","name":"Vega (gratuit)","pricing":{"prompt":"0","completion":"0"},"architecture":{"input_modalities":["text"],"output_modalities":["text"]}}]}';
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse($body));

        $choices = (new OpenRouterModelCatalog($client, $this->adapter(), 'cle-de-test', new NullLogger()))->choices();
        self::assertSame(1, $client->getRequestsCount(), 'Le catalogue est interrogé au premier appel.');
        self::assertSame(
            [
                'openrouter/auto' => ['label' => 'Automatique', 'tools' => true],
                'demo/vega:free' => ['label' => 'OpenRouter · Vega (gratuit)', 'tools' => false],
            ],
            $choices,
        );

        // Un process ultérieur : nouvelle instance, nouvel adaptateur sur le
        // même répertoire, fournisseur qui ne répondrait plus rien d'utile.
        $reloaded = new MockHttpClient(static fn (): MockResponse => new MockResponse('{"data":[]}'));
        $again = (new OpenRouterModelCatalog($reloaded, $this->adapter(), 'cle-de-test', new NullLogger()))->choices();

        self::assertSame($choices, $again, 'La réponse valide est relue depuis le cache du répertoire.');
        self::assertSame(0, $reloaded->getRequestsCount(), 'La réponse valide n’est pas interrogée de nouveau.');

        $entries = $this->readCacheEntries();
        self::assertSame(['openrouter.models.free.'.hash('sha256', 'cle-de-test') => 0], array_map(static fn (array $entry): int => $entry['expiresAt'], $entries), 'La réponse valide est conservée sans date d’expiration.');
    }

    public function testFailedCatalogFetchIsCachedForThirtySeconds(): void
    {
        $failing = new MockHttpClient(static fn (): MockResponse => new MockResponse('', ['http_code' => 503]));
        $automatic = ['openrouter/auto' => ['label' => 'Automatique', 'tools' => true]];
        self::assertSame($automatic, (new OpenRouterModelCatalog($failing, $this->adapter(), 'cle-de-test', new NullLogger()))->choices());
        self::assertSame(1, $failing->getRequestsCount());

        $entries = $this->readCacheEntries();
        self::assertCount(1, $entries, 'L’échec est conservé sur disque, comme l’attend le catalogue.');
        $entry = array_values($entries)[0];
        self::assertSame($this->clock->now()->getTimestamp() + 30, $entry['expiresAt'], 'L’échec périme exactement trente secondes selon l’horloge injectée.');

        // Dans la fenêtre de trente secondes, la nouvelle instance relit le
        // cache sans interroger le fournisseur.
        $hit = new MockHttpClient(static fn (): MockResponse => new MockResponse('', ['http_code' => 503]));
        (new OpenRouterModelCatalog($hit, $this->adapter(), 'cle-de-test', new NullLogger()))->choices();
        self::assertSame(0, $hit->getRequestsCount(), 'L’échec n’est pas retenté avant trente secondes.');

        // Une fois l’entrée expirée — trente et une secondes plus tard sur
        // l’horloge injectée — le fournisseur est interrogé de nouveau.
        $this->clock->sleep(31);
        $retry = new MockHttpClient(static fn (): MockResponse => new MockResponse('', ['http_code' => 503]));
        self::assertSame($automatic, (new OpenRouterModelCatalog($retry, $this->adapter(), 'cle-de-test', new NullLogger()))->choices());
        self::assertSame(1, $retry->getRequestsCount(), 'L’entrée expirée est retentée.');
    }

    public function testQwenPlatformsWithTheSameApiKeyUseDistinctFilesystemEntries(): void
    {
        $client = new MockHttpClient(static fn (string $method, string $url): MockResponse => new MockResponse(
            str_contains($url, 'qwen36.example.test')
                ? '{"data":[{"id":"alpha","name":"Alpha"}]}'
                : '{"data":[{"id":"beta","name":"Beta"}]}'
        ));

        $choices = (new QwenModelCatalog($client, $this->adapter(), 'cle-partagee', 'cle-partagee', 'https://qwen36.example.test/v1', 'https://qwen38.example.test/v1', new NullLogger()))->choices();

        self::assertSame(
            ['qwen36/alpha' => ['label' => 'Qwen36 · Alpha', 'tools' => true], 'qwen38/beta' => ['label' => 'Qwen38 · Beta', 'tools' => true]],
            $choices,
            'Les deux plateformes Qwen partageant la même clé ne s’écrasent pas dans le cache.',
        );
        self::assertSame(2, $client->getRequestsCount(), 'Chaque plateforme est interrogée : il n’y a pas de collision de cache.');

        $keys = array_keys($this->readCacheEntries());
        sort($keys);
        self::assertSame(
            [
                'qwen.models.qwen36.'.hash('sha256', 'https://qwen36.example.test/v1').'.'.hash('sha256', 'cle-partagee').'.'.QwenModelCatalog::toolsFingerprint([]),
                'qwen.models.qwen38.'.hash('sha256', 'https://qwen38.example.test/v1').'.'.hash('sha256', 'cle-partagee').'.'.QwenModelCatalog::toolsFingerprint([]),
            ],
            $keys,
            'Une entrée par plateforme, distinguée par le préfixe, le baseUrl, la clé et la configuration des capacités.',
        );
        foreach ($keys as $key) {
            self::assertStringNotContainsString('cle-partagee', $key, 'La clé API ne figure jamais en clair dans la clé de cache.');
        }

        // Persistance entre deux instanciances : la seconde relit les deux
        // entrées sans interroger aucune plateforme.
        $failing = new MockHttpClient(static fn (): MockResponse => new MockResponse('', ['http_code' => 503]));
        $again = (new QwenModelCatalog($failing, $this->adapter(), 'cle-partagee', 'cle-partagee', 'https://qwen36.example.test/v1', 'https://qwen38.example.test/v1', new NullLogger()))->choices();

        self::assertSame($choices, $again);
        self::assertSame(0, $failing->getRequestsCount(), 'Les deux entrées Qwen sont relues depuis le cache du répertoire.');
    }

    public function testFilesystemCacheEntriesAreInvalidatedWhenToolsConfigurationChanges(): void
    {
        $client = new MockHttpClient(static fn (string $method, string $url): MockResponse => new MockResponse(
            str_contains($url, 'qwen36.example.test')
                ? '{"data":[{"id":"alpha","name":"Alpha"}]}'
                : '{"data":[{"id":"beta","name":"Beta"}]}'
        ));
        $enabled = ['qwen36' => true];
        $first = $this->qwenCatalog($client, $enabled)->choices();
        self::assertTrue($first['qwen36/alpha']['tools']);
        self::assertSame(2, $client->getRequestsCount(), 'Les deux plateformes sont interrogées au premier chargement.');

        $keysBefore = array_keys($this->readCacheEntries());
        $expectedFingerprint = '.'.QwenModelCatalog::toolsFingerprint($enabled);
        foreach ($keysBefore as $key) {
            self::assertStringEndsWith($expectedFingerprint, $key, 'La clé de cache intègre l’empreinte de la configuration des capacités.');
        }

        // Le répertoire de cache est partagé mais la configuration change :
        // les entrées produites avec l’ancienne définition sont ignorées.
        $disabled = ['qwen36' => false];
        $second = $this->qwenCatalog($client, $disabled)->choices();
        self::assertFalse($second['qwen36/alpha']['tools'], 'La nouvelle configuration s’applique aux entrées rechargées.');
        self::assertSame(4, $client->getRequestsCount(), 'Le changement de configuration des capacités interroge de nouveau les plateformes.');

        $keysAfter = array_keys($this->readCacheEntries());
        self::assertCount(4, $keysAfter, 'Les entrées des deux configurations coexistent sur disque, sans collision.');
    }

    private function adapter(): ClockAwareFilesystemAdapter
    {
        // Même durée de vie par défaut que le pool `cache.app` en production.
        return new ClockAwareFilesystemAdapter($this->clock, $this->directory);
    }

    /**
     * @param array<string, bool> $toolsConfiguration
     */
    private function qwenCatalog(MockHttpClient $client, array $toolsConfiguration): QwenModelCatalog
    {
        return new QwenModelCatalog(
            $client,
            $this->adapter(),
            'cle-partagee',
            'cle-partagee',
            'https://qwen36.example.test/v1',
            'https://qwen38.example.test/v1',
            new NullLogger(),
            $toolsConfiguration,
        );
    }

    /**
     * @return array<string, array{expiresAt: int}>
     */
    private function readCacheEntries(): array
    {
        $entries = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->directory, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile()) {
                continue;
            }

            $handle = fopen($file->getPathname(), 'r');
            self::assertNotFalse($handle);
            $expiresAt = (int) fgets($handle);
            $key = rawurldecode(rtrim((string) fgets($handle)));
            fclose($handle);

            $entries[$key] = ['expiresAt' => $expiresAt];
        }

        return $entries;
    }
}

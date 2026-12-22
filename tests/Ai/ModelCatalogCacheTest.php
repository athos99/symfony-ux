<?php

declare(strict_types=1);

namespace App\Tests\Ai;

use App\Ai\KiloCodeModelCatalog;
use App\Ai\OpenCodeModelCatalog;
use App\Ai\OpenRouterModelCatalog;
use App\Ai\QwenModelCatalog;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Les catalogues de modèles ne sont rafraîchis que lorsqu'une page est ouverte
 * (rafraîchissement forcé). Une réponse valide est réutilisée par les requêtes
 * IA sans être interrogée de nouveau ; une réponse sans modèle exploitable et
 * un échec sont retentés après trente secondes, et les échecs sont journalisés.
 */
final class ModelCatalogCacheTest extends TestCase
{
    public function testOpenRouterModelsAreFetchedOnceThenReusedUntilForcedRefresh(): void
    {
        $this->assertCatalogIsReusedUntilForcedRefresh(
            'OpenRouter',
            1,
            '{"data":[{"id":"demo/vega:free","name":"Vega (gratuit)","pricing":{"prompt":"0","completion":"0"},"architecture":{"input_modalities":["text"],"output_modalities":["text"]}}]}',
            static fn (MockHttpClient $client, ArrayAdapter $cache, bool $refresh): array => (new OpenRouterModelCatalog($client, $cache, 'cle-de-test', new NullLogger()))->choices($refresh),
        );
    }

    public function testKiloCodeModelsAreFetchedOnceThenReusedUntilForcedRefresh(): void
    {
        $this->assertCatalogIsReusedUntilForcedRefresh(
            'KiloCode',
            1,
            '{"data":[{"id":"demo/gratuit","name":"Démo","isFree":true,"architecture":{"input_modalities":["text"],"output_modalities":["text"]}}]}',
            static fn (MockHttpClient $client, ArrayAdapter $cache, bool $refresh): array => (new KiloCodeModelCatalog($client, $cache, 'cle-de-test', new NullLogger()))->choices($refresh),
        );
    }

    public function testOpenCodeModelsAreFetchedOnceThenReusedUntilForcedRefresh(): void
    {
        $this->assertCatalogIsReusedUntilForcedRefresh(
            'OpenCode',
            1,
            '{"data":[{"id":"demo/gratuit","name":"Démo","cost":{"text":{"input":{"price":0},"output":{"price":0}}},"modalities":{"input":["text"],"output":["text"]}}]}',
            static fn (MockHttpClient $client, ArrayAdapter $cache, bool $refresh): array => (new OpenCodeModelCatalog($client, $cache, 'cle-de-test', new NullLogger()))->choices($refresh),
        );
    }

    public function testQwenModelsAreFetchedOncePerPlatformThenReusedUntilForcedRefresh(): void
    {
        $this->assertCatalogIsReusedUntilForcedRefresh(
            'Qwen',
            2,
            '{"data":[{"id":"demo/gratuit","name":"Démo"}]}',
            static fn (MockHttpClient $client, ArrayAdapter $cache, bool $refresh): array => (new QwenModelCatalog($client, $cache, 'cle-qwen36', 'cle-qwen38', 'https://qwen36.example.test/v1', 'https://qwen38.example.test/v1', new NullLogger()))->choices($refresh),
        );
    }

    public function testFailedOpenRouterFetchIsRetriedAfterThirtySeconds(): void
    {
        $clock = new MockClock();
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse('', ['http_code' => 503]));
        $cache = new ArrayAdapter(clock: $clock);
        $makeCatalog = static fn (): OpenRouterModelCatalog => new OpenRouterModelCatalog($client, $cache, 'cle-de-test', new NullLogger());

        self::assertSame(
            [OpenRouterModelCatalog::AUTOMATIC => ['label' => 'Automatique', 'tools' => true]],
            $makeCatalog()->choices(),
        );
        self::assertSame(1, $client->getRequestsCount());

        $clock->sleep(29);
        $makeCatalog()->choices();
        self::assertSame(1, $client->getRequestsCount(), 'Un échec n’est pas retenté avant trente secondes.');

        $clock->sleep(1);
        $makeCatalog()->choices();
        self::assertSame(2, $client->getRequestsCount(), 'L’échec est retenté après trente secondes.');
    }

    public function testEmptyOpenRouterResponseIsRetriedAfterThirtySeconds(): void
    {
        $this->assertEmptyResponseIsRetriedAfterThirtySeconds(
            'OpenRouter',
            '{"data":[]}',
            1,
            static fn (MockHttpClient $client, ArrayAdapter $cache, bool $refresh): array => (new OpenRouterModelCatalog($client, $cache, 'cle-de-test', new NullLogger()))->choices($refresh),
        );
    }

    public function testFullyFilteredOpenRouterResponseIsRetriedAfterThirtySeconds(): void
    {
        $this->assertEmptyResponseIsRetriedAfterThirtySeconds(
            'OpenRouter',
            '{"data":[{"id":"demo/paid","name":"Payant","pricing":{"prompt":"0.1","completion":"0"},"architecture":{"input_modalities":["text"],"output_modalities":["text"]}}]}',
            1,
            static fn (MockHttpClient $client, ArrayAdapter $cache, bool $refresh): array => (new OpenRouterModelCatalog($client, $cache, 'cle-de-test', new NullLogger()))->choices($refresh),
        );
    }

    public function testFullyFilteredKiloCodeResponseIsRetriedAfterThirtySeconds(): void
    {
        $this->assertEmptyResponseIsRetriedAfterThirtySeconds(
            'KiloCode',
            '{"data":[{"id":"demo/paid","name":"Payant","pricing":{"prompt":"0.1","completion":"0"},"architecture":{"input_modalities":["text"],"output_modalities":["text"]}}]}',
            1,
            static fn (MockHttpClient $client, ArrayAdapter $cache, bool $refresh): array => (new KiloCodeModelCatalog($client, $cache, 'cle-de-test', new NullLogger()))->choices($refresh),
        );
    }

    public function testFullyFilteredOpenCodeResponseIsRetriedAfterThirtySeconds(): void
    {
        $this->assertEmptyResponseIsRetriedAfterThirtySeconds(
            'OpenCode',
            '{"data":[{"id":"demo/paid","name":"Payant","cost":{"text":{"input":{"price":0.1},"output":{"price":0}}},"modalities":{"input":["text"],"output":["text"]}}]}',
            1,
            static fn (MockHttpClient $client, ArrayAdapter $cache, bool $refresh): array => (new OpenCodeModelCatalog($client, $cache, 'cle-de-test', new NullLogger()))->choices($refresh),
        );
    }

    public function testEmptyQwenResponseIsRetriedAfterThirtySeconds(): void
    {
        $this->assertEmptyResponseIsRetriedAfterThirtySeconds(
            'Qwen',
            '{"data":[]}',
            2,
            static fn (MockHttpClient $client, ArrayAdapter $cache, bool $refresh): array => (new QwenModelCatalog($client, $cache, 'cle-qwen36', 'cle-qwen38', 'https://qwen36.example.test/v1', 'https://qwen38.example.test/v1', new NullLogger()))->choices($refresh),
        );
    }

    public function testFailedFetchIsLoggedWithoutExposingTheApiKey(): void
    {
        $handler = new TestHandler();
        $logger = new Logger('test', [$handler]);
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse('', ['http_code' => 503]));
        $cache = new ArrayAdapter();

        (new OpenRouterModelCatalog($client, $cache, 'cle-openrouter', $logger))->choices();
        (new KiloCodeModelCatalog($client, $cache, 'cle-kilocode', $logger))->choices();
        (new OpenCodeModelCatalog($client, $cache, 'cle-opencode', $logger))->choices();
        (new QwenModelCatalog($client, $cache, 'cle-qwen36', 'cle-qwen38', 'https://qwen36.example.test/v1', 'https://qwen38.example.test/v1', $logger))->choices();

        // Un avertissement par appel défaillant : OpenRouter, KiloCode, OpenCode
        // et un par plateforme Qwen.
        self::assertCount(5, $handler->getRecords());

        foreach (['OpenRouter', 'KiloCode', 'OpenCode', 'Qwen36', 'Qwen38'] as $provider) {
            self::assertTrue(
                $handler->hasRecordThatMatches('/'.preg_quote($provider, '/').'/', Level::Warning),
                sprintf('%s : l’échec du chargement du catalogue est journalisé en avertissement.', $provider),
            );
        }

        foreach ($handler->getRecords() as $record) {
            $serialized = json_encode([$record['message'], $record['context']], \JSON_THROW_ON_ERROR);
            foreach (['cle-openrouter', 'cle-kilocode', 'cle-opencode', 'cle-qwen36', 'cle-qwen38'] as $apiKey) {
                self::assertStringNotContainsString($apiKey, $serialized, 'La clé API ne figure jamais dans le journal.');
            }
        }
    }

    public function testQwenPlatformsSharingTheSameApiKeyUseDistinctCacheKeys(): void
    {
        $cache = new class extends ArrayAdapter {
            /** @var list<string> */
            public array $queriedKeys = [];

            /**
             * @param array<mixed>|null $metadata
             */
            public function get(string $key, callable $callback, ?float $beta = null, ?array &$metadata = null): mixed
            {
                $this->queriedKeys[] = $key;

                return parent::get($key, $callback, $beta, $metadata);
            }
        };

        $client = new MockHttpClient(static fn (string $method, string $url): MockResponse => new MockResponse(
            str_contains($url, 'qwen36.example.test')
                ? '{"data":[{"id":"alpha","name":"Alpha"}]}'
                : '{"data":[{"id":"beta","name":"Beta"}]}'
        ));

        $choices = (new QwenModelCatalog($client, $cache, 'cle-partagee', 'cle-partagee', 'https://qwen36.example.test/v1', 'https://qwen38.example.test/v1', new NullLogger()))->choices();

        self::assertSame(
            ['qwen36/alpha' => ['label' => 'Qwen36 · Alpha', 'tools' => true], 'qwen38/beta' => ['label' => 'Qwen38 · Beta', 'tools' => true]],
            $choices,
            'Les deux plateformes Qwen partageant la même clé ne s’écrasent pas dans le cache.',
        );
        self::assertSame(2, $client->getRequestsCount(), 'Chaque plateforme est interrogée : il n’y a pas de collision de cache.');

        self::assertCount(2, $cache->queriedKeys);
        self::assertNotSame($cache->queriedKeys[0], $cache->queriedKeys[1], 'Les clés de cache des deux plateformes sont distinctes.');
        self::assertStringContainsString('qwen.models.qwen36.', $cache->queriedKeys[0]);
        self::assertStringContainsString('qwen.models.qwen38.', $cache->queriedKeys[1]);

        $fingerprint = QwenModelCatalog::toolsFingerprint([]);
        foreach (['qwen36' => 'https://qwen36.example.test/v1', 'qwen38' => 'https://qwen38.example.test/v1'] as $platform => $baseUrl) {
            $key = $cache->queriedKeys['qwen36' === $platform ? 0 : 1];
            self::assertStringContainsString(\hash('sha256', $baseUrl), $key, sprintf('La clé de cache %s intègre le baseUrl de la plateforme.', $platform));
            self::assertStringNotContainsString('cle-partagee', $key, 'La clé API ne figure jamais en clair dans la clé de cache.');
            self::assertStringEndsWith('.'.$fingerprint, $key, 'La clé de cache intègre l’empreinte de la configuration des capacités.');
        }
    }

    public function testQwenToolSupportIsConfigurablePerPlatformAndModel(): void
    {
        $client = new MockHttpClient(static fn (string $method, string $url): MockResponse => new MockResponse(
            str_contains($url, 'qwen36.example.test')
                ? '{"data":[{"id":"alpha","name":"Alpha"},{"id":"beta","name":"Beta"}]}'
                : '{"data":[{"id":"gamma","name":"Gamma"}]}'
        ));

        $choices = (new QwenModelCatalog($client, new ArrayAdapter(), 'cle', 'cle', 'https://qwen36.example.test/v1', 'https://qwen38.example.test/v1', new NullLogger(), [
            'qwen36' => false,
            'qwen36/beta' => true,
        ]))->choices();

        self::assertFalse($choices['qwen36/alpha']['tools'], 'La clé plateforme désactive les outils pour tous ses modèles.');
        self::assertTrue($choices['qwen36/beta']['tools'], 'La clé modèle prime sur la clé plateforme.');
        self::assertTrue($choices['qwen38/gamma']['tools'], 'Sans entrée de configuration, la compatibilité des outils est conservée.');
    }

    public function testQwenToolSupportIsDetectedFromProviderMetadataWhenNoConfigurationExists(): void
    {
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse(
            '{"data":[
                {"id":"openrouter-style","name":"Style OpenRouter","supported_parameters":["temperature","tools"]},
                {"id":"without-tools","name":"Sans outils","supported_parameters":["temperature"]},
                {"id":"opencode-style","name":"Style OpenCode","capabilities":{"tools":{"supported":true}}},
                {"id":"opencode-disabled","name":"Outils désactivés","capabilities":{"tools":{"supported":false}}},
                {"id":"bare","name":"Sans métadonnées"}
            ]}'
        ));

        $choices = (new QwenModelCatalog($client, new ArrayAdapter(), 'cle', 'cle', 'https://qwen36.example.test/v1', 'https://qwen38.example.test/v1', new NullLogger()))->choices();

        self::assertTrue($choices['qwen36/openrouter-style']['tools'], '« supported_parameters » listant « tools » active la capacité.');
        self::assertFalse($choices['qwen36/without-tools']['tools'], 'Des métadonnées d’outils sans « tools » désactivent la capacité.');
        self::assertTrue($choices['qwen36/opencode-style']['tools'], '« capabilities.tools.supported » à true active la capacité.');
        self::assertFalse($choices['qwen36/opencode-disabled']['tools'], '« capabilities.tools.supported » à false désactive la capacité.');
        self::assertTrue($choices['qwen36/bare']['tools'], 'Sans métadonnée d’outils, les modèles restent compatibles.');
    }

    public function testQwenCacheEntriesAreInvalidatedWhenToolsConfigurationChanges(): void
    {
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse('{"data":[{"id":"alpha","name":"Alpha"}]}'));
        $cache = new ArrayAdapter();

        $enabled = $this->qwenCatalog($client, $cache, ['qwen36' => true])->choices();
        self::assertTrue($enabled['qwen36/alpha']['tools']);
        self::assertSame(2, $client->getRequestsCount(), 'Les deux plateformes sont interrogées au premier chargement.');

        // Le cache est partagé mais la configuration change : les entrées
        // produites avec l’ancienne définition ne doivent pas être réutilisées.
        $disabled = $this->qwenCatalog($client, $cache, ['qwen36' => false])->choices();
        self::assertFalse($disabled['qwen36/alpha']['tools']);
        self::assertSame(4, $client->getRequestsCount(), 'Le changement de configuration des capacités interroge de nouveau les plateformes.');

        // L’entrée correspondant à la configuration d’origine reste disponible.
        $restored = $this->qwenCatalog($client, $cache, ['qwen36' => true])->choices();
        self::assertSame($enabled, $restored);
        self::assertSame(4, $client->getRequestsCount(), 'L’entrée correspondant à la configuration d’origine est relue sans nouvel appel.');
    }

    /**
     * @param array<string, bool> $toolsConfiguration
     */
    private function qwenCatalog(MockHttpClient $client, ArrayAdapter $cache, array $toolsConfiguration): QwenModelCatalog
    {
        return new QwenModelCatalog(
            $client,
            $cache,
            'cle',
            'cle',
            'https://qwen36.example.test/v1',
            'https://qwen38.example.test/v1',
            new NullLogger(),
            $toolsConfiguration,
        );
    }

    /**
     * @param \Closure(MockHttpClient, ArrayAdapter, bool): array<string, array{label: string, tools: bool}> $requestChoices
     */
    private function assertEmptyResponseIsRetriedAfterThirtySeconds(string $label, string $body, int $fetchesPerCycle, \Closure $requestChoices): void
    {
        $clock = new MockClock();
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse($body));
        $cache = new ArrayAdapter(clock: $clock);

        $requestChoices($client, $cache, false);
        self::assertSame($fetchesPerCycle, $client->getRequestsCount(), sprintf('%s : le catalogue est interrogé au premier appel.', $label));

        $clock->sleep(29);
        $requestChoices($client, $cache, false);
        self::assertSame($fetchesPerCycle, $client->getRequestsCount(), sprintf('%s : une réponse sans modèle exploitable n’est pas retentée avant trente secondes.', $label));

        $clock->sleep(1);
        $requestChoices($client, $cache, false);
        self::assertSame(2 * $fetchesPerCycle, $client->getRequestsCount(), sprintf('%s : une réponse sans modèle exploitable est retentée après trente secondes.', $label));
    }

    /**
     * @param \Closure(MockHttpClient, ArrayAdapter, bool): array<string, array{label: string, tools: bool}> $requestChoices
     */
    private function assertCatalogIsReusedUntilForcedRefresh(string $label, int $fetchesPerRefresh, string $modelsJson, \Closure $requestChoices): void
    {
        $clock = new MockClock();
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse($modelsJson));
        $cache = new ArrayAdapter(clock: $clock);

        $requestChoices($client, $cache, false);
        self::assertSame($fetchesPerRefresh, $client->getRequestsCount(), sprintf('%s : le catalogue est interrogé au chargement de la page.', $label));

        $clock->sleep(3600);

        $requestChoices($client, $cache, false);
        self::assertSame($fetchesPerRefresh, $client->getRequestsCount(), sprintf('%s : une heure plus tard, la requête réutilise la réponse valide sans la rafraîchir.', $label));

        $requestChoices($client, $cache, true);
        self::assertSame(2 * $fetchesPerRefresh, $client->getRequestsCount(), sprintf('%s : le chargement d’une page force le rafraîchissement.', $label));
    }
}

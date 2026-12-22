<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Agent;
use App\Ai\KiloCodeModelCatalog;
use App\Ai\OpenCodeModelCatalog;
use App\Ai\OpenRouterModelCatalog;
use App\Ai\QwenModelCatalog;
use App\Kernel;
use App\Tests\Mock\StreamingAgent;
use Psr\Log\NullLogger;
use Symfony\AI\Platform\Message\Content\Text;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Contracts\Translation\TranslatorInterface;

final class TestAiControllerTest extends WebTestCase
{
    /**
     * @param array<string, mixed> $options
     * @param array<string, mixed> $server
     */
    #[\Override]
    protected static function createClient(array $options = [], array $server = []): KernelBrowser
    {
        return parent::createClient($options, $server + ['HTTP_ACCEPT_LANGUAGE' => 'fr-CH']);
    }

    public function testPageIsSuccessful(): void
    {
        $client = self::createClient();
        $client->request('GET', '/test_ai');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('title', 'Test IA');
        self::assertSelectorTextContains('title', 'symfony base');
        self::assertSelectorTextSame('#ai-language-picker + a.btn[href="/"]', 'HAL');
        self::assertSelectorExists('button[data-action="click->help#toggle"]');
        self::assertSelectorExists('dialog[data-help-target="dialog"]');
    }

    public function testAiHalRendersTheChatConsole(): void
    {
        self::createClient()->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('title', 'symfony base');
        self::assertSelectorTextContains('h1', 'HAL 9000');
        self::assertSelectorExists('textarea[data-test-ai-target="terminal"]');
        self::assertSelectorExists('#ai-model-select option[value="openrouter/auto"]');
        self::assertSelectorExists('button[data-action="click->help#toggle"]');
        self::assertSelectorExists('dialog[data-help-target="dialog"]');
    }

    public function testAgentButtonsExposeTheirPromptAsTooltip(): void
    {
        $locale = 'fr';

        foreach (['/test_ai', '/'] as $path) {
            $kernel = self::bootKernel(['environment' => 'test']);
            $client = new KernelBrowser($kernel, []);
            $client->request('GET', $path, [], [], ['HTTP_ACCEPT_LANGUAGE' => 'fr-CH']);

            self::assertTrue($client->getResponse()->isSuccessful(), sprintf('La page %s doit répondre 200.', $path));

            // Chaque bouton agent doit exposer son prompt dans data-tooltip-content
            // (pas d'attribut title natif).
            $buttons = $client->getCrawler()->filter('button[data-test-ai-target="agent"]');
            self::assertCount(4, $buttons);

            $buttons->each(static function (Crawler $node) use ($path): void {
                self::assertNotEmpty(
                    $node->attr('data-tooltip-content'),
                    sprintf(
                        'Le bouton agent "%s" sur %s doit exposer un tooltip.',
                        $node->attr('data-agent-id'),
                        $path,
                    ),
                );
                self::assertNull(
                    $node->attr('title'),
                    sprintf(
                        'Le bouton agent "%s" sur %s ne doit pas utiliser l\'attribut title natif.',
                        $node->attr('data-agent-id'),
                        $path,
                    ),
                );
            });

            // Le bouton « erudit » (courtisan) doit afficher sa description complète.
            $eruditButton = $client->getCrawler()->filter(
                'button[data-test-ai-target="agent"][data-agent-id="erudit"]',
            );
            self::assertCount(1, $eruditButton);
            $tooltip = $eruditButton->attr('data-tooltip-content') ?? '';
            self::assertStringContainsString(
                'courtisan',
                $tooltip,
                sprintf('Le tooltip de l\'agent erudit sur %s doit contenir sa description.', $path),
            );
            self::assertStringStartsWith(
                'Tu es un courtisant',
                $tooltip,
                sprintf('Le tooltip de l\'agent erudit sur %s doit commencer par sa description.', $path),
            );
        }
    }

    #[\PHPUnit\Framework\Attributes\WithEnvironmentVariable('OPENROUTER_KEY', '')]
    public function testDevelopmentToolbarHidesOnlyGenerationRequestsFromAjaxList(): void
    {
        $kernel = self::bootKernel(['environment' => 'dev', 'debug' => true]);
        $page = $kernel->handle(Request::create('/test_ai'));
        $stream = $kernel->handle(Request::create('/test_ai/stream', 'POST'));

        self::assertNotNull($stream->headers->get('X-Debug-Token'));
        $content = $page->getContent();
        self::assertIsString($content);
        self::assertSame(1, preg_match('/url\.match\(new RegExp\(("[^"]+")\)\)/', $content, $matches));
        $excludedPaths = json_decode($matches[1], flags: \JSON_THROW_ON_ERROR);
        self::assertIsString($excludedPaths);
        $pattern = '~'.$excludedPaths.'~';

        self::assertMatchesRegularExpression($pattern, '/test_ai/stream');
        self::assertMatchesRegularExpression($pattern, '/symfony-ux/public/test_ai/stream');
        self::assertMatchesRegularExpression($pattern, '/_wdt/000965');
        self::assertDoesNotMatchRegularExpression($pattern, '/test_ai/session/clear');
    }

    #[\PHPUnit\Framework\Attributes\WithEnvironmentVariable('OPENROUTER_KEY', 'cle-de-test')]
    public function testDevelopmentProfileContainsTheStreamedModelResponse(): void
    {
        $kernel = new class('dev', true) extends Kernel implements CompilerPassInterface {
            public function getCacheDir(): string
            {
                return $this->getProjectDir().'/var/cache/test-ai-profiler';
            }

            public function process(ContainerBuilder $container): void
            {
                $response = new Definition(MockResponse::class, [
                    "data: {\"choices\":[{\"delta\":{\"content\":\"Réponse du modèle de test\"},\"finish_reason\":\"stop\"}]}\n\ndata: [DONE]\n\n",
                    ['response_headers' => ['content-type: text/event-stream']],
                ]);
                $container->getDefinition('ai.platform.openrouter')
                    ->setArgument(1, new Definition(MockHttpClient::class, [$response]));
            }
        };
        $client = new KernelBrowser($kernel);
        $client->jsonRequest('POST', '/test_ai/stream', ['message' => 'Bonjour'], ['HTTP_ACCEPT' => 'text/event-stream']);

        $stream = $client->getResponse();
        self::assertSame(Response::HTTP_OK, $stream->getStatusCode());
        self::assertStringContainsString('Réponse du modèle de test', $client->getInternalResponse()->getContent());
        $token = $stream->headers->get('X-Debug-Token');
        $profilerUrl = $stream->headers->get('X-Debug-Token-Link');
        self::assertNotNull($token);
        self::assertNotNull($profilerUrl);

        $toolbar = $client->request('GET', '/_wdt/'.$token);
        self::assertSame(Response::HTTP_OK, $client->getResponse()->getStatusCode());
        self::assertCount(1, $toolbar->filter('a[href="'.$profilerUrl.'?panel=ai"]'));

        $profile = $client->request('GET', $profilerUrl.'?panel=ai');
        self::assertSame(Response::HTTP_OK, $client->getResponse()->getStatusCode());
        self::assertStringContainsString('Réponse du modèle de test', $profile->text());
    }

    public function testPageRendersTerminalAndStimulusController(): void
    {
        $client = self::createClient();
        $client->request('GET', '/test_ai');

        self::assertSelectorExists('main[data-controller~="test-ai"]');
        self::assertSelectorExists('textarea[data-test-ai-target="terminal"]');
        self::assertSelectorExists('button[data-test-ai-target="submit"]');
        self::assertSelectorExists('#ai-output');
    }

    public function testPageRendersMarkdownTranscriptScreen(): void
    {
        $client = self::createClient();
        $client->request('GET', '/test_ai');

        // Le transcript est rendu dans une zone dédiée (Markdown côté client),
        // distincte de la zone de saisie (textarea).
        self::assertSelectorExists('section[aria-labelledby="ai-conversation-label"] [data-test-ai-target="screen"][role="log"]');
        self::assertSelectorExists('section[aria-labelledby="ai-conversation-label"] textarea[data-test-ai-target="terminal"]');
    }

    public function testPageUsesTheSharedThemeWithoutHalElements(): void
    {
        self::createClient()->request('GET', '/test_ai');

        self::assertSelectorNotExists('h1');
        self::assertSelectorNotExists('[class^="hal-"], [class*=" hal-"], [data-test-ai-target="eye"], [role="timer"]');
        self::assertSelectorTextSame('#ai-status[role="status"]', 'En attente');
    }

    public function testHalPageRendersTheReactiveEye(): void
    {
        $client = self::createClient();
        $client->request('GET', '/');

        // La console HAL 9000 et son œil réactif (état initial « idle »).
        self::assertSelectorExists('.hal-console');
        self::assertSelectorCount(3, '.hal-console__grid > .hal-panel');
        self::assertSelectorExists('.hal-console__grid > aside.hal-eyepanel [data-test-ai-target="eye"][data-state="idle"]');
        self::assertSelectorNotExists('.hal-caution');
        self::assertSelectorTextSame(
            '.hal-terminal__bar #ai-status[role="status"][data-test-ai-target="status"]',
            'EN ATTENTE',
        );
    }

    public function testPageRendersTemperatureCommand(): void
    {
        $client = self::createClient();
        $client->request('GET', '/test_ai');

        // La commande de température est un curseur borné [0, 2] avec sa valeur.
        self::assertSelectorExists(
            'aside input[data-test-ai-target="temperature"][type="range"][min="0"][max="2"][step="0.1"][value="0.7"]',
        );
        self::assertSelectorTextSame('aside output[data-test-ai-target="temperatureValue"]', '0.7');
    }

    public function testPageShowsOnlyFreeChatModelsAlphabeticallyAfterAutomaticMode(): void
    {
        $crawler = self::createClient()->request('GET', '/test_ai');

        self::assertSelectorExists('#ai-model-select option[selected][value="openrouter/auto"]');
        self::assertSame(
            ['Automatique', 'OpenRouter · Aster', 'OpenRouter · Vega (gratuit)'],
            $crawler->filter('#ai-model-select option')->each(static fn (Crawler $option): string => $option->text()),
        );
    }

    public function testPageDisplaysNativeModelSelectorInSettings(): void
    {
        self::createClient()->request('GET', '/test_ai');

        self::assertSelectorTextSame('aside label[for="ai-model-select"]', 'Modèle');
        self::assertSelectorExists('aside select#ai-model-select.select');
        self::assertSelectorNotExists('button[aria-controls="ai-model-select"]');
    }

    public function testPageRefreshesTheOpenRouterCatalogEvenWhenCached(): void
    {
        $client = self::createClient();
        $model = [
            'name' => 'Modèle gratuit',
            'pricing' => ['prompt' => '0', 'completion' => '0'],
            'architecture' => ['input_modalities' => ['text'], 'output_modalities' => ['text']],
        ];
        $httpClient = new MockHttpClient([
            new MockResponse(json_encode(['data' => [$model + ['id' => 'demo/ancien:free']]], \JSON_THROW_ON_ERROR)),
            new MockResponse(json_encode(['data' => [$model + ['id' => 'demo/nouveau:free']]], \JSON_THROW_ON_ERROR)),
        ]);
        $catalog = new OpenRouterModelCatalog($httpClient, new ArrayAdapter(), 'cle-de-test', new NullLogger());
        self::getContainer()->set(OpenRouterModelCatalog::class, $catalog);
        self::assertArrayHasKey('demo/ancien:free', $catalog->choices());

        $client->request('GET', '/test_ai');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('meta[name="turbo-cache-control"][content="no-cache"]');
        self::assertSelectorExists('#ai-model-select option[value="demo/nouveau:free"]');
        self::assertSelectorNotExists('#ai-model-select option[value="demo/ancien:free"]');
        self::assertSame(2, $httpClient->getRequestsCount());
    }

    public function testStreamEndpointDoesNotRefreshTheModelCatalogs(): void
    {
        $clock = new MockClock();
        $cache = new ArrayAdapter(clock: $clock);
        // Chaque fournisseur renvoie une réponse valide (au moins un modèle) :
        // une réponse sans modèle exploitable ne serait conservée que trente
        // secondes et serait interrogée de nouveau après une heure.
        $openRouterBody = json_encode(['data' => [
            ['id' => 'demo/vega:free', 'name' => 'Vega (gratuit)', 'pricing' => ['prompt' => '0', 'completion' => '0'], 'architecture' => ['input_modalities' => ['text'], 'output_modalities' => ['text']]],
        ]], \JSON_THROW_ON_ERROR);
        $openRouterClient = new MockHttpClient(static fn (): MockResponse => new MockResponse($openRouterBody));
        $kiloCodeClient = new MockHttpClient(static fn (): MockResponse => new MockResponse('{"data":[{"id":"demo/kilo:free","name":"Kilo (gratuit)","isFree":true,"architecture":{"input_modalities":["text"],"output_modalities":["text"]}}]}'));
        $openCodeClient = new MockHttpClient(static fn (): MockResponse => new MockResponse('{"data":[{"id":"demo/code:free","name":"OpenCode (gratuit)","cost":{"text":{"input":{"price":0},"output":{"price":0}}},"modalities":{"input":["text"],"output":["text"]}}]}'));
        $qwenClient = new MockHttpClient(static fn (): MockResponse => new MockResponse('{"data":[{"id":"demo/gratuit","name":"Démo"}]}'));

        $kernel = self::bootKernel();
        self::getContainer()->set(OpenRouterModelCatalog::class, new OpenRouterModelCatalog($openRouterClient, $cache, 'cle-de-test', new NullLogger()));
        self::getContainer()->set(KiloCodeModelCatalog::class, new KiloCodeModelCatalog($kiloCodeClient, $cache, 'cle-de-test', new NullLogger()));
        self::getContainer()->set(OpenCodeModelCatalog::class, new OpenCodeModelCatalog($openCodeClient, $cache, 'cle-de-test', new NullLogger()));
        self::getContainer()->set(QwenModelCatalog::class, new QwenModelCatalog($qwenClient, $cache, 'cle-qwen36', 'cle-qwen38', 'https://qwen36.example.test/v1', 'https://qwen38.example.test/v1', new NullLogger()));

        // L'ouverture de la page interroge chaque catalogue une fois.
        $kernel->handle(Request::create('/test_ai'));
        self::assertSame(1, $openRouterClient->getRequestsCount());
        self::assertSame(1, $kiloCodeClient->getRequestsCount());
        self::assertSame(1, $openCodeClient->getRequestsCount());
        self::assertSame(2, $qwenClient->getRequestsCount());

        // Une heure plus tard, une requête IA valide le modèle depuis le cache
        // sans rafraîchir les catalogues.
        $clock->sleep(3600);

        $request = Request::create(
            '/test_ai/stream',
            'POST',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['message' => 'Bonjour', 'model' => 'demo/vega:free'], \JSON_THROW_ON_ERROR),
        );
        $response = $kernel->handle($request);
        ob_start();
        $response->sendContent();
        ob_end_clean();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame(1, $openRouterClient->getRequestsCount());
        self::assertSame(1, $kiloCodeClient->getRequestsCount());
        self::assertSame(1, $openCodeClient->getRequestsCount());
        self::assertSame(2, $qwenClient->getRequestsCount());
    }

    public function testPageKeepsAutomaticModeWhenTheCatalogIsUnavailable(): void
    {
        $client = self::createClient();
        self::getContainer()->set(OpenRouterModelCatalog::class, new OpenRouterModelCatalog(
            new MockHttpClient(new MockResponse('', ['http_code' => 503])),
            new ArrayAdapter(),
            'cle-de-test',
            new NullLogger(),
        ));
        $client->request('GET', '/test_ai');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#ai-model-select option:only-child', 'Automatique');
        self::assertSelectorTextContains('aside', 'Seul le mode automatique est disponible.');
    }

    public function testPageListsKiloCodeFreeTextModelsWithPrefix(): void
    {
        $client = self::createClient();
        self::getContainer()->set(KiloCodeModelCatalog::class, $this->kiloCodeCatalog([
            ['id' => 'kilo-auto/free', 'name' => 'Auto Free', 'isFree' => true, 'architecture' => ['input_modalities' => ['text'], 'output_modalities' => ['text']], 'supported_parameters' => ['tools']],
            ['id' => 'demo/paid', 'name' => 'Payant', 'pricing' => ['prompt' => '1', 'completion' => '1'], 'architecture' => ['input_modalities' => ['text'], 'output_modalities' => ['text']]],
        ]));

        $client->request('GET', '/test_ai');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#ai-model-select option[value="kilocode/kilo-auto/free"]');
        self::assertSelectorNotExists('#ai-model-select option[value="kilocode/demo/paid"]');
        self::assertSelectorTextContains('#ai-model-select option[value="kilocode/kilo-auto/free"]', 'Kilo');
    }

    public function testStreamEndpointRoutesKiloCodeModelToKiloCodeAgent(): void
    {
        StreamingAgent::$lastAgentName = null;

        $kernel = self::bootKernel();
        self::getContainer()->set(KiloCodeModelCatalog::class, $this->kiloCodeCatalog([
            ['id' => 'kilo-auto/free', 'name' => 'Auto Free', 'isFree' => true, 'architecture' => ['input_modalities' => ['text'], 'output_modalities' => ['text']], 'supported_parameters' => ['tools']],
        ]));

        $request = Request::create(
            '/test_ai/stream',
            'POST',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['message' => 'Bonjour', 'model' => 'kilocode/kilo-auto/free'], \JSON_THROW_ON_ERROR),
        );

        $response = $kernel->handle($request);
        ob_start();
        $response->sendContent();
        $body = (string) ob_get_clean();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame('kilocode', StreamingAgent::lastAgentName());
        self::assertSame('kilo-auto/free', StreamingAgent::lastOptions()['model']);
        self::assertStringContainsString('"model":'.json_encode('kilo-auto/free', \JSON_THROW_ON_ERROR), $body);
    }

    public function testStreamEndpointRejectsUnknownKiloCodeModel(): void
    {
        $client = self::createClient();
        self::getContainer()->set(KiloCodeModelCatalog::class, $this->kiloCodeCatalog([]));

        $client->jsonRequest('POST', '/test_ai/stream', ['message' => 'Bonjour', 'model' => 'kilocode/inconnu']);

        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        $payload = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);
        self::assertIsString($payload['error']);
        self::assertStringContainsString('Ce modèle est indisponible.', $payload['error']);
    }

    /**
     * @param list<array<string, mixed>> $records
     */
    private function kiloCodeCatalog(array $records): KiloCodeModelCatalog
    {
        return new KiloCodeModelCatalog(
            new MockHttpClient(new MockResponse(json_encode(['data' => $records], \JSON_THROW_ON_ERROR))),
            new ArrayAdapter(),
            'cle-de-test',
            new NullLogger(),
        );
    }

    public function testPageListsOpenCodeFreeTextModelsWithPrefix(): void
    {
        $client = self::createClient();
        self::getContainer()->set(OpenCodeModelCatalog::class, $this->openCodeCatalog([
            ['id' => 'big-pickle', 'name' => 'Big Pickle', 'cost' => ['text' => ['input' => ['price' => 0], 'output' => ['price' => 0]]], 'modalities' => ['input' => ['text'], 'output' => ['text']], 'capabilities' => ['tools' => ['supported' => true]]],
            ['id' => 'demo/paid', 'name' => 'Payant', 'cost' => ['text' => ['input' => ['price' => 1], 'output' => ['price' => 1]]], 'modalities' => ['input' => ['text'], 'output' => ['text']]],
        ]));

        $client->request('GET', '/test_ai');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#ai-model-select option[value="opencode/big-pickle"]');
        self::assertSelectorNotExists('#ai-model-select option[value="opencode/demo/paid"]');
        self::assertSelectorTextContains('#ai-model-select option[value="opencode/big-pickle"]', 'OpenCode');
    }

    public function testStreamEndpointRoutesOpenCodeModelToOpenCodeAgent(): void
    {
        StreamingAgent::$lastAgentName = null;

        $kernel = self::bootKernel();
        self::getContainer()->set(OpenCodeModelCatalog::class, $this->openCodeCatalog([
            ['id' => 'big-pickle', 'name' => 'Big Pickle', 'cost' => ['text' => ['input' => ['price' => 0], 'output' => ['price' => 0]]], 'modalities' => ['input' => ['text'], 'output' => ['text']], 'capabilities' => ['tools' => ['supported' => true]]],
        ]));

        $request = Request::create(
            '/test_ai/stream',
            'POST',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['message' => 'Bonjour', 'model' => 'opencode/big-pickle'], \JSON_THROW_ON_ERROR),
        );

        $response = $kernel->handle($request);
        ob_start();
        $response->sendContent();
        $body = (string) ob_get_clean();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame('opencode', StreamingAgent::lastAgentName());
        self::assertSame('big-pickle', StreamingAgent::lastOptions()['model']);
        self::assertStringContainsString('"model":'.json_encode('big-pickle', \JSON_THROW_ON_ERROR), $body);
    }

    public function testStreamEndpointRejectsUnknownOpenCodeModel(): void
    {
        $client = self::createClient();
        self::getContainer()->set(OpenCodeModelCatalog::class, $this->openCodeCatalog([]));

        $client->jsonRequest('POST', '/test_ai/stream', ['message' => 'Bonjour', 'model' => 'opencode/inconnu']);

        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        $payload = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);
        self::assertIsString($payload['error']);
        self::assertStringContainsString('Ce modèle est indisponible.', $payload['error']);
    }

    /**
     * @param list<array<string, mixed>> $records
     */
    private function openCodeCatalog(array $records): OpenCodeModelCatalog
    {
        return new OpenCodeModelCatalog(
            new MockHttpClient(new MockResponse(json_encode(['data' => $records], \JSON_THROW_ON_ERROR))),
            new ArrayAdapter(),
            'cle-de-test',
            new NullLogger(),
        );
    }

    public function testPageListsQwenModelsWithPrefix(): void
    {
        $client = self::createClient();
        self::getContainer()->set(QwenModelCatalog::class, $this->qwenCatalog(
            [['id' => 'qwen36-35b', 'name' => 'Qwen36 35B']],
            [['id' => 'qwen3-8b', 'name' => 'Qwen3 8B']],
        ));

        $client->request('GET', '/test_ai');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#ai-model-select option[value="qwen36/qwen36-35b"]');
        self::assertSelectorExists('#ai-model-select option[value="qwen38/qwen3-8b"]');
        self::assertSelectorTextContains('#ai-model-select option[value="qwen36/qwen36-35b"]', 'Qwen36');
        self::assertSelectorTextContains('#ai-model-select option[value="qwen38/qwen3-8b"]', 'Qwen38');
    }

    public function testStreamEndpointRoutesQwen36ModelToQwen36Agent(): void
    {
        StreamingAgent::$lastAgentName = null;

        $kernel = self::bootKernel();
        self::getContainer()->set(QwenModelCatalog::class, $this->qwenCatalog(
            [['id' => 'qwen36-35b', 'name' => 'Qwen36 35B']],
            [],
        ));

        $request = Request::create(
            '/test_ai/stream',
            'POST',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['message' => 'Bonjour', 'model' => 'qwen36/qwen36-35b'], \JSON_THROW_ON_ERROR),
        );

        $response = $kernel->handle($request);
        ob_start();
        $response->sendContent();
        $body = (string) ob_get_clean();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame('qwen36', StreamingAgent::lastAgentName());
        self::assertSame('qwen36-35b', StreamingAgent::lastOptions()['model']);
        self::assertStringContainsString('"model":'.json_encode('qwen36-35b', \JSON_THROW_ON_ERROR), $body);
    }

    public function testStreamEndpointRoutesQwen38ModelToQwen38Agent(): void
    {
        StreamingAgent::$lastAgentName = null;

        $kernel = self::bootKernel();
        self::getContainer()->set(QwenModelCatalog::class, $this->qwenCatalog(
            [],
            [['id' => 'qwen3-8b', 'name' => 'Qwen3 8B']],
        ));

        $request = Request::create(
            '/test_ai/stream',
            'POST',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['message' => 'Bonjour', 'model' => 'qwen38/qwen3-8b'], \JSON_THROW_ON_ERROR),
        );

        $response = $kernel->handle($request);
        ob_start();
        $response->sendContent();
        $body = (string) ob_get_clean();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame('qwen38', StreamingAgent::lastAgentName());
        self::assertSame('qwen3-8b', StreamingAgent::lastOptions()['model']);
        self::assertStringContainsString('"model":'.json_encode('qwen3-8b', \JSON_THROW_ON_ERROR), $body);
    }

    /**
     * Les plateformes Qwen n'exposent aucune capacité d'outils dans « /models »
     * tout en exécutant les appels de fonctions : le catalogue les considère
     * compatibles et un tour avec outils activés doit aboutir chez l'agent
     * correspondant plutôt qu'être rejeté par le serveur.
     */
    #[\PHPUnit\Framework\Attributes\TestWith(['qwen36/qwen36-35b', 'qwen36', 'qwen36-35b'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['qwen38/qwen3-8b', 'qwen38', 'qwen3-8b'])]
    public function testStreamEndpointAcceptsToolsForQwenModels(string $model, string $agentName, string $modelWithoutPrefix): void
    {
        StreamingAgent::$lastAgentName = null;

        $kernel = self::bootKernel();
        self::getContainer()->set(QwenModelCatalog::class, $this->qwenCatalog(
            [['id' => 'qwen36-35b', 'name' => 'Qwen36 35B']],
            [['id' => 'qwen3-8b', 'name' => 'Qwen3 8B']],
        ));

        $request = Request::create(
            '/test_ai/stream',
            'POST',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['message' => 'Bonjour', 'model' => $model, 'tools' => ['wikipedia']], \JSON_THROW_ON_ERROR),
        );

        $response = $kernel->handle($request);
        ob_start();
        $response->sendContent();
        ob_end_clean();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame($agentName, StreamingAgent::lastAgentName());
        self::assertSame($modelWithoutPrefix, StreamingAgent::lastOptions()['model']);
        self::assertSame(['wikipedia_search', 'wikipedia_article'], StreamingAgent::lastOptions()['tools']);
    }

    public function testStreamEndpointRejectsUnknownQwenModel(): void
    {
        $client = self::createClient();
        self::getContainer()->set(QwenModelCatalog::class, $this->qwenCatalog([], []));

        $client->jsonRequest('POST', '/test_ai/stream', ['message' => 'Bonjour', 'model' => 'qwen36/inconnu']);

        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        $payload = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);
        self::assertIsString($payload['error']);
        self::assertStringContainsString('Ce modèle est indisponible.', $payload['error']);
    }

    /**
     * @param list<array{id: string, name?: string}> $qwen36Records
     * @param list<array{id: string, name?: string}> $qwen38Records
     */
    private function qwenCatalog(array $qwen36Records, array $qwen38Records): QwenModelCatalog
    {
        $response36 = new MockResponse(json_encode(['data' => $qwen36Records], \JSON_THROW_ON_ERROR));
        $response38 = new MockResponse(json_encode(['data' => $qwen38Records], \JSON_THROW_ON_ERROR));

        return new QwenModelCatalog(
            new MockHttpClient([$response36, $response38]),
            new ArrayAdapter(),
            'cle-de-test-qwen36',
            'cle-de-test-qwen38',
            'https://qwen36.example.test/v1',
            'https://qwen38.example.test/v1',
            new NullLogger(),
        );
    }

    /**
     * @param non-empty-string $model
     * @param list<string>     $tools
     */
    #[\PHPUnit\Framework\Attributes\TestWith(['demo/aster', ['wikipedia'], false])]
    #[\PHPUnit\Framework\Attributes\TestWith(['demo/vega:free', [], true])]
    public function testStreamEndpointUsesSelectedModel(string $model, array $tools, bool $form): void
    {
        $kernel = self::bootKernel();
        $data = ['message' => 'Bonjour', 'model' => $model, 'tools' => $tools];
        $request = $form
            ? Request::create('/test_ai/stream', 'POST', $data)
            : Request::create('/test_ai/stream', 'POST', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($data, \JSON_THROW_ON_ERROR));

        $response = $kernel->handle($request);
        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        ob_start();
        $response->sendContent();
        $body = (string) ob_get_clean();

        self::assertSame($model, StreamingAgent::lastOptions()['model']);
        self::assertSame($model, self::getContainer()->get(OpenRouterModelCatalog::class)->getModel($model)->getName());
        self::assertStringContainsString('"model":'.json_encode($model, \JSON_THROW_ON_ERROR), $body);
    }

    /** @param list<string> $tools */
    #[\PHPUnit\Framework\Attributes\TestWith(['demo/inconnu', [], 'Ce modèle est indisponible.'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['demo/paid', [], 'Ce modèle est indisponible.'])]
    #[\PHPUnit\Framework\Attributes\TestWith([['demo/aster'], [], 'Ce modèle est indisponible.'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['demo/vega:free', ['wikipedia'], 'Ce modèle ne prend pas en charge les outils.'])]
    public function testStreamEndpointRejectsUnavailableModelOptions(mixed $model, array $tools, string $error): void
    {
        $client = self::createClient();
        $client->jsonRequest('POST', '/test_ai/stream', ['message' => 'Bonjour', 'model' => $model, 'tools' => $tools]);

        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        $payload = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);
        self::assertIsString($payload['error']);
        self::assertStringContainsString($error, $payload['error']);
    }

    public function testPageRendersAgentSelectorButtons(): void
    {
        $client = self::createClient();
        $client->request('GET', '/test_ai');

        // Le groupe Agents expose un bouton par rôle prédéfini,
        // tous inactifs par défaut (aria-pressed="false").
        foreach (Agent::all(self::getContainer()->get(TranslatorInterface::class), 'fr') as $agent) {
            self::assertSelectorExists(
                sprintf('button[data-test-ai-target="agent"][data-agent-id="%s"][aria-pressed="false"]', $agent->id),
            );
        }
    }

    public function testPageRendersAgentNamesFromPhpDefinitions(): void
    {
        $client = self::createClient();
        $client->request('GET', '/test_ai');

        // Les boutons d'agent sont générés depuis les définitions PHP (App\Agent) :
        // chaque identifiant est associé à son nom affichable.
        foreach (Agent::all(self::getContainer()->get(TranslatorInterface::class), 'fr') as $agent) {
            self::assertSelectorTextContains(
                sprintf('button[data-test-ai-target="agent"][data-agent-id="%s"]', $agent->id),
                $agent->name,
            );
        }
    }

    public function testAgentNamesAndSystemPromptsFollowTheSelectedLanguage(): void
    {
        $client = self::createClient();
        $languages = [
            ['fr', '/test_ai', 'Poète', 'Tu es un poète. Tu t’exprimes uniquement par des vers'],
            ['en', '/test_ai', 'Poet', 'You are a poet. You express yourself only in verse.'],
            ['de', '/', 'Dichter', 'Sie sind ein Dichter. Sie drücken sich nur in Versen aus.'],
            ['es', '/', 'Poeta', 'Eres un poeta. Te expresas únicamente en verso.'],
            ['pt', '/test_ai', 'Poeta', 'Você é um poeta. Expressa-se apenas em verso.'],
            ['zh', '/', '诗人', '你是一位诗人。你只用诗来表达。'],
        ];

        foreach ($languages as [$locale, $page, $name, $prompt]) {
            $client->request('GET', $page.'?lang='.$locale);

            self::assertResponseIsSuccessful();
            self::assertSelectorTextSame('button[data-agent-id="poete"]', $name);

            StreamingAgent::$lastInput = null;
            $client->jsonRequest('POST', '/test_ai/stream', ['message' => 'Bonjour', 'agent' => ' poete ']);

            self::assertResponseIsSuccessful();
            $input = StreamingAgent::lastInput();
            self::assertInstanceOf(MessageBag::class, $input);
            self::assertSame($prompt, $input->getSystemMessage()?->getContent());
        }
    }

    public function testPageRendersSessionToggleButton(): void
    {
        $client = self::createClient();
        $client->request('GET', '/test_ai');

        // Le bouton « Session » (même apparence que les boutons d'agent) active
        // la mémorisation serveur ; inactif par défaut.
        self::assertSelectorExists(
            'button[data-test-ai-target="session"][aria-pressed="false"]',
        );
        self::assertSelectorTextContains(
            'button[data-test-ai-target="session"]',
            'Session',
        );
    }

    public function testPageRendersConversationControlsInSidePanel(): void
    {
        $client = self::createClient();
        $client->request('GET', '/test_ai');

        self::assertSelectorTextSame('aside #ai-controls-label', 'Réglages');
        self::assertSelectorExists('aside button[data-test-ai-target="agent"]');
        self::assertSelectorExists('aside button[data-test-ai-target="session"]');
        self::assertSelectorCount(3, 'aside fieldset > legend');
        self::assertSelectorTextSame(
            'aside fieldset button[data-tool-id="wikipedia"][aria-pressed="false"]',
            'Wikipédia',
        );
        self::assertSelectorTextSame(
            'aside fieldset button[data-tool-id="web_page"][aria-pressed="false"]',
            'Page web',
        );
    }

    public function testStreamEndpointUsesSelectedAgentPromptAsSystemMessage(): void
    {
        StreamingAgent::$lastInput = null;

        $kernel = self::bootKernel();
        $request = Request::create(
            '/test_ai/stream',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT_LANGUAGE' => 'fr-CH'],
            (string) json_encode(['message' => 'Bonjour', 'agent' => 'expert']),
        );

        $response = $kernel->handle($request);
        ob_start();
        $response->sendContent();
        ob_end_clean();

        // Le serveur résout la description de l'agent à partir de son identifiant :
        // le message système correspond au prompt de l'agent « expert ».
        $input = StreamingAgent::lastInput();
        self::assertInstanceOf(MessageBag::class, $input);

        $system = $input->getSystemMessage();
        self::assertNotNull($system);
        $translator = self::getContainer()->get(TranslatorInterface::class);
        self::assertSame($translator->trans('prompt.expert', [], 'messages', 'fr'), $system->getContent());

        // Le message utilisateur reste la demande brute : aucune description
        // d'agent n'est injectée côté frontal.
        $user = $input->getUserMessage();
        self::assertNotNull($user);
        $content = $user->getContent();
        self::assertCount(1, $content);
        self::assertInstanceOf(Text::class, $content[0]);
        self::assertSame('Bonjour', $content[0]->getText());
    }

    public function testStreamEndpointFallsBackToDefaultPromptWithoutAgent(): void
    {
        StreamingAgent::$lastInput = null;

        $kernel = self::bootKernel();
        $request = Request::create(
            '/test_ai/stream',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT_LANGUAGE' => 'fr-CH'],
            (string) json_encode(['message' => 'Bonjour']),
        );

        $response = $kernel->handle($request);
        ob_start();
        $response->sendContent();
        ob_end_clean();

        // Sans agent sélectionné, le prompt système de démonstration est utilisé.
        $input = StreamingAgent::lastInput();
        self::assertInstanceOf(MessageBag::class, $input);
        $system = $input->getSystemMessage();
        self::assertNotNull($system);
        self::assertStringContainsString('assistant de démonstration', (string) $system->getContent());
    }

    public function testHalPageRendersFourChronometersInitialisedToZero(): void
    {
        $client = self::createClient();
        $client->request('GET', '/');

        // Quatre chronomètres 7 segments dans le pupitre de gauche,
        // initialement à zéro (HH:MM:SS.CC).
        foreach (['chronoAnalyse', 'chronoReponse', 'chronoTotal', 'chronoSession'] as $target) {
            self::assertSelectorExists(
                sprintf('[data-test-ai-target="%s"][role="timer"]', $target),
            );
            self::assertSelectorTextContains(
                sprintf('[data-test-ai-target="%s"]', $target),
                '00:00:00.00',
            );
        }
    }

    public function testPageRendersModelTelemetryInSidePanel(): void
    {
        $client = self::createClient();
        $client->request('GET', '/test_ai');

        $telemetry = 'aside section[aria-labelledby="ai-telemetry-label"]';
        self::assertSelectorTextSame($telemetry.' h3', 'Télémétrie du modèle');
        self::assertSelectorTextSame($telemetry.' [data-test-ai-target="model"]', '—');
        self::assertSelectorTextSame($telemetry.' [data-test-ai-target="tokensIn"]', '0');
        self::assertSelectorTextSame($telemetry.' [data-test-ai-target="tokensOut"]', '0');
        self::assertSelectorTextSame($telemetry.' [data-test-ai-target="speed"]', '0.0');
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('temperatureProvider')]
    public function testStreamEndpointForwardsBoundedTemperature(float $input, float $expected): void
    {
        StreamingAgent::$lastOptions = [];

        $kernel = self::bootKernel();
        $request = Request::create(
            '/test_ai/stream',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            (string) json_encode(['message' => 'Bonjour', 'temperature' => $input]),
        );

        $response = $kernel->handle($request);
        self::assertStringStartsWith('text/event-stream', (string) $response->headers->get('Content-Type'));

        ob_start();
        $response->sendContent();
        ob_end_clean();

        $options = StreamingAgent::lastOptions();
        self::assertArrayHasKey('temperature', $options);
        self::assertSame($expected, $options['temperature']);
    }

    /**
     * @return iterable<string, array{0: float, 1: float}>
     */
    public static function temperatureProvider(): iterable
    {
        yield 'valeur normale' => [1.3, 1.3];
        yield 'borne haute dépassée' => [5.0, 2.0];
        yield 'borne basse dépassée' => [-1.0, 0.0];
    }

    /**
     * @param list<string> $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('toolsProvider')]
    public function testStreamEndpointExposesOnlySelectedTools(mixed $input, array $expected, bool $form = false): void
    {
        $kernel = self::bootKernel();
        $request = $form
            ? Request::create('/test_ai/stream', 'POST', ['message' => 'Bonjour', 'tools' => $input])
            : Request::create(
                '/test_ai/stream',
                'POST',
                server: ['CONTENT_TYPE' => 'application/json'],
                content: json_encode(['message' => 'Bonjour', 'tools' => $input], \JSON_THROW_ON_ERROR),
            );

        $response = $kernel->handle($request);
        ob_start();
        $response->sendContent();
        ob_end_clean();

        self::assertSame($expected, StreamingAgent::lastOptions()['tools']);
    }

    /**
     * @return iterable<string, array{0: mixed, 1: list<string>, 2?: bool}>
     */
    public static function toolsProvider(): iterable
    {
        yield 'aucun outil' => [[], []];
        yield 'Wikipédia seule' => [['wikipedia'], ['wikipedia_search', 'wikipedia_article']];
        yield 'page web seule' => [['web_page'], ['scraper']];
        yield 'outils combinés' => [
            ['web_page', 'wikipedia', 'wikipedia', 'wikipedia_article', ['type' => 'function']],
            ['wikipedia_search', 'wikipedia_article', 'scraper'],
        ];
        yield 'valeur non valide' => ['web_page', []];
        yield 'formulaire' => [['web_page', 'inconnu'], ['scraper'], true];
    }

    public function testStreamEndpointReturnsServerSentEvents(): void
    {
        // EventStreamResponse est une StreamedResponse que le client WebTestCase ne
        // tamponne pas : on gère la requête directement via le noyau pour capturer
        // le corps généré par le callback de streaming.
        $kernel = self::bootKernel();
        $request = Request::create(
            '/test_ai/stream',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            (string) json_encode(['message' => 'Bonjour']),
        );

        $response = $kernel->handle($request);
        self::assertStringStartsWith('text/event-stream', (string) $response->headers->get('Content-Type'));

        ob_start();
        $response->sendContent();
        $body = (string) ob_get_clean();

        // Le corps contient les événements SSE « message » (fragments Turbo Stream)
        // et l'événement final « done ».
        self::assertStringContainsString('event: message', $body);
        self::assertStringContainsString('event: done', $body);
        self::assertStringContainsString('turbo-stream', $body);
        self::assertStringContainsString('Bonjour, monde !', $body);
        self::assertSame([], StreamingAgent::lastOptions()['tools']);
    }

    public function testStreamEndpointEmitsUsageTelemetry(): void
    {
        $kernel = self::bootKernel();
        $request = Request::create(
            '/test_ai/stream',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            (string) json_encode(['message' => 'Bonjour']),
        );

        $response = $kernel->handle($request);
        ob_start();
        $response->sendContent();
        $body = (string) ob_get_clean();

        // L'événement « usage » transporte le modèle et le bilan des tokens.
        self::assertStringContainsString('event: usage', $body);

        $usage = null;
        foreach (explode("\n\n", $body) as $chunk) {
            if (str_contains($chunk, 'event: usage')) {
                foreach (explode("\n", $chunk) as $line) {
                    if (str_starts_with($line, 'data:')) {
                        $usage = json_decode(substr($line, 5), true);
                    }
                }
            }
        }

        self::assertIsArray($usage);
        self::assertSame('openrouter/auto', $usage['model']);
        self::assertSame(12, $usage['prompt']);
        self::assertSame(34, $usage['completion']);
        self::assertSame(46, $usage['total']);
    }

    /**
     * @param list<string> $selected
     * @param list<string> $used
     * @param list<string> $urls
     */
    #[\PHPUnit\Framework\Attributes\TestWith([
        ['wikipedia', 'web_page'],
        ['Wikipédia', 'Page web'],
        ['https://fr.wikipedia.org/wiki/Berne', 'https://example.org/'],
    ])]
    #[\PHPUnit\Framework\Attributes\TestWith([['web_page'], [], []])]
    #[\PHPUnit\Framework\Attributes\TestWith([['wikipedia'], ['Wikipédia'], []])]
    public function testStreamEndpointReportsToolCallsAndReferenceUrls(array $selected, array $used, array $urls): void
    {
        $kernel = self::bootKernel();
        $request = Request::create('/test_ai/stream', 'POST', ['message' => 'Bonjour', 'tools' => $selected]);
        $response = $kernel->handle($request);
        ob_start();
        $response->sendContent();
        $body = (string) ob_get_clean();

        self::assertSame(1, preg_match('/event: references\ndata: ([^\n]+)\n\nevent: done\n/', $body, $matches));
        self::assertSame(
            ['tools' => $used, 'urls' => $urls],
            json_decode($matches[1], true, flags: \JSON_THROW_ON_ERROR),
        );
    }

    public function testStreamEndpointIncludesSessionHistoryInContext(): void
    {
        StreamingAgent::$lastInput = null;

        $kernel = self::bootKernel();
        $request = Request::create(
            '/test_ai/stream',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT_LANGUAGE' => 'fr-CH'],
            (string) json_encode(['message' => 'Question 2', 'agent' => 'expert', 'session' => true]),
        );
        $session = new Session(new MockArraySessionStorage());
        $session->set('test_ai.history', [
            ['user' => 'Question 1', 'assistant' => 'Réponse 1'],
        ]);
        $request->setSession($session);

        $response = $kernel->handle($request);
        ob_start();
        $response->sendContent();
        ob_end_clean();

        // Contexte reconstruit : système (agent) + historique (user/assistant) +
        // question courante, soit 4 messages.
        $input = StreamingAgent::lastInput();
        self::assertInstanceOf(MessageBag::class, $input);
        $messages = $input->getMessages();
        self::assertCount(4, $messages);

        $system = $input->getSystemMessage();
        self::assertNotNull($system);
        $translator = self::getContainer()->get(TranslatorInterface::class);
        self::assertSame($translator->trans('prompt.expert', [], 'messages', 'fr'), $system->getContent());

        $historyUser = $messages[1]->getContent();
        self::assertIsArray($historyUser);
        self::assertInstanceOf(Text::class, $historyUser[0]);
        self::assertSame('Question 1', $historyUser[0]->getText());

        $currentUser = $messages[3]->getContent();
        self::assertIsArray($currentUser);
        self::assertInstanceOf(Text::class, $currentUser[0]);
        self::assertSame('Question 2', $currentUser[0]->getText());
    }

    public function testStreamEndpointRecordsTurnInSessionWhenEnabled(): void
    {
        StreamingAgent::$lastInput = null;

        $kernel = self::bootKernel();
        $request = Request::create(
            '/test_ai/stream',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            (string) json_encode(['message' => 'Bonjour', 'session' => true]),
        );
        $session = new Session(new MockArraySessionStorage());
        $request->setSession($session);

        $response = $kernel->handle($request);
        ob_start();
        $response->sendContent();
        ob_end_clean();

        // Le tour (requête + réponse) est enregistré dans la session.
        $history = $session->get('test_ai.history');
        self::assertIsArray($history);
        self::assertCount(1, $history);
        $turn = $history[0];
        self::assertIsArray($turn);
        self::assertSame('Bonjour', $turn['user']);
        self::assertSame('Bonjour, monde !', $turn['assistant']);
    }

    public function testStreamEndpointIgnoresSessionWhenDisabled(): void
    {
        StreamingAgent::$lastInput = null;

        $kernel = self::bootKernel();
        $request = Request::create(
            '/test_ai/stream',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            (string) json_encode(['message' => 'Bonjour', 'session' => false]),
        );
        $session = new Session(new MockArraySessionStorage());
        $session->set('test_ai.history', [
            ['user' => 'Ancienne question', 'assistant' => 'Ancienne réponse'],
        ]);
        $request->setSession($session);

        $response = $kernel->handle($request);
        ob_start();
        $response->sendContent();
        ob_end_clean();

        // Sans session : contexte système + question courante uniquement, et
        // l'historique préexistant reste inchangé.
        $input = StreamingAgent::lastInput();
        self::assertInstanceOf(MessageBag::class, $input);
        self::assertCount(2, $input->getMessages());
        self::assertSame(
            [['user' => 'Ancienne question', 'assistant' => 'Ancienne réponse']],
            $session->get('test_ai.history'),
        );
    }

    public function testSessionClearEndpointEmptiesHistory(): void
    {
        $kernel = self::bootKernel();
        $request = Request::create('/test_ai/session/clear', 'POST');
        $session = new Session(new MockArraySessionStorage());
        $session->set('test_ai.history', [
            ['user' => 'Question', 'assistant' => 'Réponse'],
        ]);
        $request->setSession($session);

        $response = $kernel->handle($request);

        self::assertSame(Response::HTTP_NO_CONTENT, $response->getStatusCode());
        self::assertSame([], $session->get('test_ai.history', []));
    }

    public function testBothConsolesRenderAllLanguageFlags(): void
    {
        $client = self::createClient([], ['HTTP_ACCEPT_LANGUAGE' => 'it-CH']);
        $expected = [
            'fr' => ['fr', 'Français'],
            'en' => ['gb', 'English'],
            'de' => ['de', 'Deutsch'],
            'es' => ['es', 'Español'],
            'pt' => ['pt', 'Português'],
            'zh' => ['cn', '中文'],
        ];

        foreach (['/test_ai' => '#ai-language-picker', '/' => '.hal-language-picker'] as $page => $picker) {
            $client->request('GET', $page);

            self::assertResponseIsSuccessful();
            self::assertSelectorExists('meta[name="turbo-refresh-method"][content="morph"]');
            self::assertSelectorExists('#ai-console[data-controller~="test-ai"]');
            self::assertSelectorCount(6, $picker.' a[hreflang]');
            self::assertSelectorCount(1, $picker.' a[aria-current="true"]');
            self::assertSelectorExists($picker.' a[hreflang="fr"][aria-current="true"]');

            foreach ($expected as $code => [$flag, $name]) {
                $link = sprintf('%s a[lang="%s"][hreflang="%s"][href="?lang=%s"][data-turbo-action="replace"][data-turbo-prefetch="false"]', $picker, $code, $code, $code);
                self::assertSelectorExists(sprintf('%s > img[src="/img/flags/%s.png"][alt="%s"]', $link, $flag, $name));
                self::assertSelectorTextSame($link, '');
            }
        }
    }

    public function testPageUsesSupportedBrowserLanguageByDefault(): void
    {
        $client = self::createClient([], ['HTTP_ACCEPT_LANGUAGE' => 'it-CH, de-CH;q=0.9']);
        $client->request('GET', '/test_ai');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="de"]');
        self::assertSelectorExists('#ai-language-picker summary img[src="/img/flags/de.png"]');
        self::assertSelectorExists('#ai-language-picker a[hreflang="de"][aria-current="true"]');
    }

    public function testPageUsesLanguageFromQueryParameterAndPersistsItAcrossConsoles(): void
    {
        $client = self::createClient([], ['HTTP_ACCEPT_LANGUAGE' => 'de-CH']);
        $client->request('GET', '/test_ai?lang=en');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#ai-language-picker summary img[src="/img/flags/gb.png"]');
        self::assertSelectorExists('#ai-language-picker a[hreflang="en"][aria-current="true"]');
        self::assertSelectorTextContains('title', 'AI Test');

        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="en"]');
        self::assertSelectorExists('.hal-language-picker a[hreflang="en"][aria-current="true"]');
    }
}

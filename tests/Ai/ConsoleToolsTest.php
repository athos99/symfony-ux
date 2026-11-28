<?php

declare(strict_types=1);

namespace App\Tests\Ai;

use App\Ai\WebPageHttpClientFactory;
use Symfony\AI\Agent\Agent;
use Symfony\AI\Agent\Toolbox\Source\Source;
use Symfony\AI\Agent\Toolbox\Source\SourceCollection;
use Symfony\AI\Platform\Bridge\OpenRouter\Factory;
use Symfony\AI\Platform\Result\Stream\Delta\TextDelta;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ConsoleToolsTest extends KernelTestCase
{
    public function testSymfonyAiExecutesBothToolsBeforeStreamingItsAnswer(): void
    {
        $container = self::getContainer();
        $container->set('test_ai.wikipedia.client', new MockHttpClient([
            static function (string $method, string $url): MockResponse {
                self::assertSame('GET', $method);
                self::assertStringStartsWith('https://fr.wikipedia.org/w/api.php?', $url);
                self::assertStringContainsString('srsearch=Berne', $url);

                return new MockResponse('{"query":{"search":[{"title":"Berne"}]}}');
            },
            static function (string $method, string $url): MockResponse {
                self::assertSame('GET', $method);
                self::assertStringStartsWith('https://fr.wikipedia.org/w/api.php?', $url);
                self::assertStringContainsString('titles=Berne', $url);

                return new MockResponse('{"query":{"pages":{"1":{"title":"Berne","extract":"Article de test sur Berne."}}}}');
            },
        ]));
        $container->set('app.test_ai.web_page_http_client', new WebPageHttpClientFactory()(new MockHttpClient(
            new MockResponse('<!doctype html><title>Page de test</title><body>Contenu de la page.</body>'),
        )));
        $toolbox = $container->get('ai.toolbox.default');

        $toolRound = $this->completionChunk([
            'tool_calls' => [
                [
                    'index' => 0,
                    'id' => 'call_wikipedia',
                    'function' => ['name' => 'wikipedia_search', 'arguments' => '{"query":"Berne"}'],
                ],
                [
                    'index' => 1,
                    'id' => 'call_article',
                    'function' => ['name' => 'wikipedia_article', 'arguments' => '{"title":"Berne"}'],
                ],
                [
                    'index' => 2,
                    'id' => 'call_page',
                    'function' => ['name' => 'scraper', 'arguments' => '{"url":"https://1.1.1.1/"}'],
                ],
            ],
        ], 'tool_calls');
        $answerRound = $this->completionChunk(['content' => 'Les deux sources ont été consultées.'], 'stop');

        $platform = Factory::createPlatform('test-key', new MockHttpClient([$toolRound, $answerRound]));
        $agent = new Agent($platform, 'openrouter/auto', toolbox: $toolbox, includeSources: true);
        $execution = $agent->call('Consulte les deux sources.', [
            'stream' => true,
            'tools' => ['wikipedia_search', 'wikipedia_article', 'scraper'],
        ]);

        $text = '';
        foreach ($execution->asStream() as $delta) {
            if ($delta instanceof TextDelta) {
                $text .= $delta->getText();
            }
        }

        self::assertSame('Les deux sources ont été consultées.', $text);
        $firstRequest = $toolRound->getRequestOptions()['body'];
        self::assertIsString($firstRequest);
        self::assertStringContainsString('"name":"wikipedia_search"', $firstRequest);
        self::assertStringContainsString('"name":"wikipedia_article"', $firstRequest);
        self::assertStringContainsString('"name":"scraper"', $firstRequest);
        $secondRequest = $answerRound->getRequestOptions()['body'];
        self::assertIsString($secondRequest);
        self::assertStringContainsString(' - Berne', $secondRequest);
        self::assertStringContainsString('Article de test sur Berne.', $secondRequest);
        self::assertStringContainsString('Contenu de la page.', $secondRequest);

        $sources = $execution->getMetadata()->get('sources');
        self::assertInstanceOf(SourceCollection::class, $sources);
        self::assertSame(
            ['https://fr.wikipedia.org/wiki/Berne', 'https://1.1.1.1/'],
            array_map(static fn (Source $source): string => $source->getReference(), $sources->all()),
        );
    }

    public function testWebPageClientBlocksPrivateRedirects(): void
    {
        $transport = new MockHttpClient(new MockResponse('', [
            'http_code' => 302,
            'response_headers' => ['location: http://127.0.0.1/'],
        ]));
        $client = new WebPageHttpClientFactory()($transport);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('127.0.0.1');
        $client->request('GET', 'https://1.1.1.1/')->getContent();
    }

    public function testWebPageClientCapsDownloadSize(): void
    {
        $transport = new MockHttpClient(new MockResponse(str_repeat('a', 1_048_577)));
        $client = new WebPageHttpClientFactory()($transport);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('1 Mio');
        $client->request('GET', 'https://1.1.1.1/')->getContent();
    }

    /**
     * @param array<string, mixed> $delta
     */
    private function completionChunk(array $delta, string $finishReason): MockResponse
    {
        $chunk = json_encode([
            'choices' => [['delta' => $delta, 'finish_reason' => $finishReason]],
        ], \JSON_THROW_ON_ERROR);

        return new MockResponse("data: $chunk\n\ndata: [DONE]\n\n", [
            'response_headers' => ['content-type: text/event-stream'],
        ]);
    }
}

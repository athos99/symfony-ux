<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AiHalHomeTest extends WebTestCase
{
    public function testHomePageIsSuccessful(): void
    {
        $client = self::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'HAL 9000');
        self::assertSame('app_ai_hal', $client->getRequest()->attributes->get('_route'));
        self::assertSelectorExists('.hal-language-picker a[href="?lang=en"]');
        self::assertSelectorTextSame('header a.hal-agent.hal-header__classic[href="/test_ai"]', 'classic');
    }

    public function testFormerHalUrlIsNotFound(): void
    {
        self::createClient()->request('GET', '/ai_hal');

        self::assertResponseStatusCodeSame(404);
    }

    public function testHomePageContainsSiteNameInTitle(): void
    {
        $client = self::createClient();
        $client->request('GET', '/');

        self::assertSelectorTextContains('title', 'symfony base');
    }

    public function testHomePageRendersFaviconLink(): void
    {
        $client = self::createClient();
        $client->request('GET', '/');

        self::assertSelectorExists('link[rel="icon"]');
    }

    public function testHomePageUsesTheConsoleLanguage(): void
    {
        $client = self::createClient();
        $client->request('GET', '/', server: ['HTTP_ACCEPT_LANGUAGE' => 'fr-CH']);

        $locale = $client->getRequest()->getLocale();
        self::assertSame('fr', $locale);
        self::assertSelectorExists('html[lang="fr"]');
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Behat\Context;

use App\Ai\QwenModelCatalog;
use App\Kernel;
use App\Tests\Mock\StreamingAgent;
use Behat\Behat\Context\Context;
use Behat\Hook\AfterScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\BrowserKit\Response as BrowserKitResponse;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpKernel\Kernel as HttpKernel;

final class SiteContext implements Context
{
    private ?KernelBrowser $client = null;

    private ?Crawler $crawler = null;

    #[Given("je suis sur la page d'accueil du site")]
    public function jeSuisSurLaPageDAccueilDuSite(): void
    {
        $this->client = new KernelBrowser(new Kernel('test', true));
        $this->client->catchExceptions(false);
        $this->client->request('GET', '/', server: ['HTTP_ACCEPT_LANGUAGE' => 'fr-CH']);
        $this->crawler = $this->client->getCrawler();
    }

    #[Then('le code de statut de la réponse devrait être :code')]
    public function leCodeDeStatutDeLaReponseDevraitEtre(string $code): void
    {
        $status = $this->client()?->getResponse()->getStatusCode();
        $expected = (int) $code;

        if ($status !== $expected) {
            throw new \RuntimeException(sprintf('Le code de statut est "%d", "%d" attendu.', $status ?? 0, $expected));
        }
    }

    #[Then('le titre de la page devrait contenir :texte')]
    public function leTitreDeLaPageDevraitContenir(string $texte): void
    {
        $title = $this->crawler()->filter('title');

        if (0 === $title->count()) {
            throw new \RuntimeException('La page ne possède aucun élément "title".');
        }

        $contenu = trim($title->text());

        if (!str_contains($contenu, $texte)) {
            throw new \RuntimeException(sprintf('Le titre "%s" ne contient pas "%s".', $contenu, $texte));
        }
    }

    #[Then('le corps de la page devrait contenir :texte')]
    public function leCorpsDeLaPageDevraitContenir(string $texte): void
    {
        $body = $this->crawler()->filter('body');

        if (0 === $body->count()) {
            throw new \RuntimeException('La page ne possède aucun élément "body".');
        }

        if (!str_contains($body->text(), $texte)) {
            throw new \RuntimeException(sprintf('Le corps de la page ne contient pas "%s".', $texte));
        }
    }

    #[Then('le favicon du site devrait être identique à :chemin')]
    public function leFaviconDuSiteDevraitEtreIdentiqueA(string $chemin): void
    {
        $icone = $this->crawler()->filter('link[rel="icon"]');

        if (0 === $icone->count()) {
            throw new \RuntimeException('La page ne déclare aucun favicon.');
        }

        $href = $icone->first()->attr('href');

        if (null === $href || '' === $href) {
            throw new \RuntimeException('Le favicon ne possède aucune URL.');
        }

        $reference = $this->client()?->getKernel()->getProjectDir().'/'.ltrim($chemin, '/');

        if (!is_file($reference)) {
            throw new \RuntimeException(sprintf('Le fichier de référence "%s" est introuvable.', $reference));
        }

        $referenceContent = file_get_contents($reference);

        if (false === $referenceContent) {
            throw new \RuntimeException(sprintf('Le fichier de référence "%s" est illisible.', $reference));
        }

        $iconPath = $this->resolvePublicPath($href);

        if (null === $iconPath) {
            throw new \RuntimeException(sprintf('Le favicon "%s" est introuvable dans le répertoire public.', $href));
        }

        $iconContent = file_get_contents($iconPath);

        if (false === $iconContent) {
            throw new \RuntimeException(sprintf('Le favicon "%s" est illisible.', $iconPath));
        }

        if (!hash_equals($referenceContent, $iconContent)) {
            throw new \RuntimeException(sprintf('Le favicon "%s" est différent de "%s".', $href, $chemin));
        }
    }

    #[Then('la locale de la page devrait être :locale')]
    public function laLocaleDeLaPageDevraitEtre(string $locale): void
    {
        $request = $this->client()?->getRequest();

        if (null === $request) {
            throw new \RuntimeException('Aucune requête n\'a été effectuée.');
        }

        if ($request->getLocale() !== $locale) {
            throw new \RuntimeException(sprintf('La locale de la requête est "%s", "%s" attendue.', $request->getLocale(), $locale));
        }

        $html = $this->crawler()->filter('html');

        if (0 === $html->count()) {
            throw new \RuntimeException('La page ne possède aucun élément "html".');
        }

        $lang = $html->attr('lang') ?? '';
        $expected = str_replace('_', '-', $locale);

        if (0 !== strcasecmp($lang, $expected)) {
            throw new \RuntimeException(sprintf('La langue HTML est "%s", "%s" attendue.', $lang, $expected));
        }
    }

    #[Then('le site devrait utiliser Tailwind CSS')]
    public function leSiteDevraitUtiliserTailwindCss(): void
    {
        $css = $this->stylesheetContents();

        if ('' === $css) {
            throw new \RuntimeException('Aucune feuille de style du build n\'a pu être chargée.');
        }

        if (!str_contains($css, '@layer theme') || !str_contains($css, '@layer utilities')) {
            throw new \RuntimeException('La feuille de style ne contient pas les couches générées par Tailwind CSS.');
        }
    }

    #[Then('les assets devraient être servis depuis le répertoire :chemin')]
    public function lesAssetsDevraientEtreServisDepuisLeRepertoire(string $chemin): void
    {
        $prefix = rtrim($chemin, '/').'/';

        $stylesheet = $this->crawler()->filter('link[rel="stylesheet"][href*="'.$prefix.'"]');
        $script = $this->crawler()->filter('script[type="module"][src*="'.$prefix.'"]');

        if (0 === $stylesheet->count()) {
            throw new \RuntimeException(sprintf('Aucune feuille de style n\'est servie depuis "%s".', $chemin));
        }

        if (0 === $script->count()) {
            throw new \RuntimeException(sprintf('Aucun module JavaScript n\'est servi depuis "%s".', $chemin));
        }
    }

    #[Then('la version de PHP devrait être au moins :version')]
    public function laVersionDePhpDevraitEtreAuMoins(string $version): void
    {
        $this->assertVersionAtLeast(PHP_VERSION, $version, 'PHP');
    }

    #[Then('la version de Symfony devrait être au moins :version')]
    public function laVersionDeSymfonyDevraitEtreAuMoins(string $version): void
    {
        $this->assertVersionAtLeast(HttpKernel::VERSION, $version, 'Symfony');
    }

    #[Then('le corps de la page doit utiliser la couleur de base du thème')]
    public function leCorpsDeLaPageDoitUtiliserLaCouleurDeBaseDuTheme(): void
    {
        $body = $this->crawler()->filter('body');

        if (0 === $body->count()) {
            throw new \RuntimeException('La page ne possède aucun élément "body".');
        }

        $classes = $body->attr('class') ?? '';

        if (1 !== preg_match('/(?:^|\s)bg-base-100(?:\s|$)/', $classes)) {
            throw new \RuntimeException(sprintf('Le corps de la page n\'utilise pas la couleur de base du thème (classes : "%s").', $classes));
        }
    }

    #[Then('la couleur de fond doit être un beige très clair')]
    public function laCouleurDeFondDoitEtreUnBeigeTresClair(): void
    {
        $colors = $this->themeVariable('--color-base-100');

        if ([] === $colors) {
            throw new \RuntimeException('La couleur de base du thème "--color-base-100" est introuvable.');
        }

        $color = trim((string) end($colors));

        if (1 !== preg_match('/^#([0-9a-f]{6})$/i', $color, $hex)) {
            throw new \RuntimeException(sprintf('La couleur de base du thème "%s" n\'est pas un code hexadécimal exploitable.', $color));
        }

        $red = (int) hexdec(substr($hex[1], 0, 2));
        $green = (int) hexdec(substr($hex[1], 2, 2));
        $blue = (int) hexdec(substr($hex[1], 4, 2));

        if ($red < 230 || $green < 230 || $blue < 230) {
            throw new \RuntimeException(sprintf('La couleur de base "%s" n\'est pas assez claire.', $color));
        }

        if ($red < $green || $green < $blue || $red - $blue < 3) {
            throw new \RuntimeException(sprintf('La couleur de base "%s" n\'est pas un beige.', $color));
        }
    }

    #[Then('la page devrait déclarer une balise viewport adaptée au responsive')]
    public function laPageDevraitDeclarerUneBaliseViewportAdapteeAuResponsive(): void
    {
        $viewport = $this->crawler()->filter('meta[name="viewport"]');

        if (0 === $viewport->count()) {
            throw new \RuntimeException('La page ne déclare aucune balise "meta[name=viewport]".');
        }

        $content = $viewport->first()->attr('content') ?? '';

        if (!str_contains($content, 'width=device-width')) {
            throw new \RuntimeException(sprintf('La balise viewport "%s" n\'est pas adaptée au responsive.', $content));
        }
    }

    #[Given('la console IA dispose d\'un catalogue de modèles Qwen')]
    public function laConsoleIADisposeDUnCatalogueDeModelesQwen(): void
    {
        $client = new KernelBrowser(new Kernel('test', true));
        $client->catchExceptions(false);
        $client->getKernel()->boot();
        // Sans redémarrage entre deux requêtes, la surcharge du catalogue Qwen
        // subsiste du GET de la page jusqu'au POST du flux SSE.
        $client->disableReboot();

        $client->getContainer()->set(QwenModelCatalog::class, new QwenModelCatalog(
            new MockHttpClient([
                new MockResponse((string) json_encode(['data' => [['id' => 'qwen36-35b', 'name' => 'Qwen36 35B']]], \JSON_THROW_ON_ERROR)),
                new MockResponse((string) json_encode(['data' => []], \JSON_THROW_ON_ERROR)),
            ]),
            new ArrayAdapter(),
            'cle-de-test-qwen36',
            'cle-de-test-qwen38',
            'https://qwen36.example.test/v1',
            'https://qwen38.example.test/v1',
            new NullLogger(),
        ));

        $this->client = $client;
    }

    #[When('j\'ouvre la console IA')]
    public function jOuvreLaConsoleIa(): void
    {
        $this->clientRequis()->request('GET', '/test_ai', server: ['HTTP_ACCEPT_LANGUAGE' => 'fr-CH']);
        $this->crawler = $this->clientRequis()->getCrawler();
    }

    #[Then('le modèle ":modele" y est proposé avec le support des outils')]
    public function leModeleYEstProposeAvecLeSupportDesOutils(string $modele): void
    {
        $option = $this->crawler()->filter(sprintf('#ai-model-select option[value="%s"]', $modele));

        if (0 === $option->count()) {
            throw new \RuntimeException(sprintf('Le sélecteur de modèles ne propose pas "%s".', $modele));
        }

        if ('true' !== $option->first()->attr('data-tools')) {
            throw new \RuntimeException(sprintf('Le modèle "%s" n\'est pas marqué comme compatible avec les outils.', $modele));
        }
    }

    #[When('j\'envoie le message ":message" au modèle ":modele" avec l\'outil ":outil"')]
    public function jEnvoieLeMessageAuModeleAvecLOutil(string $message, string $modele, string $outil): void
    {
        StreamingAgent::$lastAgentName = null;
        StreamingAgent::$lastOptions = [];

        $this->clientRequis()->request(
            'POST',
            '/test_ai/stream',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT_LANGUAGE' => 'fr-CH'],
            content: (string) json_encode(['message' => $message, 'model' => $modele, 'tools' => [$outil]], \JSON_THROW_ON_ERROR),
        );
    }

    #[Then('la demande est acceptée sans erreur de support des outils')]
    public function laDemandeEstAccepteeSansErreurDeSupportDesOutils(): void
    {
        // Le corps capturé du flux SSE est conservé par la réponse interne
        // de BrowserKit (getContent() d'une StreamedResponse renverrait false).
        $response = $this->client()?->getInternalResponse();

        if (!$response instanceof BrowserKitResponse) {
            throw new \RuntimeException('Aucune réponse n\'a été reçue du flux SSE.');
        }

        if (200 !== $response->getStatusCode()) {
            throw new \RuntimeException(sprintf('Le code de statut est "%d", "200" attendu.', $response->getStatusCode()));
        }

        $type = $response->getHeader('content-type');
        if (!\is_string($type) || !str_starts_with($type, 'text/event-stream')) {
            throw new \RuntimeException(sprintf('Le type de contenu est "%s", "text/event-stream" attendu.', json_encode($type, \JSON_THROW_ON_ERROR)));
        }

        $body = $response->getContent();

        if (str_contains($body, 'Ce modèle ne prend pas en charge les outils')) {
            throw new \RuntimeException('Le serveur a rejeté les outils pour ce modèle.');
        }

        if (!str_contains($body, 'Bonjour, monde') || !str_contains($body, 'event: done')) {
            throw new \RuntimeException('Le flux SSE ne contient pas la réponse simulée jusqu\'à l\'événement final.');
        }
    }

    #[Then('les fonctions de l\'outil ":outil" sont transmises au modèle ":plateforme"')]
    public function lesFonctionsDeLOutilSontTransmisesAuModele(string $outil, string $plateforme): void
    {
        $attendu = match ($outil) {
            'wikipedia' => ['wikipedia_search', 'wikipedia_article'],
            'web_page' => ['scraper'],
            default => throw new \RuntimeException(sprintf('Outil inconnu : "%s".', $outil)),
        };

        if ($plateforme !== StreamingAgent::lastAgentName()) {
            throw new \RuntimeException(sprintf('La demande a été traitée par "%s", "%s" attendu.', var_export(StreamingAgent::lastAgentName(), true), $plateforme));
        }

        $transmises = StreamingAgent::lastOptions()['tools'] ?? null;
        if ($attendu !== $transmises) {
            throw new \RuntimeException(sprintf('Les fonctions transmises sont "%s", "%s" attendu.', json_encode($transmises, \JSON_THROW_ON_ERROR), json_encode($attendu, \JSON_THROW_ON_ERROR)));
        }
    }

    #[AfterScenario]
    public function shutdownKernel(): void
    {
        if ($this->client instanceof KernelBrowser) {
            $this->client->getKernel()->shutdown();
        }

        $this->client = null;
        $this->crawler = null;
    }

    private function client(): ?KernelBrowser
    {
        return $this->client;
    }

    private function clientRequis(): KernelBrowser
    {
        if (!$this->client instanceof KernelBrowser) {
            throw new \RuntimeException('Aucun navigateur n\'a été initialisé.');
        }

        return $this->client;
    }

    private function crawler(): Crawler
    {
        if (!$this->crawler instanceof Crawler) {
            throw new \RuntimeException('Aucune page du site n\'a été ouverte.');
        }

        return $this->crawler;
    }

    /**
     * @return list<string>
     */
    private function themeVariable(string $name): array
    {
        preg_match_all('/'.preg_quote($name, '/').'\s*:\s*([^;]+)/', $this->stylesheetContents(), $matches);

        return $matches[1];
    }

    private function stylesheetContents(): string
    {
        $contents = [];

        foreach ($this->crawler()->filter('link[rel="stylesheet"]') as $node) {
            if (!$node instanceof \DOMElement) {
                continue;
            }

            $href = $node->getAttribute('href');

            if ('' === $href) {
                continue;
            }

            $path = $this->resolvePublicPath($href);

            if (null === $path) {
                continue;
            }

            $css = file_get_contents($path);

            if (false !== $css) {
                $contents[] = $css;
            }
        }

        return implode("\n", $contents);
    }

    private function assertVersionAtLeast(string $actual, string $minimum, string $label): void
    {
        if (version_compare($actual, $minimum, '<')) {
            throw new \RuntimeException(sprintf('La version %s est "%s", "%s" ou supérieure attendue.', $label, $actual, $minimum));
        }
    }

    private function resolvePublicPath(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);

        if (!is_string($path)) {
            return null;
        }

        $projectDir = $this->client()?->getKernel()->getProjectDir();

        if (null === $projectDir) {
            return null;
        }

        $candidate = $projectDir.'/public/'.ltrim($path, '/');

        return is_file($candidate) ? $candidate : null;
    }
}

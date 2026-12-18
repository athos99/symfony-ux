<?php

declare(strict_types=1);

namespace App\Controller;

use App\Agent;
use App\Ai\KiloCodeModelCatalog;
use App\Ai\OpenCodeModelCatalog;
use App\Ai\OpenRouterModelCatalog;
use App\Ai\QwenModelCatalog;
use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Agent\Execution\Update\Progress;
use Symfony\AI\Agent\Toolbox\Source\SourceCollection;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Result\Stream\Delta\TextDelta;
use Symfony\AI\Platform\Result\ToolCall;
use Symfony\AI\Platform\TokenUsage\TokenUsageInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\EventStreamResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ServerEvent;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Démonstration d'un terminal de chat IA.
 *
 * La page affiche un « terminal » (textarea) dans lequel la demande de
 * l'utilisateur et la réponse du modèle s'affichent au fil de l'eau.
 *
 * Le streaming repose sur trois briques Symfony UX :
 *  - un endpoint SSE (Server-Sent Events) qui interroge l'agent IA et pousse
 *    des fragments de Turbo Stream au fur et à mesure de leur génération ;
 *  - des Turbo Streams (balises <turbo-stream>) qui mettent à jour le DOM ;
 *  - un contrôleur Stimulus qui ouvre la connexion avec fetch(), lit le flux
 *    SSE et injecte chaque fragment via renderStreamMessage() de Turbo.
 */
final class TestAiController extends AbstractController
{
    /**
     * Prompt système utilisé lorsqu'aucun agent n'est sélectionné.
     */
    private const string DEFAULT_SYSTEM_PROMPT_KEY = 'prompt.default';

    /**
     * Clé de session stockant l'historique des tours (requête + réponse).
     */
    private const string SESSION_KEY = 'test_ai.history';

    /**
     * Clé de session stockant la langue choisie pour l'interface.
     */
    private const string LOCALE_SESSION_KEY = '_ai_locale';

    /**
     * Paramètre de requête permettant de forcer la langue de l'interface.
     */
    private const string LOCALE_QUERY_PARAM = 'lang';

    /**
     * Langues disponibles pour le sélecteur, avec leur code, nom et drapeau.
     *
     * @var list<array{code: string, name: string, flag: string}>
     */
    private const array LANGUAGES = [
        ['code' => 'fr', 'name' => 'Français', 'flag' => '🇫🇷'],
        ['code' => 'en', 'name' => 'Anglais', 'flag' => '🇬🇧'],
        ['code' => 'de', 'name' => 'Allemand', 'flag' => '🇩🇪'],
        ['code' => 'es', 'name' => 'Espagnol', 'flag' => '🇪🇸'],
        ['code' => 'pt', 'name' => 'Portugais', 'flag' => '🇵🇹'],
        ['code' => 'zh', 'name' => 'Chinois', 'flag' => '🇨🇳'],
    ];

    private const array TOOLS = [
        'wikipedia' => ['label' => 'Wikipédia', 'names' => ['wikipedia_search', 'wikipedia_article']],
        'web_page' => ['label' => 'Page web', 'names' => ['scraper']],
    ];

    /**
     * Page de la démo : affiche le terminal de chat.
     *
     * La liste des agents (identifiant, nom, description) est définie côté PHP
     * dans {@see Agent::all()} et transmise à la vue : le frontal ne reçoit que
     * les identifiants et les noms.
     */
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route('/test_ai', name: 'app_test_ai')]
    public function index(Request $request, OpenRouterModelCatalog $openRouter, KiloCodeModelCatalog $kiloCode, OpenCodeModelCatalog $openCode, QwenModelCatalog $qwen): Response
    {
        $locale = $this->resolveLocale($request);
        $request->setLocale($locale);

        return $this->renderTerminal('test_ai/index.html.twig', $locale, $openRouter, $kiloCode, $openCode, $qwen);
    }

    #[Route('/ai_hal', name: 'app_ai_hal', methods: ['GET'])]
    public function ai_hal(Request $request, OpenRouterModelCatalog $openRouter, KiloCodeModelCatalog $kiloCode, OpenCodeModelCatalog $openCode, QwenModelCatalog $qwen): Response
    {
        $locale = $this->resolveLocale($request);
        $request->setLocale($locale);

        return $this->renderTerminal('ai_hal/index.html.twig', $locale, $openRouter, $kiloCode, $openCode, $qwen);
    }

    /**
     * Endpoint de streaming SSE.
     *
     * Chaque fragment de texte généré par l'agent est encapsulé dans un
     * ServerEvent SSE dont la donnée est un Turbo Stream « update ». Le client
     * (Stimulus) reçoit ces événements et les transmet à Turbo, qui met à jour
     * la zone de sortie.
     *
     * Astuce importante : on remplace la session par une session « factice »
     * (MockArraySessionStorage) pendant le streaming. Sinon Symfony tenterait
     * de sauvegarder la session APRÈS que les en-têtes HTTP ont été envoyés,
     * ce qui provoque l'erreur « headers already sent ».
     */
    #[Route('/test_ai/stream', name: 'app_test_ai_stream', methods: ['POST'])]
    public function streamResponse(
        Request $request,
        #[Autowire(service: 'ai.agent.default')] AgentInterface $default,
        #[Autowire(service: 'ai.agent.kilocode')] AgentInterface $kilocode,
        #[Autowire(service: 'ai.agent.opencode')] AgentInterface $opencode,
        #[Autowire(service: 'ai.agent.qwen36')] AgentInterface $qwen36,
        #[Autowire(service: 'ai.agent.qwen38')] AgentInterface $qwen38,
        OpenRouterModelCatalog $openRouter,
        KiloCodeModelCatalog $kiloCode,
        OpenCodeModelCatalog $openCode,
        QwenModelCatalog $qwen,
    ): Response {
        // Détermine la langue de l'interface (session, paramètre ou navigateur).
        $locale = $this->resolveLocale($request);
        $request->setLocale($locale);
        // On lit la demande envoyée par le client (JSON: {"message": "..."}),
        // avec repli sur un champ de formulaire classique.
        $message = $this->extractMessage($request);

        // Température du modèle (0.0 → 2.0), bornée côté serveur.
        $temperature = $this->extractTemperature($request);
        $tools = $this->extractTools($request);
        $data = json_decode($request->getContent(), true);
        $model = (\is_array($data) ? $data['model'] ?? null : null) ?? $request->request->all()['model'] ?? OpenRouterModelCatalog::AUTOMATIC;
        $options = ['stream' => true, 'max_tokens' => 1024, 'temperature' => $temperature, 'tools' => $tools];

        // Le modèle choisi est routé vers l'agent de la plateforme correspondante :
        // les identifiants préfixés `kilocode/` ou `opencode/` visent l'agent du
        // fournisseur, les autres l'agent OpenRouter. Le préfixe est retiré avant
        // l'appel au fournisseur.
        $aiAgent = $default;
        $modelOption = $model;
        if (\is_string($model)) {
            foreach ([KiloCodeModelCatalog::PREFIX => $kilocode, OpenCodeModelCatalog::PREFIX => $opencode, QwenModelCatalog::PREFIX_QWEN36 => $qwen36, QwenModelCatalog::PREFIX_QWEN38 => $qwen38] as $prefix => $gatewayAgent) {
                if (str_starts_with($model, $prefix)) {
                    $aiAgent = $gatewayAgent;
                    $modelOption = substr($model, strlen($prefix));
                    break;
                }
            }
        }

        if (OpenRouterModelCatalog::AUTOMATIC !== $model) {
            $choices = $openRouter->choices() + $kiloCode->choices() + $openCode->choices() + $qwen->choices();
            $choice = \is_string($model) ? $choices[$model] ?? null : null;
            if (null === $choice) {
                return $this->json(['error' => 'Ce modèle est indisponible. Rechargez la console ou sélectionnez un autre modèle.'], Response::HTTP_BAD_REQUEST);
            }

            if ([] !== $tools && !$choice['tools']) {
                return $this->json(['error' => 'Ce modèle ne prend pas en charge les outils. Désactivez-les ou choisissez un autre modèle.'], Response::HTTP_BAD_REQUEST);
            }

            $options['model'] = $modelOption;
        }

        // Agent sélectionné par le frontal (identifiant technique). La description
        // (prompt système) est résolue côté serveur à partir de {@see Agent::all()} :
        // le client ne transmet que la valeur de l'agent, jamais sa description.
        $agent = Agent::find($this->extractAgent($request));
        $systemPrompt = $this->translator->trans(self::DEFAULT_SYSTEM_PROMPT_KEY, [], 'messages', $locale);
        if ($agent instanceof Agent) {
            $systemPrompt = $this->translator->trans('prompt.'.$agent->id, [], 'messages', $locale);
        }

        // Mode session : le client indique s'il faut activer la mémorisation
        // (bouton « Session » de l'en-tête). La gestion de la session est
        // entièrement côté serveur, via la session Symfony.
        $sessionEnabled = $this->extractSessionEnabled($request);

        // On lit l'historique de la session (requêtes + réponses) AVANT de
        // neutraliser la session pour le streaming.
        $actualSession = $request->getSession();
        $history = $sessionEnabled ? $this->getHistory($actualSession) : [];

        // En mode session, on démarre la session AVANT le streaming : le cookie
        // de session est ainsi envoyé avec les en-têtes de la réponse, ce qui
        // permet de la sauvegarder en fin de flux sans « headers already sent ».
        if ($sessionEnabled) {
            $actualSession->start();
        }

        // Construction du contexte envoyé au modèle : description de l'agent
        // (message système), puis les tours enregistrés de la session, et enfin
        // la question courante de l'utilisateur.
        $messages = new MessageBag(Message::forSystem($systemPrompt));
        foreach ($history as $turn) {
            $messages->add(Message::ofUser($turn['user']));
            $messages->add(Message::ofAssistant($turn['assistant']));
        }
        $messages->add(Message::ofUser($message));

        // On neutralise la session le temps du streaming (voir docblock).
        $request->setSession(new Session(new MockArraySessionStorage()));

        return new EventStreamResponse(function () use ($request, $actualSession, $aiAgent, $message, $options, $messages, $sessionEnabled, $locale) {
            // On restaure la vraie session à l'intérieur du générateur, une fois
            // la réponse partie.
            $request->setSession($actualSession);

            // Appel de l'agent en mode streamé : l'Execution est paresseuse,
            // les fragments arrivent au fur et à mesure. On plafonne max_tokens
            // pour rester dans un budget raisonnable et éviter les erreurs 402
            // des plateformes à crédits limités. La température est transmise
            // telle quelle au modèle (option standard de Symfony AI).
            $execution = null;
            $accumulated = '';
            $usedTools = [];
            try {
                $execution = $aiAgent->call($messages, $options);

                $execution->onProgress(static function (Progress $progress) use (&$usedTools): void {
                    $call = $progress->getPayload();
                    if (Progress::STAGE_TOOL_CALL !== $progress->getStage() || !$call instanceof ToolCall) {
                        return;
                    }

                    foreach (self::TOOLS as $id => $tool) {
                        if (\in_array($call->getName(), $tool['names'], true)) {
                            $usedTools[$id] = $tool['label'];

                            return;
                        }
                    }
                });

                foreach ($execution->asStream() as $delta) {
                    // On ne s'intéresse qu'aux fragments de texte (et non aux
                    // fragments de « réflexion » ou d'outils).
                    if (!$delta instanceof TextDelta) {
                        continue;
                    }

                    $accumulated .= $delta->getText();

                    // On pousse un Turbo Stream « update » qui remplace le contenu
                    // de #ai-output par le texte cumulé. Le client le rend via Turbo.
                    // ServerEvent(data, type) : le 2e argument est le type d'événement.
                    yield new ServerEvent(
                        $this->renderBlockView('test_ai/_stream.html.twig', 'update', [
                            'text' => $accumulated,
                            'locale' => $locale,
                        ]),
                        'message',
                    );
                }
            } catch (\Throwable $e) {
                // En cas d'erreur (crédits épuisés, réseau, modèle indisponible…),
                // on pousse un message d'erreur dans le terminal plutôt qu'une page
                // d'erreur HTML inexploitable par le client SSE.
                $accumulated = $this->translator->trans('hal.error', ['%message%' => $e->getMessage()], 'messages', $locale);
                yield new ServerEvent(
                    $this->renderBlockView('test_ai/_stream.html.twig', 'update', [
                        'text' => $accumulated,
                        'locale' => $locale,
                    ]),
                    'message',
                );
            }

            // Fin du tour : on enregistre la requête et la réponse dans la session
            // (uniquement si le mode session est actif). La session ayant déjà été
            // démarrée avant le streaming, on la sauvegarde explicitement ici.
            if ($sessionEnabled) {
                $history = $this->getHistory($actualSession);
                $history[] = ['user' => $message, 'assistant' => $accumulated];
                $actualSession->set(self::SESSION_KEY, $history);
                $actualSession->save();
            }

            // Télémétrie finale : modèle employé et bilan des tokens (émis = prompt,
            // reçus = complétion). Ces métadonnées sont agrégées par la plateforme
            // pendant la consommation du flux et exposées via getMetadata(). Le client
            // en déduit le débit (tokens reçus par seconde) à partir de ses chronomètres.
            $metadata = $execution?->getMetadata();
            $tokenUsage = $metadata?->get('token_usage');
            yield new ServerEvent((string) json_encode([
                'model' => $tokenUsage instanceof TokenUsageInterface ? $tokenUsage->getModel() : null,
                'prompt' => $tokenUsage instanceof TokenUsageInterface ? $tokenUsage->getPromptTokens() : null,
                'completion' => $tokenUsage instanceof TokenUsageInterface ? $tokenUsage->getCompletionTokens() : null,
                'total' => $tokenUsage instanceof TokenUsageInterface ? $tokenUsage->getTotalTokens() : null,
            ]), 'usage');

            yield new ServerEvent(json_encode([
                'tools' => array_values($usedTools),
                'urls' => $this->referenceUrls($metadata?->get('sources')),
            ], \JSON_THROW_ON_ERROR | \JSON_INVALID_UTF8_SUBSTITUTE), 'references');

            // Événement final : marque la fin du streaming côté client.
            yield new ServerEvent(
                $this->renderBlockView('test_ai/_stream.html.twig', 'end', [
                    'locale' => $locale,
                ]),
                'done',
            );
        });
    }

    /**
     * @return list<string>
     */
    private function referenceUrls(mixed $sources): array
    {
        if (!$sources instanceof SourceCollection) {
            return [];
        }

        $urls = [];
        foreach ($sources as $source) {
            $url = $source->getReference();
            $parts = parse_url($url);
            if (isset($parts['host'], $parts['scheme'])
                && \in_array(strtolower($parts['scheme']), ['http', 'https'], true)
                && !isset($parts['user'])) {
                $urls[] = $url;
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * Efface l'historique de la session (bouton « Effacer »).
     */
    #[Route('/test_ai/session/clear', name: 'app_test_ai_session_clear', methods: ['POST'])]
    public function clearSession(Request $request): Response
    {
        $session = $request->getSession();
        $session->remove(self::SESSION_KEY);
        $session->save();

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    private function renderTerminal(string $template, string $locale, OpenRouterModelCatalog $openRouter, KiloCodeModelCatalog $kiloCode, OpenCodeModelCatalog $openCode, QwenModelCatalog $qwen): Response
    {
        // Traduit les noms d'agents pour l'affichage frontal.
        $translatedAgents = [];
        foreach (Agent::all() as $agent) {
            $translatedAgents[] = [
                'id' => $agent->id,
                'name' => $this->translator->trans('agent.'.$agent->id, [], 'messages', $locale),
            ];
        }

        // Traduit les libellés des outils.
        $translatedTools = [];
        foreach (self::TOOLS as $id => $tool) {
            $translatedTools[$id] = [
                'label' => $this->translator->trans($tool['label'], [], 'messages', $locale),
                'names' => $tool['names'],
            ];
        }

        return $this->render($template, [
            'locale' => $locale,
            'languages' => self::LANGUAGES,
            'agents' => $translatedAgents,
            'tools' => $translatedTools,
            'models' => $qwen->choices(refresh: true) + $openRouter->choices(refresh: true) + $kiloCode->choices(refresh: true) + $openCode->choices(refresh: true),
        ]);
    }

    /**
     * Détermine la locale de l'interface :
     *  1. paramètre de requête `?lang=xx` (sauvegardé en session) ;
     *  2. valeur stockée en session (`_ai_locale`) ;
     *  3. repli sur la locale par défaut du site (`fr`).
     *
     * La détection de la langue du navigateur est faite côté client (JavaScript)
     * pour mettre à jour l'affichage du sélecteur sans rechargement.
     */
    private function resolveLocale(Request $request): string
    {
        $session = $request->getSession();

        // 1. Paramètre de requête : on le persiste en session.
        $queryLang = $request->query->get(self::LOCALE_QUERY_PARAM);
        if ($queryLang && $this->isSupportedLocale($queryLang)) {
            $session->set(self::LOCALE_SESSION_KEY, $queryLang);

            return $queryLang;
        }

        // 2. Valeur en session.
        $sessionLang = $session->get(self::LOCALE_SESSION_KEY);
        if (\is_string($sessionLang) && $this->isSupportedLocale($sessionLang)) {
            return $sessionLang;
        }

        // 3. Repli sur la locale par défaut du site (fr).
        return 'fr';
    }

    /**
     * Indique si un code de langue est parmi les langues supportées.
     */
    private function isSupportedLocale(string $locale): bool
    {
        return array_any(self::LANGUAGES, fn (array $language): bool => $language['code'] === $locale);
    }

    /**
     * Extrait la demande du client (corps JSON ou champ de formulaire).
     */
    private function extractMessage(Request $request): string
    {
        $content = $request->getContent();
        if ('' !== $content) {
            $data = json_decode($content, true);
            if (\is_array($data) && isset($data['message']) && \is_string($data['message'])) {
                return trim($data['message']);
            }
        }

        return trim((string) $request->request->get('message', ''));
    }

    /**
     * Extrait l'identifiant de l'agent choisi (corps JSON ou champ de formulaire).
     * Retourne null lorsqu'aucun agent n'est fourni.
     */
    private function extractAgent(Request $request): ?string
    {
        $content = $request->getContent();
        if ('' !== $content) {
            $data = json_decode($content, true);
            if (\is_array($data) && isset($data['agent']) && \is_string($data['agent'])) {
                return $data['agent'];
            }
        }

        $agent = $request->request->get('agent');

        return \is_string($agent) && '' !== $agent ? $agent : null;
    }

    /**
     * @return list<string>
     */
    private function extractTools(Request $request): array
    {
        $data = json_decode($request->getContent(), true);
        $selected = (\is_array($data) ? $data['tools'] ?? null : null) ?? $request->request->all()['tools'] ?? [];
        if (!\is_array($selected) || !array_is_list($selected)) {
            return [];
        }

        $names = [];
        foreach (self::TOOLS as $id => $tool) {
            if (\in_array($id, $selected, true)) {
                $names = [...$names, ...$tool['names']];
            }
        }

        return $names;
    }

    /**
     * Indique si le mode session est actif (corps JSON ou champ de formulaire).
     */
    private function extractSessionEnabled(Request $request): bool
    {
        $content = $request->getContent();
        if ('' !== $content) {
            $data = json_decode($content, true);
            if (\is_array($data) && isset($data['session'])) {
                return (bool) $data['session'];
            }
        }

        return $request->request->getBoolean('session');
    }

    /**
     * Historique des tours enregistrés dans la session.
     *
     * @return list<array{user: string, assistant: string}>
     */
    private function getHistory(SessionInterface $session): array
    {
        $history = $session->get(self::SESSION_KEY, []);
        if (!\is_array($history)) {
            return [];
        }

        $turns = [];
        foreach ($history as $turn) {
            if (\is_array($turn)
                && isset($turn['user'], $turn['assistant'])
                && \is_string($turn['user'])
                && \is_string($turn['assistant'])) {
                $turns[] = ['user' => $turn['user'], 'assistant' => $turn['assistant']];
            }
        }

        return $turns;
    }

    /**
     * Extrait la température demandée (corps JSON ou champ de formulaire),
     * bornée à l'intervalle [0.0, 2.0] avec une valeur par défaut de 0.7.
     */
    private function extractTemperature(Request $request): float
    {
        $temperature = 0.7;

        $content = $request->getContent();
        if ('' !== $content) {
            $data = json_decode($content, true);
            if (\is_array($data) && isset($data['temperature']) && is_numeric($data['temperature'])) {
                $temperature = (float) $data['temperature'];
            }
        }

        if (0.7 === $temperature && $request->request->has('temperature')) {
            $temperature = (float) $request->request->get('temperature');
        }

        return max(0.0, min(2.0, $temperature));
    }
}

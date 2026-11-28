<?php

declare(strict_types=1);

namespace App\Tests\Mock;

use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Agent\Execution\Execution;
use Symfony\AI\Agent\Execution\Update\Progress;
use Symfony\AI\Agent\Execution\Update\Result as ResultUpdate;
use Symfony\AI\Agent\Toolbox\Source\Source;
use Symfony\AI\Agent\Toolbox\Source\SourceCollection;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\UserMessage;
use Symfony\AI\Platform\Result\Stream\Delta\TextDelta;
use Symfony\AI\Platform\Result\TextResult;
use Symfony\AI\Platform\Result\ToolCall;
use Symfony\AI\Platform\TokenUsage\TokenUsage;

/**
 * Double d'agent IA pour les tests : ne réalise aucun appel réseau et renvoie un
 * flux de fragments de texte déterministe, afin de tester le streaming SSE.
 */
final class StreamingAgent implements AgentInterface
{
    /**
     * Dernières options reçues par le faux agent (pour les assertions de test).
     *
     * @var array<string, mixed>
     */
    public static array $lastOptions = [];

    /**
     * Dernière entrée reçue par le faux agent (pour les assertions de test).
     */
    public static string|MessageBag|UserMessage|null $lastInput = null;

    /**
     * Nom de l'agent (identifiant de service) ayant traité le dernier appel.
     */
    public static ?string $lastAgentName = null;

    public function __construct(
        private readonly ?string $agentName = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public static function lastOptions(): array
    {
        return self::$lastOptions;
    }

    public static function lastInput(): string|MessageBag|UserMessage|null
    {
        return self::$lastInput;
    }

    public static function lastAgentName(): ?string
    {
        return self::$lastAgentName;
    }

    public function call(string|MessageBag|UserMessage $input, array $options = []): Execution
    {
        self::$lastOptions = $options;
        self::$lastInput = $input;
        self::$lastAgentName = $this->agentName;

        // Fragments renvoyés « au fil de l'eau » par le faux modèle.
        $fragments = ['Bon', 'jour', ', ', 'monde', ' !'];
        $model = \is_string($options['model'] ?? null) ? $options['model'] : 'openrouter/auto';
        $toolCalls = match ($options['tools'] ?? []) {
            ['wikipedia_search', 'wikipedia_article', 'scraper'] => ['wikipedia_search', 'wikipedia_article', 'scraper'],
            ['wikipedia_search', 'wikipedia_article'] => ['wikipedia_search'],
            default => [],
        };

        return new Execution(static function () use ($fragments, $toolCalls, $model): \Generator {
            foreach ($toolCalls as $name) {
                yield new Progress(Progress::STAGE_TOOL_CALL, 'Appel simulé.', new ToolCall($name, $name));
            }

            $text = '';
            foreach ($fragments as $fragment) {
                $text .= $fragment;

                yield new Progress(Progress::STAGE_DELTA, 'Fragment reçu.', new TextDelta($fragment));
            }

            // Métadonnée de télémétrie : le bilan des tokens est agrégé par la
            // plateforme et lu par le contrôleur pour alimenter le pupitre HAL.
            $result = new TextResult($text);
            $result->getMetadata()->add('token_usage', new TokenUsage(
                promptTokens: 12,
                completionTokens: 34,
                totalTokens: 46,
                model: $model,
            ));
            if (\in_array('scraper', $toolCalls, true)) {
                $result->getMetadata()->add('sources', new SourceCollection([
                    new Source('Berne', 'https://fr.wikipedia.org/wiki/Berne', 'Article sur Berne.'),
                    new Source('Page de test', 'https://example.org/', 'Contenu de la page.'),
                    new Source('Même page', 'https://example.org/', 'Contenu de la page.'),
                    new Source('Référence non web', 'file:///var/data', ''),
                ]));
            }

            yield new ResultUpdate($result);
        }, true);
    }

    public function getName(): string
    {
        return 'mock-streaming';
    }
}

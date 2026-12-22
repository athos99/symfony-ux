<?php

declare(strict_types=1);

namespace App\Ai;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Catalogue des modèles gratuits de la passerelle OpenCode.
 *
 * À chaque rafraîchissement, le serveur interroge directement
 * `GET https://opencode.ai/inference/openai/v1/models` avec la clé OpenCode et
 * ne conserve que les modèles qui acceptent et produisent du texte et dont le
 * coût d’entrée et de sortie est nul. Les identifiants sont préfixés par
 * `opencode/` pour éviter toute collision avec les autres catalogues et pour
 * router la demande vers la bonne plateforme.
 */
final class OpenCodeModelCatalog
{
    /**
     * Préfixe ajouté aux identifiants OpenCode pour les distinguer des autres.
     */
    public const string PREFIX = 'opencode/';

    /**
     * Libellé affiché en tête de chaque modèle OpenCode.
     */
    private const string LABEL_PREFIX = 'OpenCode · ';

    private const string ENDPOINT = 'https://opencode.ai/inference/openai/v1/models';

    /** @var array<string, array{label: string, tools: bool}>|null */
    private ?array $choices = null;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        #[\SensitiveParameter] private readonly ?string $apiKey,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @return array<string, array{label: string, tools: bool}>
     */
    public function choices(bool $refresh = false): array
    {
        if ($refresh) {
            $this->choices = null;
        }

        return $this->choices ??= $this->remoteChoices($refresh);
    }

    /**
     * @return array<string, array{label: string, tools: bool}>
     */
    private function remoteChoices(bool $refresh): array
    {
        if (null === $this->apiKey || '' === $this->apiKey) {
            return [];
        }

        return $this->cache->get('opencode.models.free.'.hash('sha256', $this->apiKey), function (ItemInterface $item): array {
            $item->expiresAfter(30);

            try {
                $payload = $this->httpClient->request('GET', self::ENDPOINT, [
                    'auth_bearer' => $this->apiKey,
                    'max_duration' => 3,
                ])->toArray();
            } catch (ExceptionInterface $e) {
                $this->logger->warning('OpenCode : échec du chargement du catalogue des modèles gratuits.', ['exception' => $e]);

                return [];
            }

            $data = $payload['data'] ?? null;
            if (!\is_array($data) || !array_is_list($data)) {
                return [];
            }

            $models = $this->freeTextModels($data);

            // Une réponse sans modèle exploitable (données vides ou entièrement
            // filtrées) peut être transitoire : elle n'est conservée que trente
            // secondes, comme un échec, afin de retenter le rafraîchissement.
            if ([] === $models) {
                return $models;
            }

            // La réponse valide ne périme jamais : les requêtes IA la réutilisent
            // sans interroger de nouveau le fournisseur. Seul le chargement d'une
            // page force un rafraîchissement (beta : \INF). Une entrée sans date
            // d'expiration hérite de la durée de vie par défaut du pool
            // (`cache.app`, nulle en production).
            $item->expiresAfter(null);

            return $models;
        }, beta: $refresh ? \INF : null);
    }

    /**
     * @param list<mixed> $data
     *
     * @return array<string, array{label: string, tools: bool}>
     */
    private function freeTextModels(array $data): array
    {
        $choices = [];
        foreach ($data as $record) {
            if (!\is_array($record)
                || !\is_string($id = $record['id'] ?? null)
                || '' === trim($id)
                || str_contains($id, '?')
                || !$this->isFree($record)
                || !$this->isText($record)) {
                continue;
            }

            $name = $record['name'] ?? null;
            $label = \is_string($name) && '' !== trim($name) ? trim($name) : $id;
            $choices[self::PREFIX.$id] = [
                'label' => self::LABEL_PREFIX.$label,
                'tools' => $this->supportsTools($record),
            ];
        }

        uasort($choices, static fn (array $a, array $b): int => strnatcasecmp($a['label'], $b['label']));

        return $choices;
    }

    /**
     * @param array<mixed> $record
     */
    private function isFree(array $record): bool
    {
        $cost = $record['cost'] ?? null;
        if (!\is_array($cost)) {
            return false;
        }

        $text = $cost['text'] ?? null;
        if (!\is_array($text)) {
            return false;
        }

        $input = $text['input'] ?? null;
        $output = $text['output'] ?? null;
        $prices = [
            \is_array($input) ? $input['price'] ?? null : null,
            \is_array($output) ? $output['price'] ?? null : null,
        ];

        return array_all($prices, static fn (mixed $price): bool => is_numeric($price) && 0.0 === (float) $price);
    }

    /**
     * @param array<mixed> $record
     */
    private function isText(array $record): bool
    {
        $modalities = $record['modalities'] ?? null;
        if (!\is_array($modalities)) {
            return false;
        }

        return $this->contains($modalities['input'] ?? null, 'text')
            && $this->contains($modalities['output'] ?? null, 'text');
    }

    /**
     * @param array<mixed> $record
     */
    private function supportsTools(array $record): bool
    {
        $capabilities = $record['capabilities'] ?? null;
        if (!\is_array($capabilities)) {
            return false;
        }

        $tools = $capabilities['tools'] ?? null;

        return \is_array($tools) && true === ($tools['supported'] ?? null);
    }

    private function contains(mixed $values, string $value): bool
    {
        return \is_array($values) && \in_array($value, $values, true);
    }
}

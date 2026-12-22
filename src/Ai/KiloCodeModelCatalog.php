<?php

declare(strict_types=1);

namespace App\Ai;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Catalogue des modèles gratuits de la passerelle KiloCode.
 *
 * À chaque rafraîchissement, le serveur interroge directement
 * `GET https://ai-gateway.kilo.ai/api/v1/models` avec la clé KiloCode et ne
 * conserve que les modèles qui acceptent et produisent du texte et dont les
 * tarifs sont nuls (champ `isFree` ou tarifs à zéro). Les identifiants sont
 * préfixés par `kilocode/` pour éviter toute collision avec le catalogue
 * OpenRouter et pour router la demande vers la bonne plateforme.
 */
final class KiloCodeModelCatalog
{
    /**
     * Préfixe ajouté aux identifiants KiloCode pour les distinguer d'OpenRouter.
     */
    public const string PREFIX = 'kilocode/';

    /**
     * Libellé affiché en tête de chaque modèle KiloCode.
     */
    private const string LABEL_PREFIX = 'Kilo · ';

    private const string ENDPOINT = 'https://ai-gateway.kilo.ai/api/v1/models';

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

        return $this->cache->get('kilocode.models.free.'.hash('sha256', $this->apiKey), function (ItemInterface $item): array {
            $item->expiresAfter(30);

            try {
                $payload = $this->httpClient->request('GET', self::ENDPOINT, [
                    'auth_bearer' => $this->apiKey,
                    'max_duration' => 3,
                ])->toArray();
            } catch (ExceptionInterface $e) {
                $this->logger->warning('KiloCode : échec du chargement du catalogue des modèles gratuits.', ['exception' => $e]);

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
                || !str_contains($id, '/')
                || str_contains($id, '?')
                || !$this->isFree($record)
                || !\is_array($architecture = $record['architecture'] ?? null)
                || !$this->contains($architecture['input_modalities'] ?? null, 'text')
                || !$this->contains($architecture['output_modalities'] ?? null, 'text')) {
                continue;
            }

            $name = $record['name'] ?? null;
            $label = \is_string($name) && '' !== trim($name) ? trim($name) : $id;
            $choices[self::PREFIX.$id] = [
                'label' => self::LABEL_PREFIX.$label,
                'tools' => $this->contains($record['supported_parameters'] ?? null, 'tools'),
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
        if (true === ($record['isFree'] ?? null)) {
            return true;
        }

        return $this->hasFreePricing($record['pricing'] ?? null);
    }

    private function hasFreePricing(mixed $pricing): bool
    {
        if (!\is_array($pricing)) {
            return false;
        }

        $prices = [$pricing['prompt'] ?? null, $pricing['completion'] ?? null, $pricing['request'] ?? '0'];

        return array_all($prices, static fn (mixed $price): bool => is_numeric($price) && 0.0 === (float) $price);
    }

    private function contains(mixed $values, string $value): bool
    {
        return \is_array($values) && \in_array($value, $values, true);
    }
}

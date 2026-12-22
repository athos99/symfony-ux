<?php

declare(strict_types=1);

namespace App\Ai;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Catalogue des modèles des plateformes Qwen (qwen36 et qwen38).
 *
 * À chaque rafraîchissement, le serveur interroge directement
 * `GET {base_url}/models` de chaque plateforme et conserve les modèles
 * texte. Les identifiants sont préfixés par `qwen36/` et `qwen38/`
 * pour éviter toute collision et router la demande vers la bonne plateforme.
 */
final class QwenModelCatalog
{
    public const string PREFIX_QWEN36 = 'qwen36/';
    public const string PREFIX_QWEN38 = 'qwen38/';

    private const string LABEL_PREFIX_QWEN36 = 'Qwen36 · ';
    private const string LABEL_PREFIX_QWEN38 = 'Qwen38 · ';

    /** @var array<string, array{label: string, tools: bool}>|null */
    private ?array $choices = null;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        #[\SensitiveParameter] private readonly ?string $qwen36ApiKey,
        #[\SensitiveParameter] private readonly ?string $qwen38ApiKey,
        private readonly string $qwen36BaseUrl,
        private readonly string $qwen38BaseUrl,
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
        $choices = [];

        foreach ($this->platforms() as $platform) {
            if (null === $platform['apiKey'] || '' === $platform['apiKey']) {
                continue;
            }

            // Les deux plateformes peuvent partager la même clé : la clé de cache
            // distingue l'identifiant de plateforme, une empreinte du `baseUrl`
            // et une empreinte de la clé API, afin que deux entrées Qwen ne
            // s'écrasent pas. Ni le `baseUrl` ni la clé ne figurent en clair.
            $cacheKey = 'qwen.models.'.rtrim($platform['prefix'], '/').'.'.hash('sha256', $platform['baseUrl']).'.'.hash('sha256', $platform['apiKey']);

            $choices = [...$choices, ...$this->cache->get($cacheKey, function (ItemInterface $item) use ($platform): array {
                $item->expiresAfter(30);

                try {
                    $payload = $this->httpClient->request('GET', rtrim($platform['baseUrl'], '/').'/models', [
                        'auth_bearer' => $platform['apiKey'],
                        'max_duration' => 3,
                    ])->toArray();
                } catch (ExceptionInterface $e) {
                    $this->logger->warning(\sprintf('%s : échec du chargement du catalogue des modèles.', ucfirst(rtrim($platform['prefix'], '/'))), ['exception' => $e]);

                    return [];
                }

                $data = $payload['data'] ?? null;
                if (!\is_array($data) || !array_is_list($data)) {
                    return [];
                }

                $models = $this->textModels($data, $platform['prefix'], $platform['labelPrefix']);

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
            }, beta: $refresh ? \INF : null)];
        }

        uasort($choices, static fn (array $a, array $b): int => strnatcasecmp($a['label'], $b['label']));

        return $choices;
    }

    /**
     * @return list<array{prefix: string, labelPrefix: string, apiKey: ?string, baseUrl: string}>
     */
    private function platforms(): array
    {
        return [
            ['prefix' => self::PREFIX_QWEN36, 'labelPrefix' => self::LABEL_PREFIX_QWEN36, 'apiKey' => $this->qwen36ApiKey, 'baseUrl' => $this->qwen36BaseUrl],
            ['prefix' => self::PREFIX_QWEN38, 'labelPrefix' => self::LABEL_PREFIX_QWEN38, 'apiKey' => $this->qwen38ApiKey, 'baseUrl' => $this->qwen38BaseUrl],
        ];
    }

    /**
     * @param list<mixed> $data
     *
     * @return array<string, array{label: string, tools: bool}>
     */
    private function textModels(array $data, string $prefix, string $labelPrefix): array
    {
        $choices = [];
        foreach ($data as $record) {
            if (!\is_array($record)
                || !\is_string($id = $record['id'] ?? null)
                || '' === trim($id)
                || str_contains($id, '?')) {
                continue;
            }

            $name = $record['name'] ?? null;
            $label = \is_string($name) && '' !== trim($name) ? trim($name) : $id;
            $choices[$prefix.$id] = [
                'label' => $labelPrefix.$label,
                'tools' => false,
            ];
        }

        return $choices;
    }
}

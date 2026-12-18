<?php

declare(strict_types=1);

namespace App;

use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Rôle d'agent prédéfini (comportement du modèle).
 *
 * Chaque agent associe :
 *  - un identifiant technique (`id`), seule valeur transmise par le frontal au
 *    serveur lors de l'envoi ;
 *  - un nom traduit (`name`) qui sert de libellé au bouton ;
 *  - une description traduite (`prompt`) qui sert de message système du modèle.
 *
 * La liste des agents est définie dans {@see self::all()} : le frontal ne
 * connaît que les identifiants et les noms, jamais les descriptions.
 */
final readonly class Agent
{
    private const array IDS = ['standard', 'expert', 'erudit', 'poete'];

    public function __construct(
        public string $id,
        public string $name,
        public string $prompt,
    ) {
    }

    /**
     * Liste des agents dans la langue de la console.
     *
     * @return list<self>
     */
    public static function all(TranslatorInterface $translator, string $locale): array
    {
        return array_map(static fn (string $id): self => self::translate($id, $translator, $locale), self::IDS);
    }

    /**
     * Retrouve un agent par son identifiant (les espaces superflus sont ignorés).
     * Retourne null si l'identifiant est vide ou inconnu.
     */
    public static function find(?string $id, TranslatorInterface $translator, string $locale): ?self
    {
        $id = trim($id ?? '');
        if (!\in_array($id, self::IDS, true)) {
            return null;
        }

        return self::translate($id, $translator, $locale);
    }

    private static function translate(string $id, TranslatorInterface $translator, string $locale): self
    {
        return new self(
            $id,
            $translator->trans('agent.'.$id, [], 'messages', $locale),
            $translator->trans('prompt.'.$id, [], 'messages', $locale),
        );
    }
}

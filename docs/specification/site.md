# Site « symfony base »

Le site de démonstration doit être accessible sur Internet en HTTP sur le port 80. Le répertoire `public/` est la racine web. L’adresse de développement pour `php85` est `http://localhost:1085/symfony-ux/public/`. [Consignes du dépôt](../../AGENTS.md)

## Pages publiques

L’accueil `/` donne accès aux quatre démonstrations. [Gabarit de l’accueil](../../templates/home/index.html.twig)

| Chemin | Lien sur l’accueil | Contenu |
| --- | --- | --- |
| `/test_stimulus` | Test Stimulus | Animation de texte et réglage de la vitesse |
| `/test_tailwind` | Test Tailwind & DaisyUI | Galerie de composants et de formulaires |
| `/test_ai` | Test ai | Console IA avec réponse en streaming et panneau de réglages |
| `/ai_hal` | Ai HAL | Démo IA avec le pupitre HAL 9000 |

Le titre de chaque page contient `symfony base` et son favicon est `public/favicon.png`. La locale Symfony par défaut est `fr_CH` et le document HTML déclare `lang="fr-CH"`. [Gabarit commun](../../templates/base.html.twig) · [Locale Symfony](../../config/packages/translation.yaml)

## Socle technique

- Le projet déclare PHP `>=8.4`. Les dépendances verrouillées demandent PHP 8.4.1 ou supérieur. Le projet cible Symfony `8.1.*` et le conteneur de développement utilise PHP 8.5. [Dépendances déclarées](../../composer.json) · [Versions verrouillées](../../composer.lock)
- Symfony Reprise et Vite gèrent les assets. Le build utilise Yarn 1 et Node.js 26 dans `php85`. Tailwind CSS et DaisyUI fournissent les composants et styles communs. [Configuration Vite](../../vite.config.js) · [Dépendances front](../../package.json) · [Style](style.md)
- Les deux consoles utilisent les mêmes actions de génération et d’effacement. Le serveur HTTP relaie progressivement les événements SSE de génération. [Contrat des routes et du flux](reecriture.md#contrat-des-routes)

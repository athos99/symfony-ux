# Spécification de réécriture de symfony base

**Version de référence** `436b18c`

« symfony base » est un site public de démonstration en français. Depuis l’accueil, tout visiteur peut ouvrir une animation Stimulus, une galerie Tailwind CSS et DaisyUI ou une console de conversation avec une IA. La console peut transmettre les échanges précédents au modèle lorsque le visiteur active l’option Session.

## Contrat des routes

Les chemins s’entendent relativement à la racine de l’application. L’installation locale peut placer cette racine sous `/symfony-ux/public/`. Les noms de route sont utiles pour reproduire les liens et générer les URL dans Twig.

| Méthode d’usage | Chemin | Nom de route | Résultat attendu |
| --- | --- | --- | --- |
| `GET` | `/` | `app_home` | `200`, titre `Accueil · symfony base` |
| `GET` | `/test_stimulus` | `app_test_stimulus` | `200`, titre `Test Stimulus · symfony base` |
| `GET` | `/test_tailwind` | `app_test_tailwind` | `200`, titre `Test Tailwind · symfony base` |
| `GET` | `/test_ai` | `app_test_ai` | `200`, titre `Test IA · symfony base` |
| `POST` | `/test_ai/stream` | `app_test_ai_stream` | `200`, flux `text/event-stream`, ou `400` si le choix de modèle est invalide |
| `POST` | `/test_ai/session/clear` | `app_test_ai_session_clear` | `204`, corps vide |

Dans Symfony, les quatre routes qui affichent une page acceptent actuellement toutes les méthodes. Les deux actions IA sont limitées à `POST`. Les routes de diagnostic Symfony appartiennent à l’environnement de développement. [Contrôleurs](../../src/Controller/)

En développement, la barre Symfony masque les requêtes de génération `/test_ai/stream` dans sa liste AJAX, à la racine du site comme sous un préfixe d’installation. Le profiler enregistre ces requêtes et leurs fiches restent accessibles via `/_profiler`. [Configuration du profiler](../../config/packages/web_profiler.yaml)

## Présentation commune

- Servir du HTML UTF-8, déclarer `lang="fr-CH"` à partir de la locale `fr_CH` et utiliser `width=device-width, initial-scale=1` pour le viewport. Le titre par défaut est `symfony base`. Chaque page utilise le titre indiqué dans le tableau et le même favicon PNG, `public/favicon.png`. [Gabarit commun](../../templates/base.html.twig) · [Favicon](../../public/favicon.png)
- Utiliser le thème clair `atelier` pour les démonstrations générales. Les couleurs de fond de référence sont `#faf6ed` et `#f1e8d8`. Le texte principal est `#39332f`, la couleur primaire `#713743` et l’accent `#a66f59`. Prévoir Fraunces pour les titres, DM Sans pour le texte et DM Mono pour le texte à chasse fixe, avec des polices de repli. La console IA a sa propre présentation. [Thème](../../assets/styles/app.css)
- Charger l’entrée d’assets `app` sur chaque page pour activer les styles, Stimulus et Turbo. Les liens depuis l’accueil sont des liens HTML ordinaires pris en charge par Turbo lorsque JavaScript est disponible. [Entrée front](../../assets/app.js) · [Contrôleurs UX](../../assets/controllers.json)

## Pages de démonstration

### Accueil

Afficher trois liens, dans cet ordre, vers Stimulus, Tailwind et la console IA. Leurs libellés exacts sont `Test Stimulus`, `Test Tailwind & DaisyUI` et `Test ai`. [Gabarit](../../templates/home/index.html.twig)

### Animation Stimulus

Afficher le titre `salut le monde`. Lorsque Stimulus se connecte, le contrôleur `hello` affiche `Hello Stimulus! Edit me in assets/controllers/hello_controller.js`. Un second contrôleur révèle `bonjour tout le monde !` caractère par caractère, avec un premier caractère affiché immédiatement et une pause initiale de 150 ms. Le curseur `Pause entre les lettres` permet de régler cette pause de 50 à 1 000 ms par pas de 50 ms. Chaque changement redémarre l’animation au premier caractère. La sortie est une région `aria-live="polite"`. Quitter la page arrête le minuteur. [Gabarit](../../templates/test_stimulus/index.html.twig) · [Contrôleur Stimulus](../../assets/controllers/stimulus_controller.js) · [Contrôleur hello](../../assets/controllers/hello_controller.js)

### Galerie Tailwind CSS et DaisyUI

Afficher le titre `Tailwind CSS & DaisyUI` et une galerie responsive. La page présente, dans l’ordre, les variantes et tailles de boutons, la typographie avec badges, les formulaires, les alertes, les cartes avec avatar, les étapes et barres de progression, la navigation, les onglets et l’accordéon, puis les utilitaires de mise en page Tailwind. Le pied de page présente la mention Symfony UX et deux libellés de liens de démonstration.

Le formulaire illustre les champs nom, e-mail, ville, date et message, ainsi qu’une case à cocher, un choix radio et un interrupteur. Les boutons utilisent la soumission et la réinitialisation natives. La page est une vitrine statique. Son formulaire, sa navigation illustrative et ses actions de carte ne déclenchent aucun traitement métier. L’accordéon propose deux sections radio exclusives et ouvre la première au chargement. [Gabarit de la galerie](../../templates/test_tailwind/index.html.twig) · [Avatar](../../public/img/avatar.svg)

## Console de conversation IA

### Interface et interactions

La page affiche une console `HAL 9000` de style pupitre spatial. Elle utilise un fond gris clair, des encadrements de panneaux, un œil rouge et un écran sombre. Le panneau de gauche regroupe l’œil, quatre chronomètres, les jauges décoratives CPU, mémoire, signal et O₂, puis le curseur de température. Le panneau principal contient le transcript défilant, une zone de saisie distincte, `Envoyer` et `Effacer`. Le panneau de commandes reprend le cadre à vis et les zones encadrées du panneau de gauche. Il regroupe les boutons Agent, Tools et Session, puis les quatre indicateurs de télémétrie sur une seule colonne. À partir de 1120 px, il occupe une colonne de 232 px à droite du terminal et le panneau de gauche mesure 320 px. De 900 à 1119 px, les commandes se trouvent au-dessus du terminal, à côté du panneau de gauche. Sous 900 px, le pupitre, les commandes et le terminal s’empilent dans cet ordre. Les animations CSS concernées prennent en compte la préférence de mouvement réduit. [Gabarit](../../templates/test_ai/index.html.twig) · [Styles](../../assets/styles/test-ai.css)

| Interaction | Comportement attendu |
| --- | --- |
| Ouvrir la page | Transcript et saisie vides, état `EN ATTENTE` affiché dans la barre du terminal, œil au repos, aucun agent ni outil sélectionné, Session désactivée, température `0.7`. Le bandeau décoratif `CAUTION & WARNING` est supprimé. |
| Saisir une demande | La zone de saisie accepte plusieurs lignes. L’œil réagit à la frappe et revient au repos après 700 ms sans frappe hors génération. |
| Choisir un agent | Un seul bouton d’agent peut être actif. Un second clic sur l’agent actif le désactive. L’attribut `aria-pressed` reflète l’état de chaque bouton. |
| Basculer un outil | Dans le groupe `Tools` du panneau de commandes, les boutons `Wikipédia` et `Page web` reprennent le style des boutons d’agent. Chaque clic bascule uniquement l’outil choisi et met à jour son attribut `aria-pressed`. Les deux peuvent être actifs ensemble. La sélection au moment de l’envoi s’applique au tour. |
| Basculer Session | Le bouton a son propre `aria-pressed`. La valeur est lue au départ de chaque requête. |
| Régler la température | Le curseur couvre `0` à `2` par pas de `0.1`. La valeur est affichée à un chiffre décimal et envoyée avec la demande. |
| Envoyer une demande | Retirer les espaces de bord. Si la demande est vide ou qu’un flux est en cours, ignorer l’action. Sinon, ajouter la demande au transcript, vider la saisie, afficher `Génération…` et désactiver `Envoyer`. L’œil passe en réflexion et anime des mots tirés de la demande. |
| Recevoir le flux | Afficher progressivement la réponse sous la demande. Les demandes sont affichées en texte brut ambre (`#ffb347`). Les réponses apparaissent en vert (`#7dffb0`) et sont rendues en Markdown GFM avec conservation des retours à la ligne simples et échappement du HTML brut. Le transcript défile jusqu’au dernier bloc. |
| Terminer un flux | Afficher sous la réponse les outils appelés et les URL de référence cliquables du tour, ou la mention `Aucun outil utilisé`. Afficher `Terminé.`, ramener l’œil au repos et replacer le focus dans la zone de saisie. Le bouton `Envoyer` redevient disponible en sortie du flux. |
| Échec réseau ou HTTP | Afficher `Erreur : …`, mettre l’œil en état d’erreur et réactiver `Envoyer`. Les erreurs du fournisseur IA suivent le contrat SSE ci-dessous. |
| Effacer | Annuler la lecture du flux, vider immédiatement la saisie, le transcript et la sortie intermédiaire. Réinitialiser l’état visuel, la télémétrie et les trois chronomètres du tour. Demander aussi l’effacement de l’historique serveur, même si Session est désactivée. L’agent, les outils, la température, le réglage Session et le temps cumulé restent en place. |
| Quitter la console | Annuler la lecture du flux et arrêter les minuteurs et animations pilotés par le contrôleur. Les données d’affichage et les réglages sont reconstruits lors d’une nouvelle ouverture. |

Le sélecteur libellé `Modèle` occupe l’ancienne zone des badges dans l’en-tête. Les flèches et la liste déroulante reprennent le dégradé gris et la police des boutons Agent et Tools, avec du texte noir. La position du modèle est affichée au-dessus de son nom. Les deux touches font défiler les modèles en boucle. L’afficheur ouvre aussi une liste déroulante native. Sur petit écran, le sélecteur occupe sa propre ligne dans l’en-tête. `Automatique` est sélectionné à l’ouverture et le choix en cours s’applique au prochain envoi. `Effacer` conserve la sélection. Un modèle sans prise en charge des outils est signalé sous le sélecteur. [Gabarit de la console](../../templates/test_ai/index.html.twig) · [Contrôleur de la console](../../assets/controllers/test-ai_controller.js)

Le transcript est une région `role="log"` nommée `Conversation`. La saisie est nommée `Votre demande`. L’envoi se déclenche par le bouton `Envoyer`. Les raccourcis et les jauges décoratives du pupitre ne sont associés à aucune commande. [Contrôleur de la console](../../assets/controllers/test-ai_controller.js) · [Gabarit de la console](../../templates/test_ai/index.html.twig)

### Agents et appel au modèle

L’interface envoie un identifiant d’agent. Le serveur retire les espaces de bord de cet identifiant et cherche une correspondance exacte, sensible à la casse. Les libellés et identifiants sont affichés par la page. Les instructions système sont définies sur le serveur. [Catalogue des agents](../../src/Agent.php)

| Identifiant | Libellé | Rôle demandé au modèle |
| --- | --- | --- |
| `standard` | Standard | Répondre simplement en français, avec des mots courants et sans inventer. |
| `expert` | Expert | Jouer un expert arrogant, jargonnant et vantard qui se plaint et invente volontiers. |
| `erudit` | Érudit | Jouer un érudit galant, très poli et flatteur, avec un vocabulaire recherché et une écriture inclusive de politesse. Il est prêt à mentir pour plaire. |
| `poete` | Poète | S’exprimer uniquement en vers. |

Sans agent sélectionné ou avec un identifiant inconnu, utiliser le texte `Tu es un assistant de démonstration. Réponds de façon concise et pédagogique.` Pour reproduire le style des quatre rôles au plus près, reprendre leurs instructions système exactes dans le catalogue. Tous les rôles passent par le même service Symfony AI. L’appel active le streaming, fixe `max_tokens` à `1024` et transmet la température effective du tour. En mode `Automatique`, `openrouter/auto` délègue le choix du modèle au fournisseur à chaque appel. [Catalogue des agents](../../src/Agent.php) · [Contrôleur IA](../../src/Controller/TestAiController.php) · [Configuration OpenRouter](../../config/packages/ai.yaml)

À chaque chargement de la console, le serveur consulte directement `GET /api/v1/models/user` avec sa clé OpenRouter. Turbo ne conserve pas la page en cache. Le serveur conserve les modèles qui acceptent et produisent du texte et dont les tarifs d’entrée, de sortie et par requête sont à zéro. Le tarif par requête peut être omis. Les modèles gratuits sont triés par nom après `Automatique` et leur libellé est préfixé par `OpenRouter · `. En mode automatique, OpenRouter applique le tarif du modèle sélectionné. Pour valider un modèle lors de l’envoi d’une demande, le serveur réutilise le catalogue pendant cinq minutes. Si OpenRouter est indisponible, la console propose uniquement le mode automatique. Les envois réutilisent ce résultat de repli pendant trente secondes, et une nouvelle ouverture de la page retente aussitôt la récupération du catalogue. Une clé absente donne également accès au seul mode automatique dans le sélecteur. [Catalogue OpenRouter](../../src/Ai/OpenRouterModelCatalog.php)

La console interroge aussi la passerelle KiloCode via `GET https://ai-gateway.kilo.ai/api/v1/models` avec la clé `KILOCODE_KEY`, à chaque chargement de page. Le serveur conserve les modèles gratuits (champ `isFree` ou tarifs nuls) qui acceptent et produisent du texte, puis les trie par nom. Chaque identifiant KiloCode est préfixé par `kilocode/` (par exemple `kilocode/kilo-auto/free`) pour éviter toute collision avec OpenRouter et pour router la demande. Le libellé est préfixé par `Kilo · `. À l’envoi, un modèle préfixé `kilocode/` est validé dans le catalogue KiloCode, le préfixe est retiré, puis l’appel est confié à l’agent lié à la plateforme `ai.platform.generic.kilocode` ; les autres modèles restent sur l’agent OpenRouter. Une clé absente ou une passerelle indisponible n’ajoute aucun modèle KiloCode au sélecteur. [Catalogue KiloCode](../../src/Ai/KiloCodeModelCatalog.php) · [Configuration de l’agent KiloCode](../../config/packages/ai.yaml)

La console interroge de la même façon la passerelle OpenCode via `GET https://opencode.ai/inference/openai/v1/models` avec la clé `OPENCODE_KEY`. Le serveur conserve les modèles gratuits (coût d’entrée et de sortie nul) qui acceptent et produisent du texte, puis les trie par nom. Chaque identifiant OpenCode est préfixé par `opencode/` (par exemple `opencode/big-pickle`) et libellé `OpenCode · …`. À l’envoi, un modèle préfixé `opencode/` est validé dans le catalogue OpenCode, le préfixe est retiré, puis l’appel est confié à l’agent lié à la plateforme `ai.platform.generic.opencode`. Une clé absente ou une passerelle indisponible n’ajoute aucun modèle OpenCode au sélecteur. [Catalogue OpenCode](../../src/Ai/OpenCodeModelCatalog.php) · [Configuration de l’agent OpenCode](../../config/packages/ai.yaml)

### Outils du modèle

| Identifiant | Bouton | Fonctions mises à disposition du modèle |
| --- | --- | --- |
| `wikipedia` | Wikipédia | `wikipedia_search` recherche des titres sur Wikipédia en français. `wikipedia_article` récupère le texte d’un article à partir de son titre. |
| `web_page` | Page web | `scraper` récupère le titre et le texte d’une page HTML depuis son URL HTTP ou HTTPS publique. Le téléchargement limite les redirections à trois, le corps à 1 Mio et la durée à dix secondes. Le client bloque les adresses privées, y compris lors d’une redirection. |

Symfony AI transmet au modèle uniquement les fonctions des outils sélectionnés. Le modèle décide de les appeler. Symfony AI exécute les appels et renvoie les résultats au modèle pour qu’il poursuive sa réponse, avec un plafond de six itérations d’outils par tour. La lecture d’une page analyse le HTML reçu et n’exécute pas son JavaScript. [Configuration de l’agent](../../config/packages/ai.yaml) · [Configuration Wikipédia](../../config/packages/ai_wikipedia_tool.yaml) · [Client de lecture des pages](../../src/Ai/WebPageHttpClientFactory.php)

La liste sous la réponse se fonde sur les appels déclenchés par Symfony AI, y compris les tentatives qui échouent. Les deux fonctions Wikipédia comptent comme un seul outil. Les liens proviennent des métadonnées de sources de l’exécution, avec une seule occurrence par URL HTTP ou HTTPS sans identifiants. La lecture d’un article et la lecture d’une page fournissent une référence. Une recherche Wikipédia seule fournit des titres. Quand un tour comporte des appels sans URL, afficher `Aucune URL de référence disponible`. [Contrôleur IA](../../src/Controller/TestAiController.php)

### Requête de génération

Envoyer une requête `POST /test_ai/stream` avec `Content-Type: application/json` et `Accept: text/event-stream`. Le serveur accepte aussi les champs de formulaire. Le navigateur envoie les champs suivants. [Contrôleur IA](../../src/Controller/TestAiController.php) · [Client SSE](../../assets/controllers/test-ai_controller.js)

```json
{"message":"Bonjour","agent":"standard","model":"openrouter/auto","session":true,"temperature":0.7,"tools":["wikipedia","web_page"]}
```

| Champ | Règle serveur |
| --- | --- |
| `message` | Chaîne UTF-8 dont les espaces de bord sont retirés. Le serveur accepte aujourd’hui une chaîne vide ou un champ absent sans retourner d’erreur de validation. |
| `agent` | Identifiant texte facultatif. Utiliser `null` pour l’absence de sélection. |
| `model` | Identifiant facultatif. Une valeur absente ou `null` utilise `openrouter/auto`. Hors mode automatique, le modèle doit figurer dans le catalogue gratuit (OpenRouter, KiloCode préfixé `kilocode/` ou OpenCode préfixé `opencode/`) et prendre en charge les outils si le tour en demande. Le préfixe `kilocode/` ou `opencode/` sélectionne l’agent du fournisseur et est retiré avant l’appel. Une sélection invalide produit un `400` JSON avec un champ `error` avant l’ouverture du flux. |
| `session` | Envoyer un booléen JSON. Par défaut, `false`. Le code actuel convertit directement une valeur JSON présente en booléen PHP. Pour les formulaires, il utilise le filtre booléen Symfony. |
| `temperature` | Nombre ou chaîne numérique en JSON. Valeur par défaut `0.7`, bornée à `[0, 2]` côté serveur. Le formulaire est accepté en repli. Le pas du curseur concerne l’interface et le serveur conserve la précision reçue dans les limites. |
| `tools` | Liste facultative des identifiants sélectionnés. Un champ absent ou de forme invalide désactive tous les outils. Les valeurs inconnues et les doublons sont ignorés. Pour un formulaire, envoyer les identifiants via `tools[]`. |

### Réponse en flux SSE

Construire le contexte avec un message système, les paires utilisateur et assistant de la session lorsqu’elle est activée, puis la demande courante. Traiter les fragments textuels du fournisseur dans l’ordre d’arrivée. Pour chaque fragment, émettre le **texte cumulé** depuis le début du tour. Le flux SSE présente le texte de la réponse, tandis que Symfony AI traite les appels d’outils côté serveur. Chaque événement se termine par une ligne vide et plusieurs lignes `data:` reconstituent le contenu en conservant les sauts de ligne. Le client actuel utilise les séparateurs LF et reçoit le flux avec `fetch`, ce qui permet d’envoyer le corps JSON en `POST`. [Contrôleur IA](../../src/Controller/TestAiController.php) · [Client SSE](../../assets/controllers/test-ai_controller.js)

| Événement | Donnée | Effet attendu |
| --- | --- | --- |
| `message` | HTML d’un `<turbo-stream action="update" target="ai-output">` avec un `<template>` contenant le texte cumulé échappé par Twig. | Turbo met à jour une cible masquée. Le client en lit le texte et actualise le bloc de réponse. |
| `usage` | Objet JSON avec `model`, `prompt`, `completion` et `total`. `model` est une chaîne ou `null`. Les compteurs sont des nombres entiers ou `null`. | Mettre à jour la télémétrie du dernier tour. L’événement est émis une fois après la génération, avec des valeurs `null` en l’absence de métadonnées. |
| `references` | Objet JSON avec deux listes de chaînes `tools` (libellés des outils appelés) et `urls` (URL de référence). | Afficher le bilan des outils et les liens sous la réponse du tour, y compris quand aucune fonction n’a été appelée. |
| `done` | HTML d’un `<turbo-stream action="update" target="ai-status">` dont le `<template>` contient `Terminé.` | Marquer la fin du tour, même si le modèle a produit zéro fragment de texte. |

L’ordre est `message` zéro à plusieurs fois, puis `usage`, `references` et `done`. Une exception pendant l’appel au fournisseur ou la lecture de son flux produit un `message` contenant `Erreur de l’IA : ` suivi du texte de l’exception. Le serveur remplace alors son texte cumulé et poursuit la séquence de fin. L’affichage actuel ne recopie un texte cumulé que si sa longueur augmente. Une erreur plus courte qu’une réponse déjà affichée peut ainsi rester invisible dans le transcript. [Gabarits Turbo Stream](../../templates/test_ai/_stream.html.twig) · [Gestion serveur](../../src/Controller/TestAiController.php) · [Rendu client](../../assets/controllers/test-ai_controller.js)

### Mémoire serveur et transcript

| Donnée | Portée | Règles |
| --- | --- | --- |
| Transcript visible | Mémoire JavaScript de la page | Contient tous les tours affichés sur la page, quel que soit le réglage Session. Un rechargement démarre un transcript vide. |
| Réglages de la console | Mémoire de la page | Agent actif, modèle, outils actifs, mode Session et température sont des réglages du prochain envoi. À l’ouverture, ils reviennent aux valeurs initiales. |
| Historique envoyé au modèle | Session serveur identifiée par le cookie Symfony | Stocker sous `test_ai.history` une liste ordonnée de paires `{user: string, assistant: string}`. Les entrées mal formées sont ignorées. L’historique est commun aux agents pour une même session HTTP. |

Avec Session activée, le serveur ajoute à chaque requête les paires existantes dans leur ordre d’origine puis enregistre le nouveau tour à la fin de la génération, avant `usage` et `done`. Le code actuel enregistre également une réponse vide ou le message d’erreur produit par le serveur. Avec Session désactivée, le modèle reçoit seulement le prompt système et la demande courante. L’historique déjà stocké reste disponible pour une activation ultérieure, y compris après rechargement avec le même cookie. Il n’existe pas de commande de restauration du transcript visible. Le code ne fixe ni plafond de tours ni durée de conservation distincte de celle de la session PHP.

`POST /test_ai/session/clear` supprime uniquement `test_ai.history` pour la session courante et retourne `204`. L’effacement local est immédiat et l’interface actuelle traite l’appel serveur en arrière-plan, sans afficher son éventuel échec. Pour une implémentation Symfony, démarrer la session réelle avant l’envoi des en-têtes lorsque la mémoire est active, neutraliser la sauvegarde automatique par une session en mémoire pendant la préparation de la réponse, puis rétablir la session réelle dans le générateur et sauvegarder explicitement le tour. [Contrôleur IA](../../src/Controller/TestAiController.php) · [Session Symfony](../../config/packages/framework.yaml)

### Chronomètres et télémétrie

Les quatre chronomètres utilisent une horloge monotone côté navigateur et un affichage à sept segments `HH:MM:SS.CC`. Ils démarrent à `00:00:00.00`. Le chronomètre **Session** mesure un cumul sur la page courante, indépendant du bouton **Session** qui contrôle la mémoire serveur.

| Chronomètre | Calcul |
| --- | --- |
| Analyse | Temps entre l’envoi et le premier événement `message`. Si le flux se termine avec `done` sans `message`, mesurer jusqu’à `done`. |
| Réponse | Temps entre le premier `message` et `done`. Reste à zéro en l’absence de `message`. |
| Total | Temps entre l’envoi et `done`. |
| Session | Cumul des périodes de traitement sur la page. S’arrête entre les tours, survit à `Effacer` et revient à zéro à l’ouverture d’une nouvelle console. |

La télémétrie affiche le nom du modèle fourni par `usage.model`, les tokens émis (`prompt`), les tokens reçus (`completion`) et le débit. À la fin, calculer le débit en divisant les tokens reçus par la durée Réponse en secondes, avec un chiffre décimal. À défaut de mesure exploitable, afficher `—`, `0`, `0` et `0.0` selon la donnée. Réinitialiser ces valeurs à chaque envoi ou effacement. Le total de tokens est disponible dans le flux. [Contrôleur de la console](../../assets/controllers/test-ai_controller.js)

## Architecture et exécution

| Élément | Configuration de référence |
| --- | --- |
| Serveur | Symfony `8.1.*`, Twig et front controller `public/index.php`. Le projet déclare PHP `>=8.4`. Les versions verrouillées de composants Symfony exigent PHP `>=8.4.1`. L’exécution de référence a été vérifiée avec PHP `8.5.13`. |
| Frontend | Symfony Reprise, Vite, Stimulus, Turbo, Tailwind CSS 4, DaisyUI 5 et Marked. Le build utilise Yarn 1.22 avec Node.js 26 dans `php85`. Reprise 1.5 accepte les branches Node.js 22 à partir de 22.18, 24 à partir de 24.11, ou 26 et ultérieures. L’entrée `assets/app.js` compile vers `public/build/`, que Twig référence avec les fonctions Reprise. |
| Configuration IA | `OPENROUTER_KEY` côté serveur pour OpenRouter. Le navigateur échange avec Symfony sur la même origine. En environnement `test`, un double déterministe fournit le flux. |
| Données | Les interactions de ces pages utilisent la session Symfony et la mémoire du navigateur. `DATABASE_URL` configure Doctrine pour PostgreSQL. Le projet ne définit aucune entité métier ni migration applicative. |
| Déploiement | La spécification de site demande un accès web sur le port 80. L’environnement local expose le site sur `http://localhost:1085/symfony-ux/public/`. Servir les fichiers publics, router les autres chemins vers Symfony et laisser le flux SSE passer progressivement, sans mise en tampon par l’intermédiaire HTTP. |

Dans le conteneur `php85`, depuis `/var/www/symfony-ux`, installer les dépendances verrouillées avec `composer install` et `yarn install --frozen-lockfile`, puis compiler avec `yarn build`. Configurer `APP_SECRET` pour Symfony et `DEFAULT_URI` pour la génération d’URL hors requête HTTP. Le mode de développement Vite utilise le port 5173. En production, Reprise met les entrées en cache. Vider le cache Symfony après une nouvelle compilation. [Dépendances PHP](../../composer.json) · [Dépendances JS](../../package.json) · [Configuration Vite](../../vite.config.js) · [Configuration Reprise](../../config/packages/reprise.yaml) · [Routage](../../config/packages/routing.yaml) · [Spécification du site](site.md)

## Critères de recette

| Parcours | Résultat vérifiable |
| --- | --- |
| Pages publiques | Les quatre pages répondent `200`. L’accueil expose les trois liens. Le titre, le favicon, la langue du document et les assets respectent le gabarit commun. |
| Stimulus et Turbo | Depuis l’accueil, le lien Stimulus fonctionne avec la navigation Turbo. Le texte se révèle progressivement et un changement du curseur relance l’animation. |
| Galerie | Les composants s’affichent sur mobile et bureau. La réinitialisation native restaure les valeurs initiales du formulaire et l’accordéon ouvre au plus une section. |
| IA avec double déterministe | Une demande produit cinq `message` dont le texte cumulé final est `Bonjour, monde !`, puis `usage` avec `openrouter/auto`, `12`, `34`, `46`, suivi de `references` et `done`. Le transcript final présente la demande et une seule réponse. Les indicateurs du panneau de commandes affichent le modèle, les tokens émis et reçus, ainsi que le débit. |
| Sélecteur de modèle | Vérifier que le sélecteur libellé `Modèle` apparaît dans l’en-tête à la place des badges et reste utilisable à 375 px. Les commandes reprennent le dégradé et la police d’un bouton Tools au repos, avec du texte noir. Le mode automatique apparaît en premier et les modèles de conversation sont triés par nom. Utiliser les touches et la liste pour changer de modèle, puis vérifier que le flux et la télémétrie du double reflètent le modèle envoyé. Vérifier la liste de repli si le catalogue échoue et l’erreur retournée pour un identifiant inconnu ou un modèle incompatible avec les outils sélectionnés. |
| Actualisation OpenRouter | Alimenter le cache avec un premier modèle, modifier la réponse du double OpenRouter, puis charger la console. Le sélecteur reflète la nouvelle réponse même si le cache est encore valide. |
| Modèles KiloCode | Avec un double KiloCode renvoyant un modèle gratuit, vérifier que le sélecteur affiche une option préfixée `kilocode/` et libellée `Kilo · …`. Envoyer ce modèle et vérifier que l’agent KiloCode reçoit l’identifiant sans préfixe. Vérifier qu’un modèle KiloCode inconnu renvoie un `400` et qu’un modèle payant ou non textuel n’apparaît pas. |
| Modèles OpenCode | Avec un double OpenCode renvoyant un modèle gratuit, vérifier que le sélecteur affiche une option préfixée `opencode/` et libellée `OpenCode · …`. Envoyer ce modèle et vérifier que l’agent OpenCode reçoit l’identifiant sans préfixe. Vérifier qu’un modèle OpenCode inconnu renvoie un `400` et qu’un modèle payant ou non textuel n’apparaît pas. |
| Outils de la console IA | Activer les deux boutons et vérifier que les deux identifiants sont transmis. Avec le double qui appelle les deux outils, vérifier que leurs libellés et leurs URL cliquables figurent sous la première réponse. Pour un second tour avec Page web activé et aucun appel, vérifier la mention `Aucun outil utilisé` et l’absence de liens sous cette seconde réponse. |
| Agents et température | Le rôle sélectionné modifie le seul message système du contexte. Un agent inconnu utilise le prompt général. Les valeurs proches et hors bornes arrivent au fournisseur dans l’intervalle `[0, 2]`. |
| Mémoire | Avec le même cookie, envoyer deux tours en mode Session et vérifier que le second inclut le premier. Désactiver puis réactiver Session. Vérifier que le mode désactivé omet l’historique et que le mode réactivé le réutilise. Appeler l’effacement, vérifier le `204`, puis vérifier que le tour suivant repart d’un contexte vide. |
| Panneau de commandes IA | Vérifier que les boutons Agent, Tools et Session sont dans le panneau à droite du terminal sur grand écran. À 375 px, vérifier que les commandes s’affichent au-dessus du terminal et restent accessibles sans défilement horizontal. |
| Interface IA | Les boutons et le curseur sont utilisables au clavier. Le transcript, le focus, les états, les quatre compteurs et la télémétrie suivent le flux. Les trois panneaux sont raccourcis de 10 px supplémentaires. En disposition à trois colonnes, ils ont la même hauteur. À 375 × 800 px, le transcript mesure 296 px de haut et le terminal et ses actions restent utilisables sans défilement horizontal de la page. |
| Erreurs et annulation | Simuler une exception fournisseur, une réponse HTTP en erreur et une interruption du flux. Vérifier le rendu correspondant et l’état du bouton `Envoyer`. Effacer pendant un flux et vérifier la remise à zéro de l’affichage. |

Les tests de référence utilisent PHPUnit pour les routes et le contrat IA, Behat pour le site et son style, et Playwright avec axe-core pour les parcours navigateur. Le smoke test versionné applique axe sur l’accueil et parcourt Stimulus, Tailwind et la console IA avec le double de test. [Tests fonctionnels](../../tests/Controller/) · [Agent simulé](../../tests/Mock/StreamingAgent.php) · [Scénarios Behat](../../features/) · [Smoke test](../../tests/browser/smoke.js)

Le harnais s’exécute dans `php85`. Le mode `bin/verify --fast` lance aussi Biome, PHP CS Fixer, PHPStan, Rector et Behat. Les scénarios Behat de site vérifient le CSS compilé. Générer ce build avec `yarn build` s’il manque ou si Reprise pointe vers le serveur Vite. Le harnais complet détecte PostgreSQL et valide le schéma lorsque la base est joignable. `--with-db` exige cette validation. `--skip-db` rétablit le comportement par défaut, qui garde la détection active en mode complet. [Consignes du dépôt](../../AGENTS.md) · [Harnais](../../bin/verify) · [Contexte Behat](../../tests/Behat/Context/SiteContext.php)

## Écarts et décisions de réécriture

| Sujet | Référence et conséquence |
| --- | --- |
| Locale | La spécification, la configuration Symfony et les consignes du dépôt utilisent `fr_CH`. Le gabarit commun convertit cette locale en `fr-CH` pour le document HTML. |
| Clé OpenRouter | `config/packages/ai.yaml` lit `OPENROUTER_KEY`. Le fichier `.env` versionné déclare `OPENROUTER_API_KEY`. Pour les appels réels, fournir `OPENROUTER_KEY` dans l’environnement serveur ou dans `.env.local`. |
| Clé KiloCode | La plateforme `generic.kilocode` et le catalogue KiloCode lisent `KILOCODE_KEY` (avec repli vide via `env(default::…)`). Fournir `KILOCODE_KEY` dans l’environnement serveur ou dans `.env.local` pour que les modèles KiloCode apparaissent et soient appelés. |
| Clé OpenCode | La plateforme `generic.opencode` et le catalogue OpenCode lisent `OPENCODE_KEY` (avec repli vide via `env(default::…)`). Fournir `OPENCODE_KEY` dans l’environnement serveur ou dans `.env.local` pour que les modèles OpenCode apparaissent et soient appelés. |
| Terminal et rôle Poète | La documentation de la démo décrit encore une saisie et une sortie dans le même `textarea`, ainsi que des rimes et alexandrins pour Poète. Le code affiche un transcript séparé et demande seulement des vers. |
| Fin anormale du flux | La réception de `done` ou une annulation explicite figent les chronomètres. Les chemins d’erreur réseau et de fermeture sans `done` peuvent laisser les compteurs défiler. Pour la réécriture, décider si ces chemins doivent figer les temps et signaler explicitement l’interruption. |
| Effacement et requêtes simultanées | L’interface lance l’effacement en arrière-plan et autorise un nouvel envoi aussitôt. Le résultat d’un effacement concurrent avec une génération ou avec un autre onglet reste à définir et à vérifier si ce cas doit offrir une garantie. |
| Validation aux frontières | Fixer, si nécessaire, le comportement attendu pour les demandes vides envoyées directement à l’API, les limites d’historique et le rendu des liens et images provenant du Markdown du modèle. Le code de référence échappe le HTML brut et ne définit pas de politique applicative dédiée pour les URL Markdown. |
| Accessibilité des annonces IA | La barre du terminal présente `#ai-status` avec `role="status"` pour annoncer les changements d’état. La télémétrie du modèle est accessible dans le panneau de commandes. Pour la réécriture, étendre la vérification axe à cette page. |

Sources des écarts et cas limites. [Consignes du dépôt](../../AGENTS.md) · [Locale](../../config/packages/translation.yaml) · [Documentation IA existante](../test_ai.md) · [Contrôleur serveur](../../src/Controller/TestAiController.php) · [Contrôleur client](../../assets/controllers/test-ai_controller.js) · [Gabarit IA](../../templates/test_ai/index.html.twig)

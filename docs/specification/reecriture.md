# Spécification de réécriture de symfony base

**Version du code de référence** `287f329`

« symfony base » est un site public de démonstration en français. L’accueil `/` affiche la console HAL 9000. La console `/test_ai` reste accessible à son URL respective. L’option Session permet de transmettre les échanges précédents au modèle. [Spécification du site](site.md) · [Style](style.md)

## Contrat des routes

Les chemins s’entendent relativement à la racine de l’application. L’installation locale peut placer cette racine sous `/symfony-ux/public/`. Les noms de route sont utiles pour reproduire les liens et générer les URL dans Twig.

| Méthode d’usage | Chemin | Nom de route | Résultat attendu |
| --- | --- | --- | --- |
| `GET` | `/` | `app_ai_hal` | `200`, titre français `Test IA · HAL 9000 · symfony base`, en-tête `HAL 9000`, accepte `?lang=xx` |
| `GET` | `/test_ai` | `app_test_ai` | `200`, titre `Test IA · symfony base`, accepte `?lang=xx` |
| `POST` | `/test_ai/stream` | `app_test_ai_stream` | `200`, flux `text/event-stream`, ou `400` si le choix de modèle est invalide |
| `POST` | `/test_ai/session/clear` | `app_test_ai_session_clear` | `204`, corps vide |

`/test_ai` déclare une route sans restriction de méthode HTTP. L’accueil HAL `/` déclare `GET` et les deux actions IA déclarent `POST`. L’ancienne URL `/ai_hal` répond `404`, sans redirection. Le contrôleur `HomeController`, son template et la route `app_home` sont supprimés. Les routes de diagnostic Symfony appartiennent à l’environnement de développement. [Contrôleurs](../../src/Controller/) · [Routage Symfony 8.1](https://symfony.com/doc/8.1/routing.html#matching-http-methods)

En développement, la barre Symfony masque les requêtes de génération `/test_ai/stream` dans sa liste AJAX, à la racine du site comme sous un préfixe d’installation. Sur les deux consoles, après l’événement `done` et la fermeture du flux, la barre affiche le profil de la génération grâce à l’en-tête `X-Debug-Token`. Le panneau IA affiche les données du modèle de ce tour. Les fiches restent accessibles via `/_profiler`. [Configuration du profiler](../../config/packages/web_profiler.yaml) · [Client SSE](../../assets/controllers/test-ai_controller.js)

## Présentation commune

- Servir du HTML UTF-8, déclarer `lang="fr-CH"` à partir de la locale `fr_CH` sur les démonstrations générales ; les consoles déclarent leur langue active, y compris HAL à l’accueil. Utiliser `width=device-width, initial-scale=1` pour le viewport. Le titre par défaut est `symfony base`. Chaque page utilise le titre indiqué dans le tableau et le même favicon PNG, `public/favicon.png`. [Gabarit commun](../../templates/base.html.twig) · [Favicon](../../public/favicon.png)
- Utiliser le thème clair `atelier` pour les démonstrations générales, dont `/test_ai`. Les couleurs de fond de référence sont `#faf6ed` et `#f1e8d8`. Le texte principal est `#39332f`, la couleur primaire `#713743` et l’accent `#a66f59`. Prévoir Fraunces pour les titres, DM Sans pour le texte et DM Mono pour le texte à chasse fixe, avec des polices de repli. [Thème](../../assets/styles/app.css)
- Charger l’entrée d’assets `app` sur chaque page pour activer les styles, Stimulus et Turbo. Les liens depuis l’accueil sont des liens HTML ordinaires pris en charge par Turbo lorsque JavaScript est disponible. [Entrée front](../../assets/app.js) · [Contrôleurs UX](../../assets/controllers.json)

## Pages de démonstration

### Accueil

Afficher directement la console HAL, avec ses commandes, son flux et son sélecteur de langue. Les liens de langue de la route `app_ai_hal` doivent générer `/?lang=xx`. [Gabarit](../../templates/ai_hal/index.html.twig)

L’en-tête propose un lien présenté comme un bouton, libellé exactement `classic`, vers la route `app_test_ai` (`/test_ai`) dans le même onglet. Il reprend désormais la présentation métallique et le voyant des boutons HAL. À partir de 1120 px, le titre, le sous-titre, le bouton, les modèles et les langues tiennent sur une seule rangée ; le sous-titre anglais peut occuper deux lignes. Sur les écrans plus étroits, les éléments reviennent à la ligne sans débordement. Vérifier l’alignement à 1120 et 1280 px, l’accès au bouton à 375 px et la navigation vers la console classique.

## Consoles de conversation IA

Les deux consoles utilisent les actions `/test_ai/stream` et `/test_ai/session/clear`, le même contrôleur Stimulus et les mêmes catalogues de modèles. Chaque page initialise son propre transcript et ses réglages à l’ouverture. Avec le même cookie, l’option Session utilise le même historique serveur depuis les deux pages. [Contrôleur serveur](../../src/Controller/TestAiController.php) · [Contrôleur Stimulus](../../assets/controllers/test-ai_controller.js)

### Interface Test IA

L'en-tête de `/test_ai` ne comporte plus de titre ; le lien présenté comme un bouton `HAL` et un nouveau bouton `Aide` sont déplacés à côté du sélecteur de langue. Le bouton `HAL` ouvre la console HAL dans le même onglet via la route `app_ai_hal` (`/`). Le bouton `Aide` ouvre une popup (`<dialog>`) expliquant le fonctionnement de la console. Vérifier leur présence à côté du sélecteur de langue et la navigation de la console classique vers HAL.

La page `/test_ai` n'affiche plus le titre `Test IA` et utilise les utilitaires Tailwind CSS et les composants DaisyUI du thème commun. À partir du point de rupture `lg` (64 rem), la colonne gauche occupe l'espace disponible et regroupe le transcript défilant, la saisie et les actions `Envoyer` et `Effacer`. La colonne droite de 18 rem regroupe le modèle, la température, les boutons Agents, Tools et Options, puis la télémétrie. Sur un écran plus étroit, les réglages suivent la conversation dans la même colonne. [Gabarit](../../templates/test_ai/index.html.twig) · [Thème](../../assets/styles/app.css)

| Interaction | Comportement attendu |
| --- | --- |
| Ouvrir la page | Transcript et saisie vides, état `En attente`, aucun agent ni outil sélectionné, Session désactivée, température `0.7`. |
| Saisir une demande | La zone de saisie accepte plusieurs lignes. |
| Choisir un agent | Un seul bouton d’agent peut être actif. Un second clic sur l’agent actif le désactive. L’attribut `aria-pressed` reflète l’état de chaque bouton. |
| Basculer un outil | Dans le groupe `Tools` du panneau de commandes, les boutons `Wikipédia` et `Page web` reprennent le style des boutons d’agent. Chaque clic bascule uniquement l’outil choisi et met à jour son attribut `aria-pressed`. Les deux peuvent être actifs ensemble. La sélection au moment de l’envoi s’applique au tour. |
| Basculer Session | Le bouton a son propre `aria-pressed`. La valeur est lue au départ de chaque requête. |
| Régler la température | Le curseur couvre `0` à `2` par pas de `0.1`. La valeur est affichée à un chiffre décimal et envoyée avec la demande. |
| Envoyer une demande | Retirer les espaces de bord. Si la demande est vide ou qu’un flux est en cours, ignorer l’action. Sinon, ajouter la demande au transcript, vider la saisie, afficher `Génération…` et désactiver `Envoyer`. |
| Recevoir le flux | Afficher progressivement la réponse sous la demande. Les demandes sont affichées en texte brut avec les retours à la ligne. Les réponses sont rendues en Markdown GFM avec conservation des retours à la ligne simples et échappement du HTML brut. Le transcript défile jusqu’au dernier bloc. |
| Terminer un flux | Afficher sous la réponse les outils appelés et les URL de référence cliquables du tour, ou la mention `Aucun outil utilisé`. Afficher `Terminé.` et replacer le focus dans la zone de saisie. Le bouton `Envoyer` redevient disponible en sortie du flux. |
| Échec réseau ou HTTP | Afficher `Erreur : …` et réactiver `Envoyer`. Les erreurs du fournisseur IA suivent le contrat SSE ci-dessous. |
| Effacer | Annuler la lecture du flux, vider immédiatement la saisie, le transcript et la sortie intermédiaire. Afficher `En attente` et réinitialiser la télémétrie. Demander aussi l’effacement de l’historique serveur, même si Session est désactivée. L’agent, les outils, le modèle, la température et le réglage Session restent sélectionnés. |
| Quitter la console | Annuler la lecture du flux. Les données d’affichage et les réglages sont reconstruits lors d’une nouvelle ouverture. |

Le sélecteur libellé `Modèle` est une liste déroulante native dans le panneau des réglages. `Automatique` est sélectionné à l’ouverture et le choix en cours s’applique au prochain envoi. Un modèle sans prise en charge des outils est signalé sous le sélecteur. [Gabarit de la console](../../templates/test_ai/index.html.twig) · [Contrôleur de la console](../../assets/controllers/test-ai_controller.js)

Le transcript est une région `role="log"` nommée `Conversation` et peut recevoir le focus pour le défilement au clavier. La saisie est nommée `Votre demande`. Le bouton `Envoyer` déclenche l’envoi. [Contrôleur de la console](../../assets/controllers/test-ai_controller.js) · [Gabarit de la console](../../templates/test_ai/index.html.twig)

Le sélecteur libellé `Modèle` est une liste déroulante native dans le panneau des réglages. `Automatique` est sélectionné à l’ouverture et le choix en cours s’applique au prochain envoi. Un modèle sans prise en charge des outils est signalé sous le sélecteur. [Gabarit de la console](../../templates/test_ai/index.html.twig) · [Contrôleur de la console](../../assets/controllers/test-ai_controller.js)

### Sélecteur de langue

Les deux consoles affichent six drapeaux sous forme d’images PNG servies par le site. Les images représentent la France pour le français, le Royaume-Uni pour l’anglais, l’Allemagne pour l’allemand, l’Espagne pour l’espagnol, le Portugal pour le portugais et la Chine pour le chinois. Le texte alternatif de chaque image donne le nom de la langue. [Images](../../public/img/flags/) · [Source des drapeaux](https://flagpedia.net/download)

Sur `/test_ai`, le sélecteur déroulant sous le titre affiche le drapeau actif lorsqu’il est fermé. Sur `/`, les six drapeaux figurent dans l’en-tête du pupitre avec un voyant rouge pour la langue active. Les liens sont utilisables au clavier et signalent la langue active avec `aria-current`.

Choisir un drapeau actualise la console sur place avec Turbo, met à jour le paramètre `?lang=xx` et enregistre la préférence dans la session Symfony. Les deux consoles lisent cette préférence en l’absence de paramètre. Avant un choix explicite, le serveur utilise l’en-tête `Accept-Language` du navigateur avec un repli sur le français. Le drapeau actif correspond à la langue de l’interface et des messages système des prochains tours.

Le changement de langue conserve le brouillon, les demandes et les réponses avec leurs références, la télémétrie et les chronomètres. L’état des boutons d’agent et d’outils reste en vigueur, de même que la température et le modèle s’il figure toujours au catalogue. Sur `/test_ai`, le réglage Session est aussi conservé. Le flux d’une réponse en cours continue à alimenter le transcript. Un rechargement complet ou l’ouverture d’une autre console réinitialise l’état local.

Toutes les chaînes de l’interface (boutons, labels, libellés d’agent, télémétrie, statut, messages d’erreur) sont traduites via le composant Symfony Translation dans les fichiers `translations/messages.{fr,en,de,es,pt,zh}.php`. Les descriptions des agents (prompts système) sont également traduites et injectées comme message système du modèle en fonction de la langue active.

[Gabarit Test IA](../../templates/test_ai/index.html.twig) · [Gabarit HAL](../../templates/ai_hal/index.html.twig) · [Liens de langue](../../templates/test_ai/_language_links.html.twig) · [Contrôleur serveur](../../src/Controller/TestAiController.php)

### Interface HAL

`/` affiche le pupitre avec l’œil, les chronomètres et la température, un terminal de conversation et un panneau de commandes avec les agents, les outils et la télémétrie. Le sélecteur de modèle figure dans l’en-tête. Il comprend la liste native, la position dans le catalogue et deux flèches qui parcourent les modèles en boucle. Les flèches sont désactivées si seul `Automatique` est disponible. Le statut initial est `EN ATTENTE`. L’œil réagit à la frappe, passe en réflexion à l’envoi et signale les erreurs réseau ou HTTP. Un bouton `Aide` dans l’en-tête ouvre une popup expliquant le fonctionnement de la console. [Gabarit HAL](../../templates/ai_hal/index.html.twig) · [Comportement](../../assets/controllers/test-ai_controller.js) · [Style](style.md#démo-hal)

### Agents et appel au modèle

L’interface envoie un identifiant d’agent. Le serveur retire les espaces de bord de cet identifiant et cherche une correspondance exacte, sensible à la casse. `Agent::all()` et `Agent::find()` résolvent le libellé et la description pour la langue active de la console à partir des clés `agent.<id>` et `prompt.<id>`. La page utilise le libellé traduit. Le modèle reçoit la description traduite au prochain envoi. [Catalogue des agents](../../src/Agent.php) · [Traductions françaises](../../translations/messages.fr.php)

| Identifiant | Libellé | Rôle demandé au modèle |
| --- | --- | --- |
| `standard` | Standard | Répondre simplement dans la langue active, avec des mots courants et sans inventer. |
| `expert` | Expert | Jouer un expert arrogant, jargonnant et vantard qui se plaint et invente volontiers. |
| `erudit` | Courtisan | Jouer un courtisan galant, flatteur et distingué, d’une politesse extrême, très respectueux, utilisant l’écriture inclusive de politesse, avec un vocabulaire recherché et des mots rares, prêt à dire quelques mensonges sans en inventer, aimant briller en société et approuvant toujours son interlocuteur. |
| `poete` | Poète | S’exprimer uniquement en vers. |

Sans agent sélectionné ou avec un identifiant inconnu, le serveur utilise le message système général `prompt.default` dans la langue active. Le rôle détermine le message système et le modèle sélectionné détermine le service Symfony AI appelé. L’appel active le streaming, fixe `max_tokens` à `1024` et transmet la température effective du tour. [Contrôleur IA](../../src/Controller/TestAiController.php) · [Configuration IA](../../config/packages/ai.yaml)

### Catalogues de modèles

Le sélecteur commence par `Automatique` (`openrouter/auto`), puis présente les modèles OpenRouter, KiloCode et OpenCode, triés par nom au sein de chaque fournisseur. Un modèle du catalogue doit accepter et produire du texte. Le mode automatique délègue le choix du modèle à OpenRouter, qui applique le tarif du modèle choisi. [Ordre des catalogues](../../src/Controller/TestAiController.php)

À chaque ouverture, le serveur rafraîchit le catalogue de chaque fournisseur dont la clé est configurée. Les deux pages désactivent la mise en cache des aperçus Turbo. Pour valider une sélection à l’envoi, le serveur réutilise une réponse valide sans la rafraîchir : les requêtes IA ne rafraîchissent jamais les catalogues, qui ne le sont que lorsqu’une page est ouverte ou lorsque le cache est vide. Une réponse valide est une réponse `200` dont la liste `data`, après filtrage, contient au moins un modèle ; elle est enregistrée sans date d’expiration. Cette conservation illimitée suppose une durée de vie par défaut nulle du pool `cache.app` (`defaultLifetime: 0`) : une entrée sans date d’expiration hérite de cette durée et deviendrait périssable selon cette durée si le pool recevait une durée par défaut non nulle. Une réponse `200` sans modèle exploitable — `data` vide ou entièrement filtrée — est traitée comme un échec : elle n’est conservée que trente secondes afin de retenter le rafraîchissement rapidement. Un échec d’appel HTTP est journalisé en avertissement avec le fournisseur et la nature de l’erreur, sans jamais exposer la clé API. Pour un fournisseur sans clé ou indisponible, le catalogue distant est vide. La liste présente `Automatique` et les options des fournisseurs qui ont répondu. [Chargement des catalogues](../../src/Controller/TestAiController.php) · [Gabarit Test IA](../../templates/test_ai/index.html.twig) · [Gabarit HAL](../../templates/ai_hal/index.html.twig)

| Fournisseur | Catalogue interrogé par `GET` et clé serveur | Filtre des modèles textuels gratuits | Libellé et identifiant |
| --- | --- | --- | --- |
| OpenRouter | `https://openrouter.ai/api/v1/models/user`, `OPENROUTER_KEY` | Tarifs d’entrée, de sortie et par requête à zéro. Le tarif par requête est facultatif. | `OpenRouter · …`, identifiant du fournisseur. [Catalogue](../../src/Ai/OpenRouterModelCatalog.php) |
| KiloCode | `https://ai-gateway.kilo.ai/api/v1/models`, `KILOCODE_KEY` | `isFree: true` ou mêmes tarifs nuls que pour OpenRouter. | `Kilo · …`, préfixe `kilocode/`. [Catalogue](../../src/Ai/KiloCodeModelCatalog.php) |
| OpenCode | `https://opencode.ai/inference/openai/v1/models`, `OPENCODE_KEY` | Coûts d’entrée et de sortie du texte à zéro. | `OpenCode · …`, préfixe `opencode/`. [Catalogue](../../src/Ai/OpenCodeModelCatalog.php) |
| Qwen36 | `{base_url}/models`, `QWEN36_KEY` | Modèles texte de la plateforme Qwen36. Capacité d'outils configurable par plateforme et par modèle (`app.qwen.tools_configuration`), sinon déduite des métadonnées d'outils du fournisseur, avec repli sur la compatibilité. | `Qwen36 · …`, préfixe `qwen36/`. [Catalogue](../../src/Ai/QwenModelCatalog.php) |
| Qwen38 | `{base_url}/models`, `QWEN38_KEY` | Modèles texte de la plateforme Qwen38. Capacité d'outils configurable par plateforme et par modèle (`app.qwen.tools_configuration`), sinon déduite des métadonnées d'outils du fournisseur, avec repli sur la compatibilité. | `Qwen38 · …`, préfixe `qwen38/`. [Catalogue](../../src/Ai/QwenModelCatalog.php) |

Hors mode automatique, valider l’identifiant complet contre les catalogues et vérifier la prise en charge des outils si le tour en demande. Retirer `kilocode/`, `opencode/`, `qwen36/` ou `qwen38/` avant de transmettre l’identifiant à la plateforme correspondante. Les identifiants OpenRouter sont transmis tels quels. [Contrôleur IA](../../src/Controller/TestAiController.php) · [Configuration des plateformes](../../config/packages/ai.yaml)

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
| `model` | Identifiant facultatif. Une valeur absente ou `null` utilise `openrouter/auto`. Hors mode automatique, le modèle doit figurer dans le catalogue gratuit (OpenRouter, KiloCode préfixé `kilocode/`, OpenCode préfixé `opencode/`, Qwen36 préfixé `qwen36/` ou Qwen38 préfixé `qwen38/`) et prendre en charge les outils si le tour en demande. Le préfixe `kilocode/`, `opencode/`, `qwen36/` ou `qwen38/` sélectionne l’agent du fournisseur et est retiré avant l’appel. Une sélection invalide produit un `400` JSON avec un champ `error` avant l’ouverture du flux. |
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

L’ordre des événements applicatifs est `message` zéro à plusieurs fois, puis `usage`, `references` et `done`. Le client écarte les événements de diagnostic Symfony du rendu Turbo. Une exception pendant l’appel au fournisseur ou la lecture de son flux produit un `message` contenant `Erreur de l’IA : ` suivi du texte de l’exception. Le serveur remplace alors son texte cumulé et poursuit la séquence de fin. L’affichage actuel ne recopie un texte cumulé que si sa longueur augmente. Une erreur plus courte qu’une réponse déjà affichée peut ainsi rester invisible dans le transcript. [Gabarits Turbo Stream](../../templates/test_ai/_stream.html.twig) · [Gestion serveur](../../src/Controller/TestAiController.php) · [Rendu client](../../assets/controllers/test-ai_controller.js)

### Mémoire serveur et transcript

| Donnée | Portée | Règles |
| --- | --- | --- |
| Transcript visible | Mémoire JavaScript de la page | Contient tous les tours affichés sur la page, quel que soit le réglage Session. Le sélecteur de langue conserve le transcript. Un rechargement complet démarre un transcript vide. |
| Réglages de la console | Mémoire de la page | Agent actif, modèle, outils actifs, mode Session et température sont des réglages du prochain envoi. Le sélecteur de langue les conserve tant que les choix restent disponibles. |
| Historique envoyé au modèle | Session serveur identifiée par le cookie Symfony | Stocker sous `test_ai.history` une liste ordonnée de paires `{user: string, assistant: string}`. Les entrées mal formées sont ignorées. L’historique est commun aux agents et aux deux consoles pour une même session HTTP. |

Avec Session activée, le serveur ajoute à chaque requête les paires existantes dans leur ordre d’origine puis enregistre le nouveau tour à la fin de la génération, avant `usage` et `done`. Le code actuel enregistre également une réponse vide ou le message d’erreur produit par le serveur. Avec Session désactivée, le modèle reçoit seulement le prompt système et la demande courante. L’historique déjà stocké reste disponible pour une activation ultérieure, y compris après rechargement avec le même cookie. Il n’existe pas de commande de restauration du transcript visible. Le code ne fixe ni plafond de tours ni durée de conservation distincte de celle de la session PHP.

`POST /test_ai/session/clear` supprime uniquement `test_ai.history` pour la session courante et retourne `204`. L’effacement local est immédiat et l’interface actuelle traite l’appel serveur en arrière-plan, sans afficher son éventuel échec. Pour une implémentation Symfony, démarrer la session réelle avant l’envoi des en-têtes lorsque la mémoire est active, neutraliser la sauvegarde automatique par une session en mémoire pendant la préparation de la réponse, puis rétablir la session réelle dans le générateur et sauvegarder explicitement le tour. [Contrôleur IA](../../src/Controller/TestAiController.php) · [Session Symfony](../../config/packages/framework.yaml)

### Chronomètres et télémétrie

La console `/` affiche quatre chronomètres à sept segments `HH:MM:SS.CC`, calculés avec une horloge monotone côté navigateur. Ils démarrent à `00:00:00.00`. Le chronomètre **Session** mesure un cumul sur la page courante, indépendant du bouton **Session** qui contrôle la mémoire serveur. [Gabarit de la démo HAL](../../templates/ai_hal/index.html.twig)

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
| Serveur | Symfony `8.1.*`, Twig et front controller `public/index.php`. Le projet déclare PHP `>=8.4`. Les versions verrouillées de composants Symfony exigent PHP `>=8.4.1`. L’exécution de référence a été vérifiée avec PHP `8.5.14`. |
| Frontend | Symfony Reprise, Vite, Stimulus, Turbo, Tailwind CSS 4, DaisyUI 5 et Marked. Le build utilise Yarn 1.22 avec Node.js 26 dans `php85`. Reprise 1.5 accepte les branches Node.js 22 à partir de 22.18, 24 à partir de 24.11, ou 26 et ultérieures. L’entrée `assets/app.js` compile vers `public/build/`, que Twig référence avec les fonctions Reprise. |
| Configuration IA | `OPENROUTER_KEY`, `KILOCODE_KEY`, `OPENCODE_KEY`, `QWEN36_KEY` et `QWEN38_KEY` côté serveur pour les fournisseurs correspondants. Le navigateur échange avec Symfony sur la même origine. En environnement `test`, un double déterministe fournit le flux. |
| Données | Les interactions de ces pages utilisent la session Symfony et la mémoire du navigateur. `DATABASE_URL` configure Doctrine pour PostgreSQL. Le projet ne définit aucune entité métier ni migration applicative. |
| Déploiement | La spécification de site demande un accès web sur le port 80. L’environnement local expose le site sur `http://localhost:1085/symfony-ux/public/`. Servir les fichiers publics, router les autres chemins vers Symfony et laisser le flux SSE passer progressivement, sans mise en tampon par l’intermédiaire HTTP. |

Dans le conteneur `php85`, depuis `/var/www/symfony-ux`, installer les dépendances verrouillées avec `composer install` et `yarn install --frozen-lockfile`, puis compiler avec `yarn build`. Configurer `APP_SECRET` pour Symfony et `DEFAULT_URI` pour la génération d'URL hors requête HTTP. Le mode de développement Vite utilise le port 5173. En production, Reprise met les entrées en cache. Vider le cache Symfony après une nouvelle compilation. [Dépendances PHP](../../composer.json) · [Dépendances JS](../../package.json) · [Configuration Vite](../../vite.config.js) · [Configuration Reprise](../../config/packages/reprise.yaml) · [Routage](../../config/packages/routing.yaml) · [Spécification du site](site.md)

### Déploiement Render

L'image de production est définie par [Dockerfile](../../Dockerfile) (étapes Composer sans dépendances de développement, build Vite/Reprise/Tailwind avec Node.js 26 et Yarn 1, runtime Apache `php:8.5-apache` compilant les extensions `intl`, `pdo_pgsql` et `zip`, l'OPcache étant fourni par l'image de base). Le serveur écoute sur `0.0.0.0`, sur le port de la variable `PORT` (10000 par défaut chez Render), d'après [docker/apache/entrypoint.sh](../../docker/apache/entrypoint.sh) ; le cache de production y est compilé au premier démarrage avec les variables d'environnement réelles. Le workflow [Build and deploy](../../.github/workflows/deploy.yml) publie l'image `ghcr.io/athos99/symfony-ux` (`latest` et `sha-<commit>`, plateforme `linux/amd64`) puis appelle le deploy hook Render saisi dans le secret `RENDER_DEPLOY_HOOK`. Le hook n'est appelé que depuis la branche par défaut, seule à publier `latest` ; un déclenchement manuel depuis une autre branche construit l'image sans redéployer le service. Les poussées qui ne touchent que la documentation ne déclenchent pas le workflow ; les deux jobs ont une durée maximale et l'appel du hook est borné en délai, avec réessais sur erreur transitoire ; les actions sont épinglées par SHA de commit. Le fichier `.env` n'est ni versionné ni présent dans l'image (`.gitignore`, [.dockerignore](../../.dockerignore)) ; `.env.example` documente les variables attendues ; les valeurs par défaut de développement et de test, non sensibles, vivent dans `.env.dev` et `.env.test` (versionnés) et les secrets locaux dans `.env.local` (ignoré par Dotenv en environnement de test) : un clone frais fonctionne sans créer de `.env` local. Les secrets de production (`APP_SECRET`, `DATABASE_URL`, clés des fournisseurs IA) et `DEFAULT_URI` sont définis comme variables d'environnement du service Render, chiffrées au repos. Le paquet GHCR est **public** (option A du mode d'emploi) : Render tire l'image sans identifiants de registre. Le fichier verrou `composer.lock` a été actualisé pour couvrir les advisorys de sécurité connus, de sorte que `composer audit` passe. Procédure complète : [Mode d'emploi de déploiement](../deploiement.md).

## Critères de recette

| Parcours | Résultat vérifiable |
| --- | --- |
| Pages publiques | Les quatre pages répondent `200`. L’accueil affiche HAL 9000 et `/ai_hal` répond `404`. Le titre, le favicon, la langue du document et les assets respectent le gabarit commun. |
| Stimulus et Turbo | Depuis l’accueil HAL, les liens de langue fonctionnent avec Turbo à l’URL `/?lang=xx`. |
| Galerie | Les composants s’affichent sur mobile et bureau. La réinitialisation native restaure les valeurs initiales du formulaire et l’accordéon ouvre au plus une section. |
| IA avec double déterministe | Une demande produit cinq `message` dont le texte cumulé final est `Bonjour, monde !`, puis `usage` avec `openrouter/auto`, `12`, `34`, `46`, suivi de `references` et `done`. Le transcript final présente la demande et une seule réponse. Les indicateurs du panneau de commandes affichent le modèle, les tokens émis et reçus, ainsi que le débit. |
| Profiler IA | En développement, envoyer deux demandes successives. Après chacune, ouvrir le panneau IA depuis la barre et vérifier que le profil correspond au `POST /test_ai/stream` du tour et contient sa réponse. |
| Sélecteur de modèle | Vérifier que la liste libellée `Modèle` figure dans les réglages et reste utilisable à 375 px. Le mode automatique apparaît en premier et les modèles de conversation sont triés par nom au sein de chaque fournisseur. Changer de modèle et vérifier que le flux et la télémétrie reflètent le choix envoyé. Vérifier la liste de repli si le catalogue échoue et l’erreur retournée pour un identifiant inconnu ou un modèle incompatible avec les outils sélectionnés. |
| Sélecteur de langue | Vérifier les six PNG, leurs noms accessibles, les traductions et le drapeau actif. Sur `/test_ai`, modifier les réglages, envoyer une demande, saisir un brouillon puis choisir un drapeau au clavier. Vérifier les réglages, le brouillon, les échanges et les références. Sur `/`, choisir un drapeau pendant une génération et vérifier que la réponse s’affiche jusqu’au bout. En ouvrant une autre console, vérifier qu’elle reprend la langue de la session et démarre avec un transcript vide. |
| Actualisation OpenRouter | Alimenter le cache avec un premier modèle, modifier la réponse du double OpenRouter, puis charger la console. Le sélecteur reflète la nouvelle réponse même si le cache est encore valide. Envoyer ensuite une demande pour un modèle du catalogue : la réponse est validée depuis la réponse en cache et aucun appel catalogue n’est émis. |
| Catalogues dégradés | Simuler un fournisseur renvoyant `200` avec une `data` vide ou uniquement des modèles filtrés (payants ou non textuels). Vérifier que ce catalogue dégradé n’est pas conservé durablement : il est interrogé de nouveau après trente secondes et le sélecteur ne présente, entre-temps, que les autres fournisseurs. Simuler une panne HTTP et vérifier qu’un avertissement journalisé mentionne le fournisseur et la nature de l’erreur, sans exposer la clé API. |
| Modèles KiloCode | Avec un double KiloCode renvoyant un modèle gratuit, vérifier que le sélecteur affiche une option préfixée `kilocode/` et libellée `Kilo · …`. Envoyer ce modèle et vérifier que l’agent KiloCode reçoit l’identifiant sans préfixe. Vérifier qu’un modèle KiloCode inconnu renvoie un `400` et qu’un modèle payant ou non textuel n’apparaît pas. |
| Modèles OpenCode | Avec un double OpenCode renvoyant un modèle gratuit, vérifier que le sélecteur affiche une option préfixée `opencode/` et libellée `OpenCode · …`. Envoyer ce modèle et vérifier que l’agent OpenCode reçoit l’identifiant sans préfixe. Vérifier qu’un modèle OpenCode inconnu renvoie un `400` et qu’un modèle payant ou non textuel n’apparaît pas. |
| Modèles Qwen36 et Qwen38 | Avec un double Qwen renvoyant des modèles gratuits sur chaque plateforme, vérifier que le sélecteur affiche des options préfixées `qwen36/` et `qwen38/` libellées `Qwen36 · …` et `Qwen38 · …`, sans avertissement d'outils indisponibles. Envoyer un modèle de chaque plateforme avec un outil activé et vérifier que l'agent correspondant (`qwen36` ou `qwen38`) reçoit l'identifiant sans préfixe ainsi que les fonctions de l'outil. Vérifier qu'un modèle Qwen inconnu renvoie un `400`. Le scénario Behat `@site` couvre le parcours de bout en bout avec l'outil Wikipédia activé (option `data-tools="true"`, `200` sans l'erreur « Ce modèle ne prend pas en charge les outils », fonctions `wikipedia_search` et `wikipedia_article` transmises). Vérifier que la capacité configurable (`app.qwen.tools_configuration`, clé plateforme puis clé modèle) primer sur les métadonnées du fournisseur, et que modifier la définition des capacités invalide les entrées de cache des plateformes Qwen. |
| Outils de la console IA | Activer les deux boutons et vérifier que les deux identifiants sont transmis. Avec le double qui appelle les deux outils, vérifier que leurs libellés et leurs URL cliquables figurent sous la première réponse. Pour un second tour avec Page web activé et aucun appel, vérifier la mention `Aucun outil utilisé` et l’absence de liens sous cette seconde réponse. |
| Agents et température | Choisir le même rôle dans chacune des six langues et vérifier que le libellé affiché et le message système reçu par le double correspondent à la langue choisie. Un agent inconnu utilise le prompt général. Les valeurs proches et hors bornes arrivent au fournisseur dans l’intervalle `[0, 2]`. |
| Mémoire | Avec le même cookie, envoyer deux tours en mode Session et vérifier que le second inclut le premier. Désactiver puis réactiver Session. Vérifier que le mode désactivé omet l’historique et que le mode réactivé le réutilise. Appeler l’effacement, vérifier le `204`, puis vérifier que le tour suivant repart d’un contexte vide. |
| Mise en page de `/test_ai` | Vérifier la grande colonne Conversation à gauche et la colonne Réglages à droite sur grand écran. À 375 px, vérifier l’ordre Conversation puis Réglages et l’absence de défilement horizontal. Vérifier que la page utilise le thème commun et que le contenu généré est également dépourvu de classes du pupitre. |
| Accueil HAL `/` | Vérifier l’en-tête HAL 9000, la présence de l’œil dans son état initial et les quatre chronomètres à zéro. Vérifier la présence du sélecteur natif et de ses flèches dans l’en-tête, puis l’accès au terminal sur petit écran. |
| Interface IA | Utiliser les boutons et le curseur au clavier. Vérifier que le transcript, les états et la télémétrie suivent le flux, puis que le focus revient dans la zone de saisie. Vérifier qu’`Effacer` vide le transcript et réinitialise la télémétrie tout en conservant les réglages. |
| Erreurs et annulation | Simuler une exception fournisseur, une réponse HTTP en erreur et une interruption du flux. Vérifier le rendu correspondant et l’état du bouton `Envoyer`. Effacer pendant un flux et vérifier la remise à zéro de l’affichage. |

Les tests de référence utilisent PHPUnit pour les routes et le contrat IA, Behat pour le site et son style, et Playwright avec axe-core pour les parcours navigateur. Le smoke test versionné applique axe sur l’accueil HAL, ouvre les trois autres démos et vérifie l’envoi, la télémétrie et l’effacement sur `/test_ai`, ainsi que la génération et le changement de langue sur HAL à `/`, avec le double de test. [Tests fonctionnels](../../tests/Controller/) · [Agent simulé](../../tests/Mock/StreamingAgent.php) · [Scénarios Behat](../../features/) · [Smoke test](../../tests/browser/smoke.js)

Le harnais s’exécute dans `php85`. Le mode `bin/verify --fast` lance aussi Biome, PHP CS Fixer, PHPStan, Rector et Behat. Les scénarios Behat de site vérifient le CSS compilé. Générer ce build avec `yarn build` s’il manque ou si Reprise pointe vers le serveur Vite. L’application ne comporte aucune base de données : le harnais complet n’effectue aucune validation Doctrine et les options `--with-db`/`--skip-db` ont été retirées. [Consignes du dépôt](../../AGENTS.md) · [Harnais](../../bin/verify) · [Contexte Behat](../../tests/Behat/Context/SiteContext.php)

## Écarts et décisions de réécriture

| Sujet | Référence et conséquence |
| --- | --- |
| Locale | La configuration Symfony utilise `fr_CH`. Les consoles utilisent leur langue active pour la requête et le HTML ; ce comportement s’applique désormais à l’accueil HAL, avec `fr` comme repli. |
| Clé OpenRouter | `config/packages/ai.yaml` lit `OPENROUTER_KEY`. L'ancien fichier `.env` déclarait `OPENROUTER_API_KEY` : le nom a été corrigé dans `.env.example` et le mode d'emploi de déploiement (tableau des variables Render). Pour les appels réels, fournir `OPENROUTER_KEY` dans l'environnement serveur ou dans `.env.local`. |
| Fichier `.env` | `.env` était versionné avec des valeurs par défaut non secrètes ; il a été retiré du suivi Git et exclu du contexte Docker. `.env.example` le remplace comme documentation et `.env.dist` (non sensible) sert de repli dans l'image, car Dotenv charge `.env.dist` quand `.env` est absent. Les valeurs par défaut de développement et de test, non sensibles, sont relocataires dans `.env.dev` et `.env.test` (versionnés) : un clone frais fonctionne sans créer de `.env` local. Les secrets (clés d'API) vivent dans `.env.local` (non versionné), que Dotenv ignore en environnement de test pour garantir des résultats reproductibles. |
| Clés KiloCode et OpenCode | Les plateformes lisent les variables `KILOCODE_KEY` et `OPENCODE_KEY`. Chaque catalogue utilise un repli vide si sa variable est absente. Fournir la clé du fournisseur dans l’environnement serveur ou dans `.env.local` pour proposer et appeler ses modèles. |
| Rafraîchissement des catalogues | Les catalogues de modèles ne sont plus rafraîchis à chaque requête IA : une réponse valide — `200` dont la `data` contient au moins un modèle après filtrage — est conservée sans date d’expiration (illimitée tant que `cache.app` a `defaultLifetime: 0`, cas actuel ; une entrée sans date d’expiration hérite de la durée par défaut du pool) et le rafraîchissement forcé n’a lieu qu’au chargement des pages. Une réponse sans modèle exploitable et un échec restent retentés après trente secondes ; les échecs d’appels HTTP sont journalisés en avertissement sans exposer la clé API. |
| Clés de cache Qwen | Les deux plateformes Qwen peuvent partager la même clé API : leur clé de cache distingue l'identifiant de plateforme (`qwen.models.qwen36.…` et `qwen.models.qwen38.…`), une empreinte du `baseUrl`, une empreinte de la clé API et l'empreinte SHA-256 de la configuration des capacités d'outils. Les entrées ne se recouvrent plus, ni le `baseUrl` ni la clé ne figurent en clair dans la clé de cache, et tout changement de la configuration des capacités rend les entrées existantes obsolètes sans purge manuelle (règle d'invalidation : l'empreinte fait partie de la clé). |
| Prise en charge des outils Qwen | Les plateformes Qwen36 et Qwen38 sont des serveurs d'inférence dédiés compatibles OpenAI (vLLM et LiteLLM) qui exécutent les appels de fonctions, mais leur réponse `GET /models` au format OpenAI standard n'expose aucune capacité d'outils. La capacité est configurable par plateforme et par modèle via le paramètre `app.qwen.tools_configuration` (clé plateforme `qwen36`/`qwen38`, puis clé modèle `qwen36/<identifiant>`, la clé modèle prime sur la clé plateforme) ; à défaut de configuration, le catalogue déduit la capacité des métadonnées d'outils exposées par le fournisseur — `supported_parameters` contenant « tools » (convention OpenRouter) ou `capabilities.tools.supported` (convention OpenCode) — et retombe sur la compatibilité quand aucune métadonnée n'existe. Le comportement par défaut, vérifié contre les plateformes réelles (`finish_reason: tool_calls`), conserve donc `tools: true` pour `qwen36/` et `qwen38/` : le `400` « Ce modèle ne prend pas en charge les outils. » et l'avertissement d'interface ne les visent plus. Couvert par des tests unitaires des deux chemins (configuration et détection), par les tests d'invalidation du cache et par le scénario Behat de bout en bout avec l'outil Wikipédia. La documentation opérateurs (clés modèle et plateforme, formats de métadonnées acceptés, exemple de configuration, effet de l'empreinte sur le cache) figure dans `docs/test_ai.md`, section 8, avec une note d'exploitation sur la conservation sans date d'expiration et l'invalidation des clés `qwen.models.*`. |
| Couverture du cache de production | Le pool `cache.app` est un `FilesystemAdapter` à durée de vie par défaut nulle. Des tests dédiés (`tests/Ai/ModelCatalogFilesystemCacheTest.php`) le couvrent sur un répertoire isolé par exécution : conservation et réutilisation par une nouvelle instance (réponse valide sans date d’expiration), TTL de trente secondes des échecs (entrée relue dans la fenêtre, retentée une fois expirée) et clés distinctes pour les deux plateformes Qwen partageant la même clé API. L’expiration est pilotée par une horloge injectée : le `FilesystemAdapter` de Symfony n’acceptant pas d’horloge (seul l’`ArrayAdapter` en propose une), les tests passent par un doublant à horloge (`tests/Mock/ClockAwareFilesystemAdapter.php`, alimenté par le `MockClock` de `symfony/clock`) qui remplace `time()` par une horloge contrôlable dans `doFetch()`/`doSave()`/`doHave()`/`prune()`, sans réécrire l’horodatage d’expiration dans le fichier. Les tests unitaires reposant sur l’`ArrayAdapter` (`ModelCatalogCacheTest`) restent inchangés. |
| Ordre des sélecteurs CSS | Les règles d'état de `.btn` (`app.css`) et de `.hal-agent` et `.hal-btn` (`ai_hal.css`) sont classées par spécificité croissante pour satisfaire Biome `noDescendingSpecificity` : `disabled` et `focus-visible` précèdent `active:not(...)`. Rendu inchangé : propriétés disjointes (`outline` d'un côté, `transform`/`box-shadow` de l'autre) ou états mutuellement exclusifs (`:disabled` vs `:not(:disabled)`). `dialog.help-dialog .btn` (faux positif : `margin-top` seul) et les `!important` volontaires des champs (`noImportantStyles` ; DaisyUI écrase ses règles après `@layer components`) portent une exclusion `biome-ignore` commentée ; `app.js` appelle `startStimulusApp()` sans affectation inutilisée. `yarn biome:check` ne remonte plus d'avertissement. |
| Rôle Poète | La documentation de la démo décrit des rimes et alexandrins. Le catalogue demande de s’exprimer uniquement en vers. |
| Fin anormale du flux | Sur `/`, la réception de `done` ou une annulation explicite figent les chronomètres. Les chemins d’erreur réseau et de fermeture sans `done` peuvent laisser les compteurs défiler. Pour la réécriture, décider si ces chemins doivent figer les temps et signaler explicitement l’interruption. |
| Effacement et requêtes simultanées | L’interface lance l’effacement en arrière-plan et autorise un nouvel envoi aussitôt. Le résultat d’un effacement concurrent avec une génération ou avec un autre onglet reste à définir et à vérifier si ce cas doit offrir une garantie. |
| Validation aux frontières | Fixer, si nécessaire, le comportement attendu pour les demandes vides envoyées directement à l’API, les limites d’historique et le rendu des liens et images provenant du Markdown du modèle. Le code de référence échappe le HTML brut et ne définit pas de politique applicative dédiée pour les URL Markdown. |
| Accessibilité des annonces IA | Les deux consoles présentent `#ai-status` avec `role="status"` pour annoncer les changements d’état. Sur `/test_ai`, la télémétrie est exposée comme liste de définitions dans les réglages. L’extension du contrôle axe aux deux consoles reste à faire. |

Sources des écarts et cas limites. [Consignes du dépôt](../../AGENTS.md) · [Locale](../../config/packages/translation.yaml) · [Documentation IA existante](../test_ai.md) · [Contrôleur serveur](../../src/Controller/TestAiController.php) · [Contrôleur client](../../assets/controllers/test-ai_controller.js) · [Gabarit IA](../../templates/test_ai/index.html.twig)

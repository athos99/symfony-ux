# Démo « Test IA » — terminal de chat en streaming

Cette page de démonstration (`/test_ai`) montre comment afficher la réponse d'un
modèle de langage **au fil de l'eau** (token par token) avec le bundle
**Symfony AI**, **Symfony UX Turbo** (Turbo Streams) et **Stimulus**.

Elle s'inspire du mode de UI « Turbo Stream Bot » de la démo officielle
<https://ai.symfony.com/> (dépôt `symfony/ai-demo`), adapté au socle de ce projet
(Turbo + Stimulus, sans LiveComponent).

## Vue d'ensemble

```
Navigateur (Stimulus)                Serveur (Symfony)
─────────────────────                ─────────────────
1. Clic « Envoyer »  ──POST JSON──▶  TestAiController::streamResponse()
2. lit le flux SSE    ◀──SSE────────  AgentInterface::call(..., stream: true)
3. renderStreamMessage()             pour chaque TextDelta → ServerEvent(Turbo Stream)
   met à jour #ai-output
4. affiche la réponse dans la conversation
```

## Fichiers créés / modifiés

| Fichier | Rôle |
| --- | --- |
| `config/packages/ai.yaml` | Configuration du bundle AI (plateforme OpenRouter + agent `default`). |
| `composer.json` | Ajout de `symfony/ai-bundle`, `symfony/ai-agent`, `symfony/ai-open-router-platform`. |
| `src/Controller/TestAiController.php` | Page + endpoint SSE de streaming. |
| `src/Agent.php` | Définition des rôles d'agent (identifiant, nom, description). |
| `templates/test_ai/index.html.twig` | Conversation, saisie et réglages avec le thème commun. |
| `templates/test_ai/_stream.html.twig` | Fragments Turbo Stream (`update` / `end`). |
| `assets/controllers/test-ai_controller.js` | Contrôleur Stimulus (fetch SSE + rendu Turbo). |
| `config/services_test.yaml` | Surcharge l'agent par un `MockAgent` en environnement de test. |
| `tests/Mock/StreamingAgent.php` | Double d'agent déterministe pour les tests. |
| `tests/Controller/TestAiControllerTest.php` | Tests fonctionnels. |

## 1. Configuration du bundle Symfony AI

`config/packages/ai.yaml` déclare une plateforme (OpenRouter) et un agent
`default` qui l'utilise avec le modèle `openrouter/auto` :

```yaml
ai:
    platform:
        openrouter:
            api_key: '%env(OPENROUTER_KEY)%'
    agent:
        default:
            platform: 'ai.platform.openrouter'
            model:
                name: 'openrouter/auto'
                options:
                    temperature: .6
            include_sources: true
```

L'agent `default` est injecté dans le contrôleur via le type
`Symfony\AI\Agent\AgentInterface $default` (alias de service créé par le bundle).

## 2. Contrôleur : page + endpoint SSE

### Page

```php
#[Route('/test_ai', name: 'app_test_ai')]
public function index(): Response
{
    return $this->render('test_ai/index.html.twig');
}
```

### Endpoint de streaming

```php
#[Route('/test_ai/stream', name: 'app_test_ai_stream', methods: ['POST'])]
public function streamResponse(Request $request, AgentInterface $default): EventStreamResponse
```

Points clés :

- **`EventStreamResponse`** (Symfony) : renvoie des événements
  **Server-Sent Events** (`text/event-stream`). Le client reçoit chaque
  `ServerEvent` dès qu'il est émis.
- **Session factice** : on remplace la session par une `MockArraySessionStorage`
  pendant le streaming. Sans cela, Symfony tenterait de sauvegarder la session
  **après** l'envoi des en-têtes HTTP, ce qui lève l'erreur
  `headers already sent`. On restaure la vraie session à l'intérieur du
  générateur.
- **Appel agent en mode streamé** :

  ```php
  $execution = $default->call($messages, ['stream' => true, 'max_tokens' => 1024]);
  foreach ($execution->asStream() as $delta) {
      if ($delta instanceof TextDelta) { /* fragment de texte */ }
  }
  ```

  `asStream()` renvoie un générateur de `DeltaInterface`. On ne garde que les
  `TextDelta` (texte), en ignorant les deltas de « réflexion » ou d'outils.
- **Gestion d'erreur** : un `try/catch` pousse un Turbo Stream d'erreur dans le
  terminal (ex. crédits épuisés sur OpenRouter) au lieu d'une page HTML 500
  inexploitable par un client SSE.
- **`max_tokens`** : plafonné pour rester dans un budget de crédits raisonnable.

### Construction des messages

```php
$messages = new MessageBag(
    Message::forSystem('Tu es un assistant de démonstration. ...'),
    Message::ofUser($message),
);
```

`MessageBag` est le sac de messages envoyé à l'agent ; `Message::forSystem()`
définit le rôle du bot, `Message::ofUser()` la demande.

## 3. Fragments Turbo Stream

`templates/test_ai/_stream.html.twig` contient deux blocs :

- **`update`** : `<turbo-stream action="update" target="ai-output">` remplace le
  contenu de `#ai-output` par le texte **cumulé** de la réponse.
- **`end`** : met à jour `#ai-status` (« Terminé. »).

Chaque fragment est encapsulé dans un `ServerEvent(data, type)` :

```php
yield new ServerEvent($turboStreamHtml, 'message'); // ... puis 'done' à la fin
```

> Note : le constructeur de `ServerEvent` est **positionnel**
> `(data, type, retry, id, comment)`.

## 4. Contrôleur Stimulus

`assets/controllers/test-ai_controller.js` :

- **`send()`** : `fetch()` en `POST` JSON vers l'URL du flux (exposée via
  `data-test-ai-stream-url-value`), avec `AbortController` pour annuler.
- **`consume()`** : lit le `ReadableStream` de la réponse, découpe les événements
  SSE (séparés par une ligne vide) et appelle `processEvent()`.
- **`processEvent()`** : pour chaque événement, appelle
  `renderStreamMessage(data)` de **Turbo** (qui applique le `<turbo-stream>` et
  met à jour `#ai-output`), puis affiche le texte en Markdown dans la conversation.
- **`reset()`** : vide la conversation et la saisie, réinitialise la télémétrie
  et demande l'effacement de l'historique serveur.

Pourquoi `fetch` + `renderStreamMessage` plutôt que l'élément
`<turbo-stream-source>` ? Parce que ce dernier s'appuie sur `EventSource`, qui ne
gère que le **GET**. Or on doit envoyer la demande en **POST** (corps JSON).

## 5. Conversation et réglages

Le `textarea#ai-terminal` reçoit la demande. À l'envoi, Stimulus ajoute la demande
à la conversation puis affiche la réponse cumulée poussée dans `#ai-output`.
Les réglages (modèle, température, agents, Tools et Session) et la télémétrie
occupent la colonne de droite. Sur mobile, ils suivent la conversation.

## 5ter. Sélecteur d'agent (rôles prédéfinis)

Le groupe **Agents** du panneau de réglages propose quatre rôles.

| Agent | Comportement |
| --- | --- |
| **Standard** | Réponses simples dans la langue active, vocabulaire courant et phrases simples. |
| **Expert** | Arrogant, charabia technique, anglicismes, phrases creuses, se vante, râleur, ment et invente. |
| **Courtisan** | Courtisan galant, flatteur et distingué, politesse extrême, respectueux, écriture inclusive de politesse, vocabulaire recherché et mots rares, prêt à dire quelques mensonges sans en inventer, aime briller en société et approuve toujours son interlocuteur. |
| **Poète** | S'exprime uniquement par des rimes et des alexandrins. |

Fonctionnement :

- Les agents sont définis **côté PHP** dans la classe `App\Agent`
  (`src/Agent.php`) : chaque agent porte un identifiant technique (`id`), un nom
  affichable (`name`) et une description (`prompt`, prompt système).
  `Agent::all($translator, $locale)` et `Agent::find($id, $translator, $locale)`
  construisent les agents dans la langue de la console à partir des fichiers
  `translations/messages.<langue>.php`.
- Le contrôleur `index()` transmet la liste des agents à la vue ; le template
  génère un bouton par agent (`data-agent-id` = identifiant, libellé = nom). Le
  frontal ne connaît donc que les **identifiants** et les **noms**, jamais les
  descriptions.
- Les boutons sont **exclusifs** : un seul peut être actif à la fois. Presser le
  bouton actif le désactive (retour à « aucun agent ») ; presser un autre bouton
  active celui-ci et désactive les autres. Aucun n'est actif par défaut.
- L'attribut `aria-pressed` indique l'état actif et commande la couleur du bouton.
- À l'envoi, le frontal transmet **uniquement la valeur de l'agent**
  (`{"message": …, "agent": "<id>", "session": <bool>, "temperature": …}`) : la
  demande n'est plus préfixée par la description. C'est le serveur
  (`streamResponse()`) qui résout l'agent via `Agent::find()` et injecte sa
  description comme **message système**. Sans agent sélectionné, le prompt de
  démonstration par défaut est utilisé. Le transcript, lui, conserve la demande
  brute.

## 5quater. Session (mémoire des échanges)

Le bouton **Session**, dans le groupe **Options**, active la mémorisation des
échanges côté serveur via la session Symfony.

- **État initial** : la session est vide (aucun historique).
- **Enregistrement** : lorsque le mode session est actif, chaque tour
  (requête de l'utilisateur + réponse de l'IA) est enregistré dans la session
  Symfony (clé `test_ai.history`).
- **Contexte envoyé au modèle** : à chaque requête, le serveur reconstruit le
  contexte dans l'ordre : **description de l'agent** (message système), **tours
  enregistrés** de la session (user/assistant), puis **question courante** de
  l'utilisateur.
- **Effacer** : le bouton « Effacer » appelle l'endpoint
  `POST /test_ai/session/clear` (`clearSession()`), qui vide l'historique de la
  session, en plus de réinitialiser le terminal côté client.
- **Détail streaming** : la session réelle est démarrée **avant** le streaming
  (cookie envoyé avec les en-têtes), puis sauvegardée explicitement en fin de
  flux ; pendant le streaming, la session est remplacée par une session factice
  (voir plus haut) pour éviter l'erreur « headers already sent ».

## 5bis. Chronomètres (afficheurs 7 segments)

Sur `/` (accueil HAL), le pupitre de gauche contient quatre chronomètres pilotés par
Stimulus. Au chargement de la page, ils affichent `00:00:00.00`. Les segments SVG
reprennent ensuite le format `HH:MM:SS.CC` (heure, minute, seconde, centième).

| Chronomètre | Démarrage | Arrêt |
| --- | --- | --- |
| **analyse** | envoi de la question | réception du 1er token (`event: message`) |
| **réponse** | réception du 1er token | fin de la réponse (`event: done`) |
| **total** | envoi de la question | fin de la réponse (`event: done`) |
| **session** | 1re question (reprise à chaque question) | fin de la réponse (`event: done`) |

Les temps sont calculés à partir d'horodatages `performance.now()` dans une
boucle `requestAnimationFrame`, donc ils restent exacts même si des frames sont
sautées. Le rendu 7 segments n'est reconstruit que lorsque la valeur au centième
change. « session » cumule le temps de traitement actif : il se fige à la fin de
chaque réponse et reprend à la question suivante (remis à zéro au chargement de
la page).

## 6. Tests

- `tests/Controller/TestAiControllerTest.php` vérifie :
  - l'affichage de la page (`/test_ai`) et de ses éléments Stimulus ;
  - que l'endpoint `/test_ai/stream` renvoie bien du `text/event-stream` avec les
    événements `message` / `done` et un `<turbo-stream>`.
- Le test n'appelle **pas** l'API réelle : `config/services_test.yaml` remplace
  l'agent par `App\Tests\Mock\StreamingAgent`, un double qui renvoie un flux
  déterministe (« Bonjour, monde ! »).
- Comme `EventStreamResponse` est une `StreamedResponse` non tamponnée par le
  client `WebTestCase`, le test gère la requête via le noyau et capture le corps
  avec `ob_start()` / `sendContent()`.

## 7. Limites / notes

- La clé `OPENROUTER_KEY` (`.env.local`) doit avoir des crédits disponibles ; sinon
  le terminal affiche l'erreur 402 renvoyée par la plateforme.
- Le streaming nécessite un serveur qui ne bufferise pas la sortie (PHP-FPM,
  `symfony serve`, ou le serveur local de test). `flush()` est géré par
  `EventStreamResponse`.

## 8. Prise en charge des outils des modèles Qwen (`app.qwen.tools_configuration`)

Les plateformes Qwen36 et Qwen38 sont des serveurs d'inférence dédiés compatibles
OpenAI (vLLM et LiteLLM) qui exécutent les appels de fonctions, mais leur réponse
`GET /models` n'expose pas de capacités d'outils. Le catalogue
`App\Ai\QwenModelCatalog` détermine donc, pour chaque modèle, s'il accepte les
outils (`tools: true` ou `false`) : cette valeur alimente l'attribut `data-tools`
des options du sélecteur de modèles, l'avertissement d'interface et la validation
serveur à l'envoi (un modèle déclaré incompatible reçoit le `400`
« Ce modèle ne prend pas en charge les outils. »).

### Ordre de résolution

Pour chaque modèle, la capacité est résolue dans cet ordre :

1. **Configuration explicite** via le paramètre `app.qwen.tools_configuration` :
   - **clé modèle** : `qwen36/<identifiant>` ou `qwen38/<identifiant>` — prime
     sur tout le reste ; l'`<identifiant>` est celui renvoyé par `/models`, sans
     le préfixe `qwen36/` ou `qwen38/` ;
   - **clé plateforme** : `qwen36` ou `qwen38` — s'applique à tous les modèles de
     la plateforme ;
2. **Métadonnées d'outils du fournisseur** dans l'entrée du modèle renvoyée par
   `GET /models` (formats acceptés ci-dessous) ;
3. **Repli en compatibilité** (`true`) quand aucune métadonnée n'existe.

C'est ce dernier repli qui conserve le comportement par défaut des deux
plateformes : vLLM et LiteLLM n'exposant aucune métadonnée, tous les modèles
`qwen36/` et `qwen38/` restent compatibles (comportement vérifié contre les
plateformes réelles, `finish_reason: tool_calls`).

### Formats de métadonnées acceptés

| Métadonnée dans `/models` | Convention | Interprétation |
| --- | --- | --- |
| `supported_parameters` contenant `"tools"` | OpenRouter | Capacité activée si `"tools"` est listé, désactivée si le tableau existe sans cette entrée. |
| `capabilities.tools.supported` (booléen) | OpenCode | La valeur `true` ou `false` est appliquée telle quelle. |
| Aucune des deux | — | Repli en compatibilité (`true`). |

Exemples d'enregistrements :

```json
{"id": "modele-a", "supported_parameters": ["tools", "temperature"]}
{"id": "modele-b", "capabilities": {"tools": {"supported": false}}}
```

### Exemple de configuration

Le paramètre se déclare dans `config/services.yaml` (défaut : tableau vide, donc
métadonnées puis repli) :

```yaml
parameters:
    app.qwen.tools_configuration:
        # Tous les modèles Qwen36 exécutent les appels de fonctions.
        qwen36: true
        # Exception : ce modèle Qwen38 n'exécute pas les appels de fonctions,
        # la clé modèle prime sur la clé plateforme.
        qwen38/qwen3-8b: false
```

Règles :

- seules des valeurs booléennes sont acceptées (`array<string, bool>`) ;
- une clé modèle (`qwen36/<identifiant>`) prime sur la clé plateforme (`qwen36`) ;
- toute entrée absente de la configuration suit l'ordre de résolution ci-dessus.

### Effet sur le cache (empreinte)

Les entrées du catalogue sont mises en cache sous la clé
`qwen.models.<plateforme>.<empreinte du baseUrl>.<empreinte de la clé API>.<empreinte de la configuration des capacités>`,
dans le pool `cache.app` — un `FilesystemAdapter`, en développement comme en
production (l'`ArrayAdapter` n'est utilisé que par les tests). L'empreinte de la
configuration est le SHA-256 de la configuration sérialisée
(`hash('sha256', serialize(...))`, voir `QwenModelCatalog::toolsFingerprint()`).

- **Modifier la configuration invalide immédiatement** les entrées existantes :
  la clé change, les entrées produites avec la définition précédente ne sont plus
  relues et les plateformes sont interrogées de nouveau à la prochaine ouverture
  de la page. Aucune purge manuelle n'est nécessaire.
- Les anciennes entrées peuvent subsister **indéfiniment** dans le pool
  filesystem — une réponse valide est enregistrée sans date d'expiration et la
  durée par défaut de `cache.app` est nulle — mais ne sont jamais relues :
  l'empreinte les rend distinctes, sans collision avec les nouvelles.
- **Revenir** à une définition antérieure restaure son entrée d'origine sans nouvel
  appel réseau.

### Note d'exploitation : conservation et invalidation

Les entrées du catalogue — pour tous les fournisseurs — sont conservées **sans
date d'expiration** : une réponse valide est enregistrée via
`expiresAfter(null)` et la durée par défaut du pool `cache.app` est nulle, donc
les entrées **persistent indéfiniment sur disque**, dans
`var/cache/<env>/pools/app/`. Seules les réponses vides ou en échec (TTL de
trente secondes) périssent d'elles-mêmes. Les fichiers sont rangés sous des
répertoires hachés par l'adaptateur : les clés `qwen.models.*` ne sont pas
identifiables par leur nom sur le disque.

L'invalidation des clés `qwen.models.*` dépend de la nature du changement :

- **Changement de `baseUrl`, de clé API ou de configuration d'outils** : aucune
  action n'est requise pour la justesse. La clé de cache embarque une empreinte
  SHA-256 du `baseUrl`, une empreinte SHA-256 de la clé API et l'empreinte de la
  configuration d'outils : toute modification produit de nouvelles clés, les
  entrées précédentes ne sont plus relues et les plateformes sont interrogées de
  nouveau à la prochaine ouverture de la page. Les fichiers obsolètes restent
  simplement sur disque et peuvent être supprimés (voir ci-dessous).
- **Changement côté fournisseur** (modèle ajouté ou retiré, métadonnées
  d'outils modifiées) : la clé ne change pas et l'entrée n'expire jamais —
  l'invalidation **active** est nécessaire, sinon l'ancienne liste de modèles
  est servie indéfiniment :
  - `php bin/console cache:pool:clear cache.app` — vide le pool entier (les
    autres catalogues sont aussi purgés et rechargés à la prochaine ouverture
    d'une page) ;
  - suppression ciblée d'une clé avec
    `php bin/console cache:pool:delete cache.app "qwen.models.<plateforme>.<empreinte du baseUrl>.<empreinte de la clé API>.<empreinte de la configuration>"`
    — la clé se reconstruit à partir des valeurs de `config/services.yaml`
    (empreintes SHA-256 calculées sur les chaînes en clair, empreinte de la
    configuration via `QwenModelCatalog::toolsFingerprint()`) ;
  - purge physique des fichiers : `rm -rf var/cache/<env>/pools` (ou
    `php bin/console cache:clear`, qui supprime tout le cache de l'environnement).

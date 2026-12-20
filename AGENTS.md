# AGENTS.md — Symfony UX

## Avant de modifier le projet

- Réponds en français. Préserve les modifications déjà présentes et limite le diff à la demande.
- Lis les spécifications pertinentes dans [site.md](docs/specification/site.md), [style.md](docs/specification/style.md) et [reecriture.md](docs/specification/reecriture.md). Vérifie le comportement actuel dans le code, la configuration et les tests. Signale les écarts entre le comportement demandé et celui constaté.
- **Mets à jour [docs/specification/reecriture.md](docs/specification/reecriture.md) à chaque demande de modification**, dans le même diff. Consigne le comportement, les critères de recette ou les décisions concernés.
- Suis les conventions Symfony et PSR-12 et réutilise les composants et les recipes déjà en place. Pour le PHP, suis le style voisin (`strict_types`, attributs, classes `final` et signatures typées).

## Environnement obligatoire

Exécute toutes les commandes du projet dans **`php85`**, depuis `/var/www/symfony-ux` (montage du dépôt WSL `/home/user/www/symfony-ux`). Utilise PHP 8.5 et Composer dans ce conteneur. Pour le frontend, utilise exclusivement Yarn 1 avec Node.js 26.

```bash
docker exec php85 bash -c 'cd /var/www/symfony-ux && bin/verify'
```

Reprends cette forme pour les commandes ci-dessous. Installe les dépendances verrouillées avec `composer install` et `yarn install --frozen-lockfile`. Relance cette commande Yarn après un changement de `package.json` ou `yarn.lock`. Le navigateur Windows accède au site sur `http://localhost:1085/symfony-ux/public/`.

## Où intervenir

| Sujet | Fichiers de référence |
| --- | --- |
| Contrat commun | Site « symfony base », locale `fr_CH` et HTML `fr-CH`, favicon `public/favicon.png`, fond beige très clair, mise en page responsive et port 80 en déploiement. Voir `config/packages/translation.yaml`, `templates/base.html.twig` et les spécifications. |
| Pages publiques | `/` et `/test_ai`. Routes par attributs dans `src/Controller/`, vues dans `templates/`, tests fonctionnels dans `tests/Controller/`. Composer associe `App\` à `src/` et `App\Tests\` à `tests/`. |
| Frontend | Entrée `assets/app.js`, contrôleurs dans `assets/controllers/`, Turbo dans `assets/controllers.json`. Reprise et Tailwind passent par `vite.config.js`. Tailwind CSS v4 détecte les sources automatiquement. Configure DaisyUI v5 et le thème `atelier` dans `assets/styles/app.css` avec `@import` et `@plugin`. |
| Console IA | `src/Controller/TestAiController.php`, `src/Agent.php`, `templates/test_ai/`, `assets/controllers/test-ai_controller.js`, `assets/styles/test-ai.css`. Le flux SSE envoie le texte cumulé via Turbo, puis `usage` et `done`. La mémoire optionnelle utilise la session Symfony. En `test`, `config/services_test.yaml` injecte le double déterministe `tests/Mock/StreamingAgent.php`. En usage réel, Symfony lit `OPENROUTER_KEY`. |
| Configuration et données | `config/packages/` et `config/services*.yaml`. PostgreSQL via `DATABASE_URL`, base de test suffixée par `_test` et, le cas échéant, `TEST_TOKEN`. Entités dans `src/Entity/`, dépôts dans `src/Repository/`, migrations dans `migrations/`. |
| Versions et qualité | `composer.json` cible Symfony `8.1.*` et déclare PHP `>=8.4`. Le FrameworkBundle verrouillé exige PHP `>=8.4.1`. Consulte `composer.lock` et `yarn.lock` pour les versions exactes. Les règles sont dans `.php-cs-fixer.dist.php`, `phpstan.neon` (niveau max), `rector.php`, `biome.json` et `phpunit.dist.xml`. |

### Assets et cache

- Modifie les sources dans `assets/`. `public/build/`, `var/`, `vendor/` et `node_modules/` sont générés et ignorés par Git.
- Si `public/build/entrypoints.json` contient `isProd: false` et l’URL de Vite, lance `yarn dev` pour le HMR sur le port 5173 ou `yarn build` pour servir les assets compilés. En production, lance `php bin/console cache:clear --env=prod` après le build.
- Si PHPStan ne trouve pas le XML du conteneur Symfony, lance `php bin/console cache:clear --env=dev`.

## Tests et vérification

1. Ajoute un test pour chaque nouveau comportement ou correctif. Pour une route, un template ou un asset modifié, ajoute une couverture `WebTestCase` et vérifie la page concernée dans Playwright. Respecte le mode strict de Twig et les échecs sur avertissements, notices et dépréciations de PHPUnit.
2. Après une modification de code, lance `bin/verify --fast`. Il exécute les linters Symfony, Biome, PHP CS Fixer, PHPStan, Rector, PHPUnit et Behat. Les scénarios Behat de site lisent les assets compilés. Lance `yarn build` si le build manque ou pointe vers Vite en mode développement.
3. Avant de conclure, lance `bin/verify` sans option. Il ajoute les contrôles Composer et Yarn, les vérifications Git, la détection de PostgreSQL et le build. Si PostgreSQL est joignable, lance aussi `bin/verify --with-db` pour exiger la validation du schéma. Dans le script actuel, `--skip-db` annule le forçage et conserve la détection en mode complet.
4. Si une vérification est bloquée, indique la commande, la cause observée et ce qui a pu être vérifié.

| Besoin | Commande dans `php85` |
| --- | --- |
| Cibler PHPUnit | `php bin/phpunit --filter=NomDuTest` |
| Cibler Behat | `php vendor/bin/behat features/fichier.feature` ou `php vendor/bin/behat --suite=behat-variables` |
| Vérifier le style ou Rector | `bin/cs --check`, `bin/rector --check`, `yarn biome:check` |
| Vérifier dans Chromium | `bin/verify --with-browser` |
| Générer la couverture PHPUnit | `bin/verify --with-coverage` avec Xdebug. Rapport HTML dans `var/coverage/`. |

- **Behat 4** utilise `behat.php`, les attributs PHP et les scénarios en français de `features/`. Réutilise les contextes de `tests/Behat/`. La suite `behat-variables` couvre le port interne de `rdx/behat-variables` et la substitution `<<NOM>>`.


## Commandes utiles

```bash
# Cache
docker exec php85 bash -c "cd /var/www/symfony-ux && php bin/console cache:clear"

# Dépendances front-end (après modification de package.json / yarn.lock)
docker exec php85 bash -c "cd /var/www/symfony-ux && yarn install --frozen-lockfile"

# Vite (serveur de développement)
docker exec -it php85 bash -c "cd /var/www/symfony-ux && yarn dev --host 0.0.0.0"
# Le port 5173 du conteneur doit être accessible depuis l'hôte pour HMR (http://localhost:5173).

# Compiler les assets pour la production
docker exec php85 bash -c "cd /var/www/symfony-ux && yarn build"

# Vérifier le mode et les URLs actuellement rendus par Reprise
docker exec php85 bash -c "cd /var/www/symfony-ux && cat public/build/entrypoints.json"

# Migrations Doctrine
docker exec php85 bash -c "cd /var/www/symfony-ux && php bin/console doctrine:migrations:diff"
docker exec php85 bash -c "cd /var/www/symfony-ux && php bin/console doctrine:migrations:migrate"

# Tests (toute la suite, puis un filtre)
docker exec php85 bash -c "cd /var/www/symfony-ux && php bin/phpunit"
docker exec php85 bash -c "cd /var/www/symfony-ux && php bin/phpunit --filter=MaClasse"
```

## Structure

- `src/Controller/` — contrôleurs (dont `TestAiController`, qui sert l’accueil HAL sur `/`)
- `src/Entity/`, `src/Repository/` — Doctrine (actuellement vides)
- `src/Kernel.php`
- `templates/` — vues Twig (`base.html.twig`, `ai_hal/index.html.twig`)
- `assets/` — `app.js`, `controllers/`, `controllers.json`, `styles/app.css`
- `vite.config.js`, `package.json`, `yarn.lock` — configuration et dépendances front-end
- `public/build/` — sortie compilée Vite / Symfony Reprise (générée, non versionnée)
- `config/packages/` — configuration par bundle
- `migrations/` — migrations Doctrine (actuellement vide)
- `tests/` — PHPUnit (tests fonctionnels dans `tests/Controller/`) et Behat (contexte `tests/Behat/FeatureContext.php`)
- `features/` — scénarios Gherkin Behat (ex. `features/home.feature`)
- `translations/` — fichiers de traduction (actuellement vide)
- `public/` — racine web
- `bin/console`, `bin/phpunit`, `bin/verify`, `bin/cs`, `bin/rector`
- `behat.php` — configuration Behat 4 (profil `default`, suite `default`, contexte `App\Tests\Behat\FeatureContext`)

## Tests et qualité

- `phpunit.dist.xml` active `failOnDeprecation`, `failOnNotice`, `failOnWarning` :
  le code **et** les tests ne doivent produire **aucun** avertissement.
- En environnement de test : `twig.strict_variables: true` et suffixe de base `_test`
  (voir `when@test` dans `config/packages/`).
- **Behat** (`behat/behat` ^4.1, `behat/mink`, `behat/mink-browserkit-driver`, `require-dev`) fournit
  les tests BDD. Behat 4 utilise `behat.php` (config PHP, plus de YAML) et des attributs PHP
  (`#[Given]`, `#[When]`, `#[Then]`, `#[BeforeScenario]`). Le contexte `tests/Behat/FeatureContext.php`
  démarre le kernel Symfony en environnement `test` et pilote l'application via `KernelBrowser`
  (driver BrowserKit, sans serveur HTTP réel). Les scénarios Gherkin sont dans `features/`
  (langue `fr`). Lancer avec `composer behat` ou `php vendor/bin/behat`. `behat.php` charge les
  variables d'environnement via `Symfony\Component\Dotenv` (indispensable pour `DEFAULT_URI`, etc.).
  Behat est exécuté par `bin/verify` (étape `Behat`).
- **`rdx/behat-variables` n'est pas installable sous Behat 4** : la version publiée (1.2, 2017) exige
  `behat/behat: ^3.0` et son code repose sur `SnippetAcceptingContext` et les annotations `@AfterStep`
  / `@When`, supprimés en Behat 4 (aucun fork compatible n'existe). Le projet embarque donc un port
  interne équivalent dans `tests/Behat/BehatVariables/` :
  - `BehatVariablesExtension` (clé de config `behat_variables`) enregistre
    `BehatVariablesArgumentTransformer` via le tag `transformation.argument_transformer`
    (`TransformationExtension::ARGUMENT_TRANSFORMER_TAG`, priorité 100) ;
  - `BehatVariablesContext` fournit l'étape `I save it|that|those|them into "NOM1,NOM2"` et les hooks
    `#[AfterStep]` (capture de la valeur de retour) et `#[AfterFeature]` (vidage du stockage) ;
  - `BehatVariablesDatabase` est le stockage statique des variables scalaires ;
  - `BehatVariablesArgumentTransformer` remplace les jetons `<<NOM>>` dans les arguments scalaires,
    `PyStringNode` et `TableNode` ;
  - syntaxe identique à l'original : `Soit a value "42"` / `Et I save it into "UID"` /
    `Quand I go to "/users/<<UID>>"`. Les noms de variables doivent être alphanumériques
    (`[a-z]\w*`, insensible à la casse) et les valeurs scalaires.
  - Le port est couvert par la suite Behat `behat-variables`
    (`tests/Behat/BehatVariables/features/`, tag `@behat-variables`), distincte de la suite `default`.
- Le formatage PHP est vérifié/corrigé par **PHP CS Fixer** (`friendsofphp/php-cs-fixer`, `require-dev`),
  configuration `.php-cs-fixer.dist.php` (règles `@Symfony`, exclusions `var`, `config/bundles.php`,
  `config/reference.php`). Scripts Composer : `composer cs` (vérification `--diff`) et `composer cs:fix`
  (correction). Le cache `.php-cs-fixer.cache` et la surcharge locale `.php-cs-fixer.php` sont ignorés par Git.
- `bin/cs` formate le code PHP avec PHP CS Fixer (`bin/cs` pour corriger, `bin/cs --check` ou
  `bin/cs --dry-run` pour vérifier sans modifier) ; `composer cs` / `composer cs:fix` sont équivalents.
- **Rector** (`rector/rector`, `require-dev`) automatise les montées de version et refactorisations PHP.
  Config `rector.php` (chemins `src`, `tests`, `migrations` ; PHP 8.4 ; sets `codeQuality`,
  `typeDeclarations`, `symfonyCodeQuality` + `withComposerBased(symfony: true)` ; exclusions `var`,
  `vendor`, `config/bundles.php`, `config/reference.php`). Commandes : `bin/rector` (applique les
  modifications), `bin/rector --check` / `bin/rector --dry-run` (vérifie sans modifier),
  `composer rector:fix` (`rector process`, applique) et `composer rector` (`rector process --dry-run`).
  Le cache Rector est sous `/tmp` et la surcharge locale `.rector.php` est ignorée par Git.
- **PHPStan** (`phpstan/phpstan`, `require-dev`) analyse statiquement le code au **niveau max**.
  Extensions installées via `phpstan/extension-installer` : `phpstan/phpstan-symfony`
  (compréhension du conteneur Symfony) et `phpstan/phpstan-phpunit` (types PHPUnit).
  Config `phpstan.neon` : `level: max`, chemins `src` et `tests`, `containerXmlPath` pointant sur
  `var/cache/dev/App_KernelDevDebugContainer.xml`, `consoleApplicationLoader` sur
  `tests/console-application.php`, et `scanFiles` sur `ContainerConfigurator.php`. Le conteneur
  de dev doit être généré (`bin/console cache:clear` ou `cache:warmup`) avant l'analyse.
  Commande : `php vendor/bin/phpstan analyse --no-progress --memory-limit=1G`.
- Les sources front (JS, CSS, JSON) sont lintées et formatées par **Biome** (`@biomejs/biome`,
  config `biome.json`, scripts `lint`, `format`, `biome:check`, `biome:fix`).
- La génération des assets est vérifiée avec `yarn build` dans le conteneur.
- Si `public/build/entrypoints.json` contient `isProd: false` et une URL `localhost:5173`, Reprise sert
  le manifeste du serveur Vite de développement : lancer `yarn dev` dans le conteneur pour le HMR ou
  relancer `yarn build` pour revenir aux fichiers compilés. En production, vider le cache Symfony après
  le build (`php bin/console cache:clear`) car Reprise y met les entrypoints en cache.

## Harnais de vérification (obligatoire)

Le harnais est encapsulé dans le script exécutable `bin/verify` et doit être lancé dans le conteneur `php85` :

```bash
# Vérification rapide après une modification ciblée
docker exec php85 bash -c "cd /var/www/symfony-ux && bin/verify --fast"

# Smoke test navigateur Playwright (serveur PHP local démarré automatiquement)
docker exec php85 bash -c "cd /var/www/symfony-ux && bin/verify --with-browser"

# Vérification complète avant de conclure une tâche
docker exec php85 bash -c "cd /var/www/symfony-ux && bin/verify"

# Validation Doctrine forcée (échoue si PostgreSQL est injoignable)
docker exec php85 bash -c "cd /var/www/symfony-ux && bin/verify --with-db"

# Validation Doctrine ignorée explicitement
docker exec php85 bash -c "cd /var/www/symfony-ux && bin/verify --skip-db"

# Rapport de couverture de code (xdebug, écrit dans var/coverage/)
docker exec php85 bash -c "cd /var/www/symfony-ux && bin/verify --with-coverage"
```

Options disponibles : `--fast` (lint Symfony + PHPUnit, sans Composer, Git, Doctrine ni assets),
`--with-db` (valide le schéma Doctrine et échoue si PostgreSQL est injoignable), `--skip-db`
(ignore explicitement la validation Doctrine), `--with-browser` (smoke test Playwright ; le script
démarre son serveur PHP local, ou utilise l'URL définie par `SMOKE_BASE_URL`), `--with-coverage`
(exécute PHPUnit avec `XDEBUG_MODE=coverage`, génère un rapport texte et HTML dans `var/coverage/`),
`--help`.

Le harnais complet exécute `composer validate --strict --no-check-publish`, `composer audit --locked`
(advisories de sécurité sur `composer.lock`), `composer check-platform-reqs` (PHP + extensions),
`yarn audit` (vulnérabilités npm), `git diff --check` et `git diff --cached --check`,
`lint:container`, `lint:yaml config`, `lint:twig templates`, `lint:translations`, `lint:xliff`,
`yarn biome:check` (Biome), `php-cs-fixer check` (PHP CS Fixer), `phpstan analyse` (PHPStan niveau max),
`rector process --dry-run` (Rector), `yarn build`, puis `php bin/phpunit`.
Il tente `doctrine:schema:validate` lorsque PostgreSQL est joignable ; sinon il affiche un avertissement.
`composer outdated --direct` est exécuté en **avertissement non bloquant** (informations de mises à jour).
La commande Kilo `/verif` lance ce harnais et transmet les mêmes options (`--fast`, `--with-db`, `--skip-db`).

Règles :

- Après toute modification de code, lancer au minimum `bin/verify --fast`.
- Avant de conclure une tâche, lancer `bin/verify` sans option.
- Si la modification touche une route, un template ou un asset, ajouter un test fonctionnel
  `WebTestCase` et faire un smoke test Playwright sur la page concernée.
- Ajouter un test à chaque nouveau comportement ou correctif ; ne pas modifier un test sans raison.
- Si PostgreSQL est disponible, valider aussi le schéma Doctrine avec `--with-db`.


- **Playwright** utilise `tests/browser/smoke.js` et démarre Symfony en `test` via `tests/browser/router.php`. Définis `SMOKE_BASE_URL` si un serveur est déjà disponible. Le smoke test couvre l’accueil, Stimulus et Tailwind, avec axe sur l’accueil. Pour la console IA, vérifie le parcours dédié avec le double de test. Si Chromium ou ses bibliothèques manquent dans `php85`, utilise `yarn playwright install chromium` et, au besoin, `yarn playwright install-deps chromium`.

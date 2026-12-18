# Mode d'emploi — déploiement sur Render

Ce document décrit la procédure complète pour déployer le site sur
[Render](https://render.com/hosting/php) à partir d'une image Docker construite
par GitHub Actions.

## Vue d'ensemble

```
git push origin main
      │
      ▼
GitHub Actions (.github/workflows/deploy.yml)
      │  1. construit l'image Dockerfile (multi-étages)
      │  2. la pousse sur GHCR : ghcr.io/athos99/symfony-ux:latest (+ tag sha-)
      │  3. appelle le « deploy hook » Render (secret RENDER_DEPLOY_HOOK)
      ▼
Render (Web service « Existing Image »)
      │  tire l'image depuis GHCR et la démarre
      ▼
https://<service>.onrender.com
```

Principes :

- **Aucun secret dans Git ni dans l'image.** Le fichier `.env` n'est ni versionné
  (il est dans `.gitignore` et `.dockerignore`) ni copié dans l'image. En
  production, toutes les valeurs sensibles (`.env`) viennent des **variables
  d'environnement du service Render**, saisies une seule fois dans le tableau de
  bord et chiffrées par Render.
- L'image écoute sur `0.0.0.0`, sur le port indiqué par la variable
  `PORT` (Render fournit `PORT=10000` par défaut) — voir
  `docker/apache/entrypoint.sh`.
- Le cache de production est compilé au premier démarrage du conteneur, avec les
  variables d'environnement réelles.

## 1. Préparation côté GitHub

### 1.1 Secret du deploy hook

1. Récupérer l'URL du hook (étape 2.4 ci-dessous, elle ressemble à
   `https://api.render.com/deploy/srv-xxxxxxxx?key=xxxxxxxx`).
2. Dans le dépôt GitHub : **Settings → Secrets and variables → Actions →
   New repository secret**.
3. Nom : `RENDER_DEPLOY_HOOK`, valeur : l'URL complète du hook.

Le workflow utilise le `GITHUB_TOKEN` intégré pour publier sur GHCR : aucun
autre secret n'est nécessaire.

### 1.2 Visibilité du paquet GHCR

Au premier push, GitHub crée le paquet `ghcr.io/athos99/symfony-ux`, privé par
défaut. Deux options :

- **Option A (simple)** : le rendre public — dépôt **Packages → symfony-ux →
  Package settings → Change visibility → Public**. Render peut alors tirer
  l'image sans identifiants.
- **Option B (privé)** : garder le paquet privé et fournir à Render des
  identifiants GHCR (étape 2.3) : un *personal access token* classique avec le
  scope `read:packages` et votre nom d'utilisateur GitHub.

## 2. Préparation côté Render

### 2.1 Base de données PostgreSQL

1. **New → PostgreSQL**, choisir le plan (le plan gratuit convient pour
   démarrer), même zone que le futur service web.
2. Noter l'**Internal Database URL** (utilisée par les services Render) :
   c'est la valeur de `DATABASE_URL`.

### 2.2 Créer le service web à partir de l'image

1. **New → Web Service**.
2. Sous *Source Code*, choisir **Existing Image** et saisir :
   `ghcr.io/athos99/symfony-ux:latest`
3. Choisir le plan de calcul (le plan gratuit convient pour une démo).

### 2.3 Identifiants du registre (option B seulement)

Si le paquet GHCR reste privé : dans la configuration du service, ajouter les
identifiants du registre — *Registry*: `ghcr.io`, *Username*: votre identifiant
GitHub, *Password*: le token avec `read:packages`.

### 2.3 bis. Déclencher le premier déploiement

Le service doit au moins être déployé une fois pour exister. Si le paquet GHCR
contient déjà une image — c'est le cas depuis les premiers passages du workflow
— créer simplement le service avec `ghcr.io/athos99/symfony-ux:latest` : son
premier déploiement tire l'image réelle, aucun placeholder n'est nécessaire.

Si le paquet est au contraire vide (aucun workflow n'a encore tourné), deux
stratégies :

- pousser le code d'abord (le workflow construit puis appelle le hook, mais le
  hook n'existe qu'après la création du service — voir 2.4) ; ou
- créer le service avec une image publique quelconque (par exemple
  `docker.io/library/nginx:latest`), puis déployer à nouveau depuis le hook.

### 2.4 Deploy hook

1. Ouvrir le service → **Settings → Deploy Hook** (ou « Deploy Deploys »).
2. Copier l'URL du hook → c'est la valeur du secret GitHub `RENDER_DEPLOY_HOOK`.

> Un service « Existing Image » ne se redéploie **pas** automatiquement quand
> une nouvelle image est poussée sur le même tag : c'est le rôle du hook
> (alternative : l'API Render `POST /v1/services/{id}/deploys` avec une clé
> `RENDER_API_KEY`).

> Le workflow n'appelle le hook que depuis la branche par défaut (`main`),
> seule à publier le tag `latest` que le service télécharge. Un déclenchement
> manuel depuis une autre branche construit l'image (tag `sha-<commit>`) sans
> redéployer le service.

### 2.5 Variables d'environnement du service

Ouvrir l'onglet **Environment** du service et ajouter (bouton *Add variable*,
ou *Import from .env* pour un import groupé) :

| Clé | Valeur | Secrète ? |
| --- | --- | --- |
| `APP_ENV` | `prod` | non |
| `APP_DEBUG` | `0` | non |
| `APP_SECRET` | une valeur aléatoire : `php -r "echo bin2hex(random_bytes(16));"` | **oui** |
| `DEFAULT_URI` | l'URL publique du service, avec le schéma et le slash final : `https://<service>.onrender.com/` (requise par la configuration de routage pour générer des URL hors requête HTTP) | non |
| `DATABASE_URL` | l'**Internal Database URL** du PostgreSQL Render | **oui** (contient le mot de passe) |
| `OPENROUTER_KEY` | la clé OpenRouter (lue par `config/packages/ai.yaml` pour le flux réel de la console IA) | **oui** |
| `KILOCODE_KEY`, `OPENCODE_KEY`, `QWEN36_KEY`, `QWEN38_KEY` | facultatif : clés des autres fournisseurs de la console IA (n'importe quelle valeur si le serveur distant n'en exige pas) | non |
| `MAILER_DSN` | `null://null` (ou un DSN réel) | selon le DSN |
| `MESSENGER_TRANSPORT_DSN` | `doctrine://default?auto_setup=0` | non |

Choisir *Save and deploy* (ou *Save, rebuild, and deploy*).

> Décision : le paquet GHCR est **public** (option A du mode d'emploi) — Render
> tire l'image sans identifiants de registre. Le job `deploy` échoue tant que le
> secret `RENDER_DEPLOY_HOOK` n'est pas configuré (état constaté aux passages
> #1 et #2 : image publiée, hook non configuré).

> Render chiffre ces valeurs au repos ; elles ne sont jamais visibles dans le
> code, les logs de build ni Git. Seules les personnes ayant accès au compte
> Render peuvent les lire, et uniquement via le tableau de bord ou l'API.

### 2.6 Migrations (quand il y aura des entités)

Le dossier `migrations/` est actuellement vide. Le jour où des migrations
existent, ajouter au service un **pre-deploy command** (onglet *Environment* /
*Deploy*) :

```
php bin/console doctrine:migrations:migrate --no-interaction
```

Ainsi le schéma est à jour avant que la nouvelle version ne reçoive du trafic.

## 3. Routine : déployer une nouvelle version

1. Committer et pousser sur `main` :

   ```bash
   git push origin main
   ```

2. Suivre le workflow **Build and deploy** dans l'onglet *Actions* de GitHub
   (build de l'image, push GHCR, appel du hook).
3. Suivre le déploiement dans Render (onglet *Events* / *Deploys* du service).
4. Vérifier le site : `https://<service>.onrender.com/`.

> Une poussée qui ne modifie que la documentation (`docs/**` ou fichiers
> `.md`) ne déclenche ni build ni déploiement.

En cas d'échec : la version précédente continue de tourner (Render ne remplace
l'instance saine que si la nouvelle démarre et répond). Les logs du build sont
dans *Actions*, ceux du runtime dans l'onglet *Logs* de Render.

## 4. Tester l'image en local

```bash
docker build -t symfony-ux .
docker run --rm -p 8080:10000 \
  -e APP_ENV=prod -e APP_DEBUG=0 \
  -e APP_SECRET=test-local-secret \
  -e DEFAULT_URI="http://localhost:8080/" \
  -e DATABASE_URL="postgresql://app:change-me@host.docker.internal:5432/app?serverVersion=16&charset=utf8" \
  symfony-ux
```

Puis ouvrir <http://localhost:8080/>. Sans PostgreSQL joignable, le cache de
production compile quand même (Doctrine ne se connecte pas au démarrage) ; seules
les requêtes en base échoueront.

## 5. Rétrocession / rollback

Chaque build publie aussi un tag immuable `sha-<commit>`. Pour revenir à une
version antérieure : recréer le déploiement avec l'image
`ghcr.io/athos99/symfony-ux:sha-<commit>` (champ *Image URL* du service, ou
hook avec tag épinglé). Pour un rollback fiable, épingler le service sur un tag
plutôt que `latest`.

## 6. Où vivent les secrets — récapitulatif

| Secret | Où il vit | Jamais dans |
| --- | --- | --- |
| `APP_SECRET`, `DATABASE_URL`, `OPENROUTER_KEY` | variables d'environnement du service Render (chiffrées au repos) | Git, image Docker, logs |
| URL du deploy hook | secret GitHub `RENDER_DEPLOY_HOOK` | code, logs du workflow |
| Token GHCR (option privé) | identifiants de registre Render + scope `read:packages` | Git |
| Secrets de développement (`.env.local`) | poste de chaque développeur, hors Git | Git, image |

Symfony donne toujours la priorité aux **vraies variables d'environnement**
sur les fichiers `.env` : comme l'image ne contient aucun `.env` (seul le
gabarit non sensible `.env.dist`, requis par Dotenv, y figure), seule la
configuration Render s'applique en production.
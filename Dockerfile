# syntax=docker/dockerfile:1

###############################################################################
# Étape 1 — dépendances PHP (production, sans scripts ni paquets dev)
###############################################################################
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock symfony.lock ./

RUN composer install \
        --no-dev \
        --no-scripts \
        --no-progress \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader

###############################################################################
# Étape 2 — build front-end (Vite / Reprise / Tailwind CSS v4)
###############################################################################
FROM node:26-slim AS assets

WORKDIR /app

# Playwright ne sert qu'aux tests : on évite le téléchargement des navigateurs.
ENV PLAYWRIGHT_SKIP_BROWSER_DOWNLOAD=1

RUN npm install --global yarn@1.22.22

COPY package.json yarn.lock ./

# La dépendance @symfony/ux-turbo est déclarée en « file:vendor/symfony/ux-turbo/assets ».
COPY --from=vendor /app/vendor ./vendor

RUN yarn install --frozen-lockfile

# Tailwind CSS v4 détecte ses sources dans tout le projet (templates compris) :
# on copie le projet complet. .dockerignore exclut vendor/, node_modules/, .env, etc.
COPY . .
COPY --from=vendor /app/vendor ./vendor

RUN yarn build

###############################################################################
# Étape 3 — runtime de production (Apache + PHP-FPM non requis, Apache seul)
###############################################################################
FROM php:8.5-apache AS runtime

ENV APP_ENV=prod \
    APP_DEBUG=0

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libicu-dev \
        libpq-dev \
        libzip-dev \
    && docker-php-ext-install -j"$(nproc)" intl pdo_pgsql opcache zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite

WORKDIR /var/www/html

COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/apache/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# vendor/ et public/build/ sont exclus du contexte Docker par .dockerignore :
# on les récupère depuis les étapes de build.
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY . .

RUN mkdir -p var/cache var/log var/share \
    && chown -R www-data:www-data var

# Le port est réécrit au démarrage depuis la variable d'environnement PORT
# (Render fournit PORT=10000 par défaut).
EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
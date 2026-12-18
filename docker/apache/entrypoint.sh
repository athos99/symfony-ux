#!/bin/sh
set -e

# Render impose d'écouter sur 0.0.0.0, sur le port défini par PORT (10000 par défaut).
PORT="${PORT:-10000}"
sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost \*:${PORT}>/" /etc/apache2/sites-enabled/000-default.conf

# Le cache de production est compilé au premier démarrage, avec les variables
# d'environnement réelles du conteneur (DATABASE_URL, APP_SECRET, etc.),
# jamais avec des valeurs d'intégration.
if [ ! -d var/cache/prod ] || [ -z "$(ls -A var/cache/prod 2>/dev/null)" ]; then
    php bin/console cache:warmup --env=prod
fi

exec apache2-foreground
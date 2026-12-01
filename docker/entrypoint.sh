#!/bin/sh
# Prepares the application, then starts the web server (CMD of the Dockerfile).
set -e

cd /var/www/html

# No secret is stored in the repository or in the image: unless one is provided,
# a new one is generated at each start.
if [ -z "$APP_SECRET" ]; then
    APP_SECRET="$(php -r 'echo bin2hex(random_bytes(16));')"
    export APP_SECRET
fi

echo "[start] Applying database migrations..."
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

if [ "${LOAD_DEMO_DATA:-1}" = "1" ]; then
    # Loading demo data empties the tables first, so it is only done on an empty database.
    state="$(php bin/console app:database:state)"

    case "$state" in
        empty)
            echo "[start] Empty database: loading demo data..."
            # The fixtures bundle only exists in the dev and test environments.
            APP_ENV=dev php bin/console doctrine:fixtures:load --no-interaction
            ;;
        filled)
            echo "[start] The database already holds data: demo data not loaded."
            ;;
        *)
            echo "[start] Cannot tell whether the database is empty." >&2
            exit 1
            ;;
    esac
fi

# The commands above ran as root; the web server writes in var/ as www-data.
mkdir -p var/cache var/log var/share
chown -R www-data:www-data var

echo "[start] Ready."
exec "$@"

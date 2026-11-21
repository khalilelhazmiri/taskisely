#!/bin/sh
set -e

console() {
    su www-data -s /bin/sh -c "php bin/console $*"
}

# JWT key pair, generated once and kept in a volume
if [ ! -f config/jwt/private.pem ]; then
    mkdir -p config/jwt
    chown www-data:www-data config/jwt
    console lexik:jwt:generate-keypair --skip-if-exists
fi

echo "Waiting for the database..."
until console dbal:run-sql "'SELECT 1'" > /dev/null 2>&1; do
    sleep 2
done

console doctrine:migrations:migrate --no-interaction --allow-no-migration

if [ "${SEED_DEMO:-0}" = "1" ]; then
    console app:demo:seed
fi

exec docker-php-entrypoint "$@"

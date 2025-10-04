
#!/bin/bash
set -e

echo "🚀 Starting Taskisely Backend Setup..."

# Wait for database to be ready
echo "⏳ Waiting for database..."
until php bin/console doctrine:query:sql "SELECT 1" > /dev/null 2>&1; do
    echo "Database is unavailable - sleeping"
    sleep 2
done
echo "✅ Database is ready!"

# Install Composer dependencies if vendor directory doesn't exist
if [ ! -d "vendor" ]; then
    echo "📦 Installing Composer dependencies..."
    composer install --no-interaction --optimize-autoloader
fi

# Generate JWT keys if they don't exist
if [ ! -f "config/jwt/private.pem" ]; then
    echo "🔐 Generating JWT keys..."
    mkdir -p config/jwt

    JWT_PASSPHRASE=${JWT_PASSPHRASE:0e6bd26107a1cd2f4841ae621a3b98e84976f60c0878c8fe31b33bd43c3d1348}

    openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa \
        -pkeyopt rsa_keygen_bits:4096 -pass pass:$JWT_PASSPHRASE

    openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem \
        -pubout -passin pass:$JWT_PASSPHRASE

    chmod 644 config/jwt/private.pem config/jwt/public.pem
    chown www-data:www-data config/jwt/private.pem config/jwt/public.pem

    echo "✅ JWT keys generated successfully!"
fi

# Clear cache
echo "🧹 Clearing Symfony cache..."
php bin/console cache:clear --no-warmup
php bin/console cache:warmup

# Run database migrations
echo "🗄️  Running database migrations..."
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

echo "✅ Backend setup complete!"

# Execute the main command
exec "$@"

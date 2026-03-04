#!/bin/bash
set -e

echo "Starting VDI File Management (Local Development)..."

cd /var/www/html

# Install PHP dependencies first (required before any php artisan command)
if [ ! -f "vendor/autoload.php" ]; then
    echo "📦 Installing Composer dependencies..."
    composer install
fi

# Install Node dependencies if node_modules doesn't exist
if [ ! -d "node_modules" ]; then
    echo "📦 Installing NPM dependencies..."
    npm install
fi

# Wait for database to be ready
echo "⏳ Waiting for database connection..."
max_tries=30
counter=0
until php artisan db:monitor --databases=pgsql 2>/dev/null || [ $counter -eq $max_tries ]; do
    echo "Waiting for database... ($counter/$max_tries)"
    sleep 2
    counter=$((counter + 1))
done

if [ $counter -eq $max_tries ]; then
    echo "⚠️ Database connection timed out, proceeding anyway..."
fi

# Generate application key if not set
if ! grep -q "APP_KEY=base64:" .env 2>/dev/null; then
    echo "Generating application key..."
    php artisan key:generate
fi

# Run migrations and seed on first run
echo "📦 Running database migrations..."

# Check if this is a fresh database (no migrations table or empty)
NEEDS_SEED=false
if ! php artisan migrate:status 2>/dev/null | grep -q "Ran"; then
    NEEDS_SEED=true
fi

php artisan migrate --force

# Run seeder only on first run (fresh database)
if [ "$NEEDS_SEED" = true ]; then
    echo "🌱 Running database seeders (first time setup)..."
    php artisan db:seed --force
fi

# Create storage link
echo "🔗 Creating storage link..."
php artisan storage:link --force 2>/dev/null || true

# Fix permissions
echo "🔐 Setting permissions..."
chown -R www-data:www-data storage bootstrap/cache node_modules vendor 2>/dev/null || true
chmod -R 775 storage bootstrap/cache

echo "Application ready for development!"

# Execute the main command
exec "$@"


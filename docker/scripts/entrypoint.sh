#!/bin/bash
set -e

echo "Starting VDI File Management Application..."

# Sync public directory to shared volume for Nginx
# When app_public volume is mounted, it overrides the image's public directory
# So we need to copy the built assets from the image into the volume
if mountpoint -q /var/www/html/public 2>/dev/null; then
    echo "📦 Public directory is mounted as volume, syncing latest assets..."
    # Always sync from backup to ensure latest build assets
    if [ -d "/tmp/public-backup" ]; then
        echo "Copying latest build from backup..."
        rm -rf /var/www/html/public/*
        cp -r /tmp/public-backup/* /var/www/html/public/
    fi
    # Set correct permissions
    chown -R www-data:www-data /var/www/html/public 2>/dev/null || true
    chmod -R 755 /var/www/html/public 2>/dev/null || true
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
    echo " Database connection timed out, proceeding anyway..."
fi

# Generate application key if not set in environment or .env file
if [ -z "$APP_KEY" ] || [ "$APP_KEY" = "" ]; then
    # Check if .env file exists and has APP_KEY
    if [ -f .env ] && grep -q "APP_KEY=base64:" .env 2>/dev/null; then
        echo "✓ APP_KEY found in .env file"
    else
        echo "Generating application key..."
        php artisan key:generate --force
    fi
fi

# Run migrations and seed on first run
echo "📦 Running database migrations..."

# Check if this is a fresh database (no migrations table or empty)
NEEDS_SEED=false
if ! php artisan migrate:status 2>/dev/null | grep -q "Ran"; then
    NEEDS_SEED=true
fi

php artisan migrate --force

# Run seeder only on first deployment (fresh database)
if [ "$NEEDS_SEED" = true ]; then
    echo "🌱 Running database seeders (first time setup)..."
    php artisan db:seed --force
fi

# Clear and cache configuration for production
echo "🔧 Optimizing application..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Create storage link
echo "🔗 Creating storage link..."
php artisan storage:link --force 2>/dev/null || true

# Fix permissions
echo "🔐 Setting permissions..."
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

echo "Application ready!"

# Execute the main command
exec "$@"


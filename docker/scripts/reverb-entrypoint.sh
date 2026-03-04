#!/bin/bash
set -e

echo "Starting Laravel Reverb Server..."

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
    echo "⚠ Database connection timed out, proceeding anyway..."
fi

# Wait a bit for PHP container to be ready (for broadcasting auth)
echo "⏳ Waiting for PHP container to be ready..."
sleep 3

# Fix permissions
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

echo "✓ Reverb server ready!"

# Execute the main command (reverb:start)
exec "$@"


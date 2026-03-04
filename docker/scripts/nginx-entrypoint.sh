#!/bin/sh
set -e

echo "Setting up SSL certificates from Docker secrets..."

# Create SSL directory
mkdir -p /etc/nginx/ssl

# Copy secrets to SSL directory
if [ -f /run/secrets/ssl_certificate ]; then
    cp /run/secrets/ssl_certificate /etc/nginx/ssl/vdi-files.product.crt
    chmod 644 /etc/nginx/ssl/vdi-files.product.crt
    echo "✓ SSL certificate copied"
else
    echo "⚠ Warning: SSL certificate secret not found"
fi

if [ -f /run/secrets/ssl_certificate_key ]; then
    cp /run/secrets/ssl_certificate_key /etc/nginx/ssl/vdi-files.product.key
    chmod 600 /etc/nginx/ssl/vdi-files.product.key
    echo "✓ SSL certificate key copied"
else
    echo "⚠ Warning: SSL certificate key secret not found"
fi

# Execute the original nginx entrypoint (nginx:alpine uses /docker-entrypoint.sh)
if [ -f /docker-entrypoint.sh ]; then
    exec /docker-entrypoint.sh "$@"
else
    # Fallback: start nginx directly
    exec nginx "$@"
fi


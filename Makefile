# ========================================
# VDI File Management - Docker Commands
# ========================================
# Quick commands for local, staging, and production deployments

.PHONY: help local production stop logs clean

# Default target
help:
	@echo ""
	@echo "╔════════════════════════════════════════════════════════════════╗"
	@echo "║           VDI File Management - Deployment Commands            ║"
	@echo "╠════════════════════════════════════════════════════════════════╣"
	@echo "║                                                                ║"
	@echo "║  LOCAL DEVELOPMENT:                                            ║"
	@echo "║    make local           - Start local development environment  ║"
	@echo "║    make local-stop      - Stop local environment               ║"
	@echo "║    make local-logs      - View local logs                      ║"
	@echo "║    make local-logs-laravel - View Laravel logs                 ║"
	@echo "║    make local-shell     - Open shell in PHP container          ║"
	@echo "║                                                                ║"
	@echo "║  PRODUCTION:                                                   ║"
	@echo "║    make production         - Deploy to production              ║"
	@echo "║    make production-stop    - Stop production                   ║"
	@echo "║    make production-logs    - View production logs              ║"
	@echo "║    make production-logs-laravel - View Laravel logs            ║"
	@echo "║    make production-migrate - Run migrations                     ║"
	@echo "║    make production-seed    - Seed all data                     ║"
	@echo "║    make production-seed-user - Seed user (SuperAdmin)          ║"
	@echo "║    make production-seed-oauth2 - Seed OAuth2 config            ║"
	@echo "║                                                                ║"
	@echo "║  UTILITIES:                                                    ║"
	@echo "║    make clean           - Remove all containers & volumes      ║"
	@echo "║    make build           - Build production image               ║"
	@echo "║                                                                ║"
	@echo "╚════════════════════════════════════════════════════════════════╝"
	@echo ""

# ========================================
# LOCAL DEVELOPMENT
# ========================================
local: local-env-check
	@echo "Starting LOCAL development environment..."
	docker compose -f docker-compose.local.yml up -d --build
	@echo ""
	@echo "Local environment is starting!"
	@echo "   Application: http://localhost:8088"
	@echo "   Vite HMR:    http://localhost:5173"
	@echo "   WebSocket:   ws://localhost:8080"
	@echo "   Database:    localhost:5434"
	@echo ""
	@echo "📋 Run 'make local-logs' to view logs"

local-env-check:
	@if [ ! -f .env ]; then \
		echo "📝 Creating .env from local template..."; \
		cp docker/env/.env.local .env; \
		echo "Created .env file. Please review and update if needed."; \
	fi

local-stop:
	@echo "Stopping LOCAL environment..."
	docker compose -f docker-compose.local.yml down

local-logs:
	docker compose -f docker-compose.local.yml logs -f

local-logs-laravel:
	@echo "📋 Viewing Laravel logs (local)..."
	docker compose -f docker-compose.local.yml exec php tail -f storage/logs/laravel.log

local-shell:
	docker compose -f docker-compose.local.yml exec php bash

local-artisan:
	docker compose -f docker-compose.local.yml exec php php artisan $(cmd)

local-migrate:
	docker compose -f docker-compose.local.yml exec php php artisan migrate

local-seed:
	docker compose -f docker-compose.local.yml exec php php artisan db:seed

local-seed-oauth2:
	docker compose -f docker-compose.local.yml exec php php artisan db:seed --class=Oauth2Seeder

local-seed-api_client:
	docker compose -f docker-compose.local.yml exec php php artisan db:seed --class=ApiClientSeeder

local-fresh:
	docker compose -f docker-compose.local.yml exec php php artisan migrate:fresh --seed

# ========================================
# PRODUCTION
# ========================================
production: production-env-check
	@echo "Deploying to PRODUCTION..."
	docker compose -f docker-compose.production.yml up -d --build
	@echo ""
	@echo "Production deployment complete!"
	@echo "   Application: Check your APP_URL in .env"
	@echo ""

production-env-check:
	@if [ ! -f .env ]; then \
		echo "ERROR: .env file not found!"; \
		echo "   Please create .env from docker/env/.env.production"; \
		echo "   Run: cp docker/env/.env.production .env"; \
		exit 1; \
	fi
	@if grep -q "CHANGE_THIS\|GENERATE_\|your-domain\|your-" .env 2>/dev/null; then \
		echo " WARNING: .env contains placeholder values!"; \
		echo "   Please update all placeholder values before deploying."; \
	fi

production-stop:
	@echo "Stopping PRODUCTION..."
	docker compose -f docker-compose.production.yml down

production-logs:
	docker compose -f docker-compose.production.yml logs -f

production-logs-laravel:
	@echo "📋 Viewing Laravel logs (production)..."
	docker compose -f docker-compose.production.yml exec php tail -f storage/logs/laravel.log

production-shell:
	docker compose -f docker-compose.production.yml exec php bash

production-migrate:
	docker compose -f docker-compose.production.yml exec php php artisan migrate --force

production-seed:
	@echo "Seeding production database..."
	docker compose -f docker-compose.production.yml exec php php artisan db:seed --force
	@echo "Seeding complete!"

production-seed-user:
	@echo "Seeding user (SuperAdmin) in production..."
	docker compose -f docker-compose.production.yml exec php php artisan db:seed --class=SuperAdminSeeder --force
	@echo "User seeding complete!"

production-seed-oauth2:
	@echo "Seeding OAuth2 in production..."
	docker compose -f docker-compose.production.yml exec php php artisan db:seed --class=Oauth2Seeder --force
	@echo "OAuth2 seeding complete!"

production-seed-token_api:
	@echo "Seeding OAuth2 in production..."
	docker compose -f docker-compose.production.yml exec php php artisan db:seed --class=ApiClientSeeder --force
	@echo "Token_APi seeding complete!"

# ========================================
# BUILD & UTILITIES
# ========================================
build:
	@echo "Building production Docker image..."
	docker build -f docker/Dockerfile.production -t vdi-file-management:latest .
	@echo "Build complete!"

build-local:
	@echo "Building local Docker image..."
	docker build -f docker/Dockerfile.local -t vdi-file-management:local .
	@echo "Build complete!"

clean:
	@echo "🧹 Cleaning up all Docker resources..."
	docker compose -f docker-compose.local.yml down -v --remove-orphans 2>/dev/null || true
	docker compose -f docker-compose.production.yml down -v --remove-orphans 2>/dev/null || true
	docker system prune -f
	@echo "Cleanup complete!"

# Generate APP_KEY
generate-key:
	@echo "Generating new APP_KEY..."
	@docker run --rm -v $(PWD):/app -w /app php:8.3-cli php -r "echo 'base64:' . base64_encode(random_bytes(32)) . PHP_EOL;"

# Generate Reverb keys
generate-reverb-keys:
	@echo "Generating Reverb keys..."
	@echo "REVERB_APP_KEY=$$(openssl rand -hex 16)"
	@echo "REVERB_APP_SECRET=$$(openssl rand -hex 16)"


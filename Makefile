.PHONY: up down build restart logs shell mysql redis migrate seed fresh test queue

# ── Core commands ──────────────────────────────────────────────
up:
	docker compose up -d

down:
	docker compose down

build:
	docker compose build --no-cache

restart:
	docker compose down && docker compose up -d

logs:
	docker compose logs -f

# ── Application shortcuts ─────────────────────────────────────
shell:
	docker compose exec app bash

mysql:
	docker compose exec mysql mysql -u vault -psecret receipt_vault

redis:
	docker compose exec redis redis-cli

artisan:
	docker compose exec app php artisan $(CMD)

# ── Database ───────────────────────────────────────────────────
migrate:
	docker compose exec app php artisan migrate

seed:
	docker compose exec app php artisan db:seed

fresh:
	docker compose exec app php artisan migrate:fresh --seed

# ── Testing ────────────────────────────────────────────────────
test:
	docker compose exec app php artisan test

# ── Queue ──────────────────────────────────────────────────────
queue:
	docker compose exec app php artisan queue:work redis --queue=reminders,default --tries=3

# ── First-time setup ──────────────────────────────────────────
setup:
	cp -n .env.example .env || true
	docker compose build
	docker compose up -d
	docker compose exec app composer install
	docker compose exec app php artisan key:generate
	docker compose exec app php artisan migrate
	@echo ""
	@echo "✓ Receipt Vault is running at http://localhost:8080"

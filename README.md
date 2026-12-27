# Receipt Vault

A personal warranty and receipt tracker built with Laravel 13. Upload photos of purchase receipts, let AI extract the details, and get reminders before your warranties expire.

<!-- TODO: Add screenshot of dashboard here -->

## Features

- **AI receipt reading**: upload a photo or PDF. The AI lists every item with price, category and warranty, and marks what it is unsure about. You always confirm before anything is saved. Works without an AI key too: you fill in the form yourself.
- **Warranties per item**: expiry is calculated for each item, with one reminder at 30, 7 and 1 days, by email and in the app.
- **Warranty claims**: status, notes, repair history and documents for every claim.
- **Search and reports**: filter receipts, see spending by month, category and store, export CSV, or download a home inventory PDF for insurance.
- **REST API**: JSON:API with personal access tokens. See [API.md](API.md).
- **Secure accounts**: passkeys, email verification, private files, and per-user upload limits.

## Tech Stack

| Layer       | Technology                                        |
|-------------|---------------------------------------------------|
| Backend     | Laravel 13, PHP 8.4                               |
| Frontend    | Blade, Tailwind CSS v4, Alpine.js                 |
| Database    | MySQL 8                                           |
| Queue/Cache | Redis                                             |
| AI          | OpenAI or Google Gemini, with structured output   |
| Auth        | Fortify (passkeys, password), Sanctum (API tokens)|
| Quality     | PHPUnit, Larastan, Pint, GitHub Actions           |
| Container   | Docker and Docker Compose                         |

## Prerequisites

- Docker Engine ≥ 24.0
- Docker Compose ≥ 2.20
- GNU Make (optional, for shortcut commands)

## Local Setup

```bash
# 1. Clone the repository
git clone https://github.com/bipasha2003/warranty_receipt_vault.git
cd warranty_receipt_vault

# 2. Copy environment file
cp .env.example .env

# 3. Build and start all containers
docker compose up -d --build

# 4. Install PHP dependencies
docker compose exec app composer install

# 5. Generate application key
docker compose exec app php artisan key:generate

# 6. Run database migrations
docker compose exec app php artisan migrate

# 7. (Optional) Demo data: sign in with test@example.com / password
docker compose exec app php artisan db:seed
```

Or use the Makefile shortcut:

```bash
make setup
```

The application will be available at **http://localhost:8080**.

## Docker Services

| Service | Container Name         | Port (host) | Purpose                       |
|---------|------------------------|-------------|-------------------------------|
| app     | receipt_vault_app      | —           | PHP-FPM (Laravel)             |
| nginx   | receipt_vault_nginx    | 8080        | Reverse proxy                 |
| mysql   | receipt_vault_mysql    | 3307        | Database                      |
| redis   | receipt_vault_redis    | 6380        | Queue broker + cache + sessions |
| queue   | receipt_vault_queue    | —           | Queue worker (AI, reminders)  |
| scheduler | receipt_vault_scheduler | —         | Daily warranty check          |
| node    | receipt_vault_node     | 5173        | Vite dev server (HMR)         |

## Common Commands

```bash
# Start / stop
make up
make down

# Open a shell inside the app container
make shell

# Run migrations
make migrate

# Run tests
make test

# Code style and static analysis
docker compose exec app composer lint
docker compose exec app composer analyse

# View logs
make logs

# Fresh migration + seed
make fresh
```

## Configuration

| Variable | Purpose | Default |
|---|---|---|
| `AI_PROVIDER` | `openai` or `gemini` | `openai` |
| `AI_API_KEY` | Key for that provider. Empty turns AI reading off. | empty |
| `AI_OPENAI_MODEL` / `AI_GEMINI_MODEL` | Model name | `gpt-6-luna` / `gemini-3.5-flash-lite` |
| `AI_DAILY_UPLOAD_LIMIT` | Uploads per user per day | `100` |
| `APP_CURRENCY_SYMBOL` | Shown before prices | `$` |
| `FILESYSTEM_DISK` | `local`, or `s3` after installing `league/flysystem-aws-s3-v3` | `local` |

## Project Architecture

See [ARCHITECTURE.md](ARCHITECTURE.md) for a detailed explanation of the service-layer pattern, module structure, and request lifecycle.

## API Documentation

See [API.md](API.md) for endpoint specifications, request/response examples, and JSON:API formatting details.

## Development Log

See [DEVELOPMENT_LOG.md](DEVELOPMENT_LOG.md) for a session-by-session record of what was built, key decisions, and what was reviewed/changed.

## License

This project is for portfolio/demonstration purposes.

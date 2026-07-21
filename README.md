# Receipt Vault

A personal warranty and receipt tracker built with Laravel 13. Upload photos of purchase receipts, let AI extract the details, and get reminders before your warranties expire.

<!-- TODO: Add screenshot of dashboard here -->

## Features

- **Receipt Upload & AI Parsing** — Upload receipt photos; AI extracts store name, item, price, purchase date, and suggested warranty duration. Review and confirm before saving.
- **Warranty Tracking** — Automatic expiry calculation with tiered reminders (30 / 7 / 1 days before expiry).
- **Dashboard** — At-a-glance view of total items, total value under active warranty, and items expiring soon.
- **Secure Auth** — Passkey (WebAuthn) login with email/password fallback and email verification.
- **Notifications** — Email + in-app reminders for upcoming warranty expirations.

## Tech Stack

| Layer        | Technology                                |
|--------------|-------------------------------------------|
| Backend      | Laravel 13, PHP 8.3                       |
| Frontend     | Blade, Tailwind CSS v4, Alpine.js         |
| Database     | MySQL 8                                   |
| Queue/Cache  | Redis                                     |
| AI           | Laravel AI SDK (receipt parsing)          |
| Auth         | Passkey (WebAuthn) + email/password       |
| API Format   | JSON:API resource classes                 |
| Container    | Docker + Docker Compose                   |

## Prerequisites

- Docker Engine ≥ 24.0
- Docker Compose ≥ 2.20
- GNU Make (optional, for shortcut commands)

## Local Setup

```bash
# 1. Clone the repository
git clone https://github.com/your-username/receipt-vault.git
cd receipt-vault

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

# 7. (Optional) Seed sample data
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
| queue   | receipt_vault_queue    | —           | Queue worker (reminders)      |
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

# View logs
make logs

# Fresh migration + seed
make fresh
```

## Project Architecture

See [ARCHITECTURE.md](ARCHITECTURE.md) for a detailed explanation of the service-layer pattern, module structure, and request lifecycle.

## API Documentation

See [API.md](API.md) for endpoint specifications, request/response examples, and JSON:API formatting details.

## Development Log

See [DEVELOPMENT_LOG.md](DEVELOPMENT_LOG.md) for a session-by-session record of what was built, key decisions, and what was reviewed/changed.

## License

This project is for portfolio/demonstration purposes.

# Development Log

This log tracks the build process of Receipt Vault — what was built in each session, key decisions made, and what I reviewed or changed from the initial implementation.

---

## Session 1 — Project Scaffold & Docker Setup

**Date:** 2026-07-20

### What was built

- Initialized a Laravel 13 project with PHP 8.3 and Tailwind CSS v4.
- Created a complete Docker environment with six services:
  - `app` — PHP 8.3-FPM running Laravel
  - `nginx` — Reverse proxy serving the application on port 8080
  - `mysql` — MySQL 8.0 database with utf8mb4 defaults
  - `redis` — Used for queue, cache, and session storage
  - `queue` — Dedicated worker processing the `reminders` and `default` queues
  - `node` — Vite dev server for Tailwind CSS hot-reload during development
- Created both a production `Dockerfile` (multi-stage with asset building) and a `Dockerfile.dev` (simpler, mounts source via volume).
- Added a `Makefile` with common shortcuts (`make setup`, `make up`, `make shell`, etc.).
- Set up `.env.example` with Docker-appropriate defaults (service hostnames, Redis for queue/cache/sessions).
- Created all four documentation files: README, ARCHITECTURE, API, and this development log.

### Key decisions

1. **Separate Dockerfile for dev vs prod** — The production Dockerfile uses multi-stage builds to copy source and build assets inside the image. The dev Dockerfile is lightweight and relies on volume mounts so code changes reflect immediately without rebuilding.
2. **Redis for sessions, cache, AND queue** — Using Redis for all three keeps the stack simpler (one fewer dependency vs. using database for sessions). In production, these could be separate Redis instances.
3. **Dedicated `reminders` queue** — The queue worker processes `reminders,default` in that priority order. This means warranty reminders get their own logical queue that could later be scaled independently.
4. **Vite runs in its own container** — Rather than installing Node inside the PHP container, Vite runs in a separate `node:22` container. This keeps the PHP image lean and follows the single-responsibility principle for containers.
5. **MySQL port mapped to 3307** — Avoids conflicts with any local MySQL installation on the default 3306 port.

### What I reviewed / changed

- _To be updated after review._

---

## Session 2 — Bug fixes and professional upgrade

**Date:** 2026-12-27

### Fixed

- Receipt pages crashed, private images returned 403, and the upload form rendered outside the layout.
- Reminders were never scheduled, could arrive three at a time, and warranties ended a day early.
- Every active warranty counted as "expiring soon". Zero values were not saved. Late AI results overwrote confirmed data.
- Both default AI models were retired or about to be, so they were replaced.

### Added

- Several items per receipt, PDF receipts, AI confidence, claims, search, reports, notifications, settings, API.
- Test suite on SQLite and MySQL, Larastan, Pint and GitHub Actions.

### Key decisions

1. **Warranties belong to items, not receipts.** The migration converts existing receipts to one item each.
2. **Warranty state is calculated, not stored**, so it can't go stale.
3. **AI providers sit behind an interface** and must answer in a fixed JSON schema.

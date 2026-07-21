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

_Next session: Auth module (passkey + email/password fallback)_

# Shattered — Laravel port

A production Laravel 11 port of the Python SHATTERED platform. All 26 shards
are wired up with REST endpoints + Livewire UI on top of a shared Frame
core (database, vectors, embeddings, LLM, OCR, events, workers, storage).

## Quick start (Docker)

```bash
# 1. Build + boot the stack:
docker compose -f docker-compose.laravel.yml up -d --build

# 2. Migrate + install all enabled shards' migrations:
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force

# 3. Verify:
curl http://localhost:8100/api/health
curl http://localhost:8100/api/shards | jq
curl http://localhost:8100/healthz
docker compose exec app php artisan shard:list
docker compose exec app php artisan shard:smoke-test --base=http://web

# 4. Open the UI:
open http://localhost:8100/login
# Default seeded credentials (change in .env via SEED_ADMIN_EMAIL / SEED_ADMIN_PASSWORD):
#   admin@shattered.local / shattered-admin
```

For development with source mounted + Vite HMR:

```bash
docker compose \
  -f docker-compose.laravel.yml \
  -f docker-compose.laravel.override.yml \
  up
```

## Local (no Docker, tests only)

```bash
cd laravel
composer install
cp .env.example .env
php artisan key:generate
php artisan vendor:publish --tag=permission-migrations --no-interaction
php artisan vendor:publish --tag=activitylog-migrations --no-interaction
php artisan vendor:publish --tag=health-migrations --no-interaction
vendor/bin/pest               # 70 tests, 459 assertions
vendor/bin/phpstan analyse    # Larastan level 5
vendor/bin/pint --test
```

## Architecture

```
┌──────────────────────────────────┐
│   FrameServiceProvider           │   immutable core; binds singletons
│   (app/Frame/FrameServiceProvider│
│              .php)               │
└─────────────┬────────────────────┘
              │
              ▼  registers each shard's service provider
┌──────────────────────────────────┐
│   ShardManager                   │   reads config/shattered.php
│   (app/Frame/ShardManager.php)   │   ──► registers Module providers
└──────────────────────────────────┘
              │
              ▼  for each enabled shard
┌──────────────────────────────────┐
│  app/Modules/{Name}/             │   self-contained module
│   ├── {Name}ServiceProvider.php  │
│   ├── {Name}Shard.php            │
│   ├── manifest.yaml              │
│   ├── routes/api.php             │
│   ├── database/migrations/       │
│   ├── Models/, Services/,        │
│   │   Http/Controllers/, Livewire/
│   ├── resources/views/           │
│   └── Tests/{Unit,Feature}/      │
└──────────────────────────────────┘
```

## Frame core API

| Endpoint | Description |
|---|---|
| `GET  /api/health` | Frame liveness + version |
| `GET  /api/shards` | All loaded shard manifests (sorted) |
| `GET  /api/frame` | Frame state (version, shard names) |
| `GET  /api/events` | Recent EventBus history (?type=&source=&limit=) |
| `POST /api/auth/login` | Sanctum API token (throttle:login) |
| `POST /api/auth/logout` | Revoke current token (auth:sanctum) |
| `GET  /api/auth/me` | Current user (auth:sanctum) |
| `GET  /healthz` | Liveness probe (no deps) |
| `GET  /readyz` | Readiness probe (DB + Redis ping) |

Plus per-shard endpoints under `/api/{shard}/*` — `php artisan route:list`
shows the full inventory.

## Built-in artisan

```bash
php artisan shard:list              # registered shards by category
php artisan shard:install --all     # run every shard's migrations
php artisan shard:manifest [name]   # dump manifest as JSON
php artisan shard:smoke-test        # hit /api/{name}/health for every shard
php artisan vectors:reembed <coll>  # re-embed a vector collection
```

## Worker pools (queue containers)

The compose stack runs four queue worker containers, each consuming a
specific subset of pools:

- `queue-default` — `default`
- `queue-cpu` — `cpu-parse, cpu-embed, ingest`
- `queue-llm` — `llm, ocr`
- `queue-export` — `export`

Scale with `docker compose up --scale queue-cpu=4`.

## Tests

```bash
vendor/bin/pest                       # full Pest suite
vendor/bin/pest --filter Dashboard    # filter by name
vendor/bin/pest --testsuite=Modules   # only module tests
vendor/bin/phpstan analyse            # Larastan
vendor/bin/pint --test                # Pint --test
```

CI workflow (`.github/workflows/laravel-ci.yml`) runs all of the above plus
`composer audit`, `npm audit --omit=dev`, and Trivy CRITICAL/HIGH scans on
the built `app` and `web` images.

## Production hardening

- TLS via Traefik (`docker-compose.laravel.traefik.yml`).
- Rate limiters: `api` (120/min), `reads` (600/min), `login` (5/min/email),
  `llm` (30/min). Wired in `app/Providers/AppServiceProvider.php`.
- Security headers on every response: CSP, X-Frame-Options, HSTS in
  production-https, Referrer-Policy, Permissions-Policy.
- Audit log: `spatie/laravel-activitylog` on `User`; opt-in per other model.
- Health checks: `spatie/laravel-health` exposes 8 checks.
- Error tracking: Sentry reporter wired (env `SENTRY_LARAVEL_DSN`).
- Backups: `spatie/laravel-backup` runs daily DB + weekly full via the
  `scheduler` container.
- Horizon dashboard gated behind `admin` role; Pulse via `viewPulse` Gate.

See [../PORTING_RECIPE.md](../PORTING_RECIPE.md) for shard-by-shard status
and the recipe for extending coverage further.

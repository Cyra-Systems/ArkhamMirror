# Shattered — Laravel port

This is the Laravel 11 port of SHATTERED. It mirrors the architecture of the
original Python/FastAPI implementation:

```
┌──────────────────────────────────┐
│         FrameServiceProvider     │   immutable core; binds singletons
│   (app/Frame/FrameServiceProvider│
│                .php)             │
└─────────────┬────────────────────┘
              │
              ▼  registers each shard's service provider
┌──────────────────────────────────┐
│           ShardManager           │   reads config/shattered.php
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
│   └── Tests/Unit/, Tests/Feature/│
└──────────────────────────────────┘
```

## Quick start (Docker)

```bash
# Build images and bring up the full stack:
docker compose -f docker-compose.laravel.yml up -d --build

# Migrate + install all enabled shards:
docker compose exec app php artisan migrate --force
docker compose exec app php artisan shard:install --all

# Verify the API:
curl http://localhost:8100/api/health
curl http://localhost:8100/api/shards | jq

# Health/readiness probes:
curl http://localhost:8100/healthz
curl http://localhost:8100/readyz
```

For development with hot-reloading source mount:

```bash
docker compose \
  -f docker-compose.laravel.yml \
  -f docker-compose.laravel.override.yml \
  up
```

## Local (no Docker) — for tests only

```bash
cd laravel
composer install
cp .env.example .env
php artisan key:generate
# Tests use sqlite in-memory by default (phpunit.xml).
vendor/bin/pest
```

For real database-backed integration tests you need Postgres + pgvector.
The repo's CI workflow (`.github/workflows/laravel-ci.yml`) brings these up
via service containers.

## Configuration

- `config/shattered.php` — shard registry (mirrors `config/shattered.yaml`),
  embeddings/LLM/OCR provider config, worker pools, vector collections.
- `.env.example` — all environment variables documented.

## Frame core API

| Endpoint | Description |
|---|---|
| `GET /api/health` | Frame liveness + version |
| `GET /api/shards` | All loaded shard manifests |
| `GET /api/frame` | Frame state (version, shard names) |
| `GET /api/events` | Recent EventBus history |
| `GET /healthz` | Liveness probe (no dependencies) |
| `GET /readyz` | Readiness probe (DB + Redis) |

## Built-in artisan commands

```bash
php artisan shard:list                # List all loaded shards
php artisan shard:manifest [name]     # Dump a manifest as JSON
php artisan shard:install --all       # Run all per-shard migrations
php artisan vectors:reembed <coll>    # Re-embed a vector collection
```

## Tests

```bash
vendor/bin/pest                       # Run full Pest suite
vendor/bin/pest --filter Dashboard    # Filter by name
vendor/bin/phpstan analyse            # Static analysis
vendor/bin/pint --test                # Code style check
```

See [PORTING_RECIPE.md](../PORTING_RECIPE.md) for the recipe to continue
porting the remaining shards from their Python counterparts.

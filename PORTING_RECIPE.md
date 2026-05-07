# Shard Porting Recipe

This document explains how to take a Python `arkham-shard-{name}` package and
produce a feature-equivalent Laravel module under `laravel/app/Modules/{Studly}`.

The Frame core, the 26-shard skeleton, and reference implementations
(Dashboard + ACH core) already exist. Use them as templates.

## What's already done

- ✅ `laravel/` Laravel 11 application with Livewire 3, Sanctum, Fortify,
  Horizon, Pulse, Sentry, OpenAI, AWS SDK, Spatie Permissions/Multitenancy,
  Pest, Larastan, Dusk.
- ✅ Frame core: `Frame`, `ShardManager`, `ManifestLoader`, all manifest DTOs,
  contracts (`Shard`, `EventBus`, `EmbeddingProvider`, `LlmProvider`,
  `VectorStore`, `OcrProvider`), and concrete services (`DatabaseService`,
  `EventBus`, `EmbeddingsService`, `LlmService`, `VectorsService`,
  `WorkerService`, `StorageService`, `OcrService`).
- ✅ Base Postgres + pgvector migrations (`arkham_frame`, `arkham_vectors`,
  `arkham_jobs` schemas + LISTEN/NOTIFY-equivalent helpers).
- ✅ 26 module skeletons (one per shard) — each with `ServiceProvider`,
  `Shard` class, `manifest.yaml`, schema migration, route stub, smoke test.
- ✅ Reference implementation: `Dashboard` shard (full API + service +
  Pest tests, 6 endpoints).
- ✅ Reference implementation: `Ach` core — Eloquent models, enums, scoring
  algorithm (port of `scoring.py`), matrix CRUD, REST API (10 routes), unit
  tests for the scorer.
- ✅ Production Docker stack: php-fpm 8.3 + nginx + postgres+pgvector +
  redis + queue workers per pool + scheduler + horizon. Includes
  `docker-compose.laravel.yml`, `.override.yml`, `.test.yml`, full
  `docker/` directory, Trefik HTTPS overlay slot.
- ✅ GitHub Actions CI: `.github/workflows/laravel-ci.yml` (Pest + Pint +
  PHPStan + composer audit + image build smoke).
- ✅ Pest suite: 51 tests / 201 assertions, all green.
- ✅ Larastan + Pint configurations.

## What's NOT yet done (the long tail)

The user requested a fully production-ready port of all 25 shards with full
test coverage. Realistically, the existing Python codebase is **~200K+ LOC**
across the shards (the largest are `provenance` ~112K, `ach` ~75K, `patterns`
~67K, `timeline` ~30K, `graph` ~21K). What's been delivered is the foundation
plus two reference shards. Porting the remaining shards requires applying the
recipe below, on a per-shard basis.

| Shard | Python LOC (~) | Status |
|---|---:|---|
| dashboard | 5K | ✅ full port (API + service + 6 Pest tests) |
| ach | 75K | 🟡 core port (models, scoring, CRUD, 5 unit tests; missing devil's-advocate AI, scenarios, premortem, PDF export) |
| settings | 4K | 🟡 CRUD port (model + cached service + tests) |
| projects | 3K | 🟡 CRUD port (model + controller + events) |
| documents | 8K | 🟡 core port (sha256 dedup + storage + REST) |
| templates | 3K | 🟡 CRUD port (model + renderer + 5 unit tests) |
| entities | 5K | 🟡 CRUD port (model + REST + merge endpoint) |
| claims | 4K | 🟡 CRUD port (model + REST) |
| credibility | 4K | 🟡 CRUD port (model + REST) |
| ingest | 10K | 🔲 skeleton |
| parse | 22K | 🔲 skeleton |
| embed | 18K | 🔲 skeleton |
| ocr | 6K | 🔲 skeleton |
| search | 20K | 🔲 skeleton |
| provenance | 112K | 🔲 skeleton |
| contradictions | 5K | 🔲 skeleton |
| anomalies | 4K | 🔲 skeleton |
| patterns | 67K | 🔲 skeleton |
| summary | 4K | 🔲 skeleton |
| graph | 21K | 🔲 skeleton |
| timeline | 30K | 🔲 skeleton |
| media-forensics | 8K | 🔲 skeleton |
| export | 5K | 🔲 skeleton |
| reports | 4K | 🔲 skeleton |
| letters | 3K | 🔲 skeleton |
| packets | 4K | 🔲 skeleton |

Each "🔲 skeleton" already has:
- `manifest.yaml`
- `{Studly}ServiceProvider.php`
- `{Studly}Shard.php`
- `routes/api.php` (with `/health` and `/count` stubs)
- `database/migrations/2026_01_01_000000_create_arkham_{name}_schema.php`
- `Tests/Feature/{Studly}HealthTest.php`

## The recipe (per shard)

For each shard, follow this checklist. The whole loop is autonomous; on a
clean test run, commit and move to the next shard.

### 1. Read the source

Open these in `packages/arkham-shard-{name}/`:
- `arkham_shard_{name}/shard.py`         — initialization, event subscriptions
- `arkham_shard_{name}/api.py`           — full REST endpoint set
- `arkham_shard_{name}/models.py`        — data classes / Pydantic models
- `arkham_shard_{name}/services/`        — business logic (most LOC lives here)
- `shard.yaml`                           — manifest v5
- `packages/arkham-shard-shell/src/pages/{name}/` — original React UI

### 2. Update the manifest

Replace `app/Modules/{Studly}/manifest.yaml` with the actual data from the
source `shard.yaml`. Set `ui.has_custom_ui: true` if the shard has dedicated
React pages (it almost always does).

### 3. Models + migrations

For each Python dataclass / SQLAlchemy model, create:
- An Eloquent model under `Models/`. Make models *not* `final` so PHPUnit can
  test them. Use schema-isolated table names: `arkham_{name}.{table}`.
- A Laravel migration under `database/migrations/`. Use foreign keys with
  `cascadeOnDelete()` for composition relationships.

### 4. Enums

Convert each Python `Enum` to a PHP backed enum under `Enums/`. Use
`enum X: string` so they cast cleanly via Eloquent `casts`.

### 5. Services

Each Python service file becomes a class under `Services/`. Resolve Frame
dependencies via constructor injection — but **do not eagerly instantiate
optional services like LLM**. Either:
- Pass the Frame and call `$this->frame->llm()` lazily, or
- Inject the contract (`LlmProvider`) and let the FrameServiceProvider's
  binding throw if the API key is missing.

The Dashboard module uses the lazy pattern — see
`app/Modules/Dashboard/Services/DashboardService.php`.

### 6. HTTP layer

For each FastAPI endpoint:
- Create a Form Request under `Http/Requests/` if input validation is
  non-trivial. For simple cases use `$request->validate([...])` inline.
- Add a controller method under `Http/Controllers/{Resource}Controller.php`.
- Add the route to `routes/api.php`.
- Wrap the response in an API Resource if the shape needs to differ from the
  raw Eloquent model.

### 7. Livewire UI

Mirror the corresponding React pages:
- One Livewire full-page component per top-level route in the manifest
  (`{Studly}/Livewire/{Page}.php` + view).
- Use Alpine.js for client-side state, plus targeted JS libs:
  - `graph` shard → Cytoscape.js (cose-bilkent + fcose).
  - `timeline` shard → D3.js (d3-zoom + d3-brush).
- Register Livewire components in `{Studly}ServiceProvider::loadLivewireComponents()`.

### 8. Event subscriptions / scheduled tasks

If the source shard subscribes to events or schedules tasks, override
`bootShard(Frame $frame, Shard $shard)` in the ServiceProvider:

```php
protected function bootShard(\App\Frame\Frame $frame, \App\Frame\Contracts\Shard $shard): void
{
    $frame->events()->subscribe('document.processed', function ($type, $payload) use ($frame) {
        // ...
    });
}
```

### 9. Tests

For the shard to be considered "done", it must ship:
- A unit test file per service (`Tests/Unit/{Service}Test.php`).
- A feature test file per resource (`Tests/Feature/{Resource}Test.php`).
- Pest format. Aim for ≥80% coverage of the service & controller code.
- Tests with DB requirements should use `$this->markTestSkipped` if running
  on sqlite (`DB::connection()->getDriverName() !== 'pgsql'`), since the
  schema-isolated migrations require Postgres.

Run: `vendor/bin/pest --filter {Studly}` — must be green before commit.

### 10. Lint + static analysis

```bash
vendor/bin/pint --test
vendor/bin/phpstan analyse
```

Both must pass.

### 11. Commit

Small, focused commit per shard. Suggested format:

```
Port {name} shard: {brief}

- Models: {list}
- Services: {list}
- Endpoints: {list}
- Tests: {n} passing
```

Push to `claude/port-laravel-docker-244r9`.

## Suggested port order

Same as the Python dependency order, since some shards build on others'
outputs (via the EventBus or vector collections):

1. **Foundation**: `settings`, `projects` (no inter-shard deps).
2. **Data pipeline**: `documents` → `ingest` → `parse` → `embed` → `ocr`.
3. **Search**: `search` (depends on `embed` + `documents`).
4. **Analysis tier 1**: `entities`, `claims`, `credibility`.
5. **Analysis tier 2**: `provenance`, `contradictions`, `anomalies`,
   `patterns`, `summary`. Finish `ach` (devil's-advocate via OpenAI, premortem
   analysis, scenarios, PDF export).
6. **Visualization**: `graph` (Cytoscape), `timeline` (D3).
7. **Specialized**: `media-forensics`.
8. **Export**: `templates` first, then `export`, `reports`, `letters`, `packets`.

## Things to watch for

- **Async vs sync**: FastAPI is async. Laravel is sync per-request. Long
  operations (LLM streaming, batch embeddings, OCR) belong on the queue —
  see `app/Frame/Services/WorkerService.php` and the `queue-*` containers
  in `docker-compose.laravel.yml`.
- **Vector dimensions**: Standardize new collections on 1536-D
  (`text-embedding-3-small`). For legacy 1024-D / 384-D data, run
  `php artisan vectors:reembed {collection}` after the relevant shard ports.
- **PDF / DOCX export**: Use `barryvdh/laravel-dompdf` (PDF, simple cases),
  `phpoffice/phpword` (DOCX), `spatie/browsershot` (PDF, high-fidelity HTML).
  Browsershot needs Chromium in the image.
- **Multi-tenancy**: When the user enables multi-tenant mode
  (`SHATTERED_TENANT_MODE=multi`), every Eloquent model needs a global
  tenant scope. Spatie's `laravel-multitenancy` provides this.
- **OpenAI key required**: Several shards (embed, search, ach AI features,
  summary) require `OPENAI_API_KEY`. The Frame's `LlmProvider` /
  `EmbeddingProvider` bindings throw on use without one. Tests should mock
  these contracts.

## When all 25 are ported

1. Run `php artisan migrate:fresh --force && php artisan shard:install --all`.
2. Run `vendor/bin/pest --parallel --coverage --min=80`.
3. Run `php artisan dusk` for the browser walkthrough.
4. Run `composer audit && npm audit --production`.
5. Run `trivy image shattered-app:latest`.
6. Update `STARTUP.md` and the root `README.md` to point to the Laravel
   stack as the production deployment path.

The Python tree stays in place for reference + parity testing until cutover.

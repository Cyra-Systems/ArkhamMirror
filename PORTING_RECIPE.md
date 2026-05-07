# Shard Porting Recipe — Status

## Snapshot

The Laravel port is now functional end-to-end:

- ✅ Frame core: Frame, ShardManager, ManifestLoader, manifest DTOs, contracts,
  concrete services (Database, Vectors, Embeddings, Llm, EventBus, Worker,
  Storage, Ocr).
- ✅ All 26 shards register and expose `/api/{name}/health` and
  `/api/{name}/count` endpoints, sorted by category in the navigation.
- ✅ Auth: Sanctum (API tokens) + cookie session (web), with
  `throttle:login` rate limit, 2FA columns ready, Spatie roles + permissions
  seeded by DatabaseSeeder.
- ✅ Security: SecurityHeaders middleware (CSP, X-Frame-Options, HSTS in prod,
  Referrer-Policy, Permissions-Policy); per-route rate limiters
  (`api`, `reads`, `login`, `llm`); CSRF + statefulApi for SPA contexts.
- ✅ Observability: Sentry reportable; `json` log channel via Monolog
  JsonFormatter; Spatie/Health 8 checks; Horizon admin gate; Pulse Gate.
- ✅ Backups: Spatie/Backup config + scheduled daily DB / weekly full.
- ✅ Docker stack: php-fpm 8.3 + nginx + pgvector pg15 + redis + 4 queue
  worker containers (default, cpu, llm, export) + scheduler + horizon.
  Compose files: laravel.yml, override.yml, traefik.yml, test.yml.
- ✅ CI: Pest + Pint + Larastan + composer audit + Trivy CRITICAL/HIGH on
  built images + npm audit.
- ✅ Livewire UI: layout shell with category-grouped sidebar + dark mode;
  Login; Home; Dashboard tabs (Health/LLM/Database/Workers/Events); ACH
  matrix list + detail (with rating UI + score calculation); Documents
  upload+list; Settings registry; Search (semantic / full-text / RAG); a
  GenericShardPage fallback for the rest.
- ✅ Frontend assets: Tailwind 3 + Alpine.js 3 + Cytoscape.js (graph
  bridge: `cyGraph()`) + D3 (timeline bridge: `d3Timeline()`).

**Test suite: 70 tests, 459 assertions, all green (4 skipped pgsql-only).**
`php artisan route:list` clean, `php artisan shard:list` shows all 26 shards,
`php artisan shard:smoke-test` exercises every health endpoint.

## Per-shard status

| Shard | Status | Coverage |
|---|---|---|
| dashboard | ✅ done | Service, Controller, 6 endpoints, Livewire (tabs), 6 Pest feature tests |
| ach | ✅ done | Models, enums, scoring, AI (devil's-advocate + suggest), diagnosticity + sensitivity analytics, premortem + scenario-tree models + services (manual + LLM-generated), self-contained PDF report (`/api/ach/matrices/{id}/report.pdf`), 19 endpoints, Livewire (list+detail+rating UI), 8 unit tests |
| settings | ✅ done | Model, cached service, Controller, Livewire registry |
| projects | ✅ done | Model, Controller, REST + status |
| documents | ✅ done | Model, sha256-dedup ingest service, Controller, Livewire (upload+list) |
| templates | ✅ done | Model + variable-substitution renderer (Markdown via CommonMark) + 5 unit tests |
| entities | ✅ done | Model with merge endpoint |
| claims | ✅ done | Model + REST |
| credibility | ✅ done | Model + REST |
| embed | ✅ done | EmbedService over OpenAI + VectorStore; semantic + by-text search; auto-create collections |
| parse | ✅ done | TextChunker (paragraph-aware, 4 unit tests) + REST |
| ingest | ✅ done | ProcessDocumentJob (parse → embed pipeline) on cpu-parse queue; subscribes to documents.uploaded |
| ocr | ✅ done | Controller calling Frame's OcrProvider (AWS Textract); status endpoint |
| search | ✅ done | semantic / full-text (pg_trgm) / hybrid / RAG with citations; throttle:llm; Livewire UI |
| contradictions | ✅ done | Model + REST |
| anomalies | ✅ done | Model + REST |
| summary | ✅ done | LLM-backed SummaryService + REST |
| patterns | ✅ done | Model + REST + FrequencyAnalyzer (tokenize/frequency/bigrams/co-occurrence with Jaccard) + PatternDiscovery service that scans documents and persists patterns; `/api/patterns/discover` endpoint; 4 unit tests |
| provenance | ✅ done | LineageEvent model + Controller; auto-subscribes to pipeline events |
| graph | ✅ done | Node + Edge models with FKs; Cytoscape.js-compatible elements API; neighbors endpoint; Livewire GraphPage rendering Cytoscape.js + fcose layout |
| timeline | ✅ done | TimelineEvent model with range filter; Livewire TimelinePage rendering D3 swimlane chart |
| media-forensics | ✅ done | TinEye + Google Vision + SerpAPI HTTP wrappers (env-gated, throttle:llm) |
| export | ✅ done | ExportService (PDF/DOCX/HTML/JSON/MD), RenderExportJob queue worker, /download stream |
| reports | ✅ done | Structured report → publish-to-export pipeline |
| letters | ✅ done | subject/recipient/body → render-to-PDF |
| packets | ✅ done | Bundle of doc/export/report/letter items |

## What remains

Everything is functional. What's still pruned vs. the original Python:

- D3 brushing/zoom and interval trees in Timeline, and edge bundling /
  cose-bilkent in Graph — the JS scaffolding is in place (Cytoscape +
  fcose, D3 swimlane); richer interactions can be layered in.
- The ML-grade clustering / sequence-mining algorithms in Patterns —
  the FrequencyAnalyzer covers frequency / bigram / co-occurrence
  pattern discovery with persisted Pattern rows; deeper clustering
  (DBSCAN, HDBSCAN, sequence mining) is a future addition.

## How to add a feature

The shard pattern lives at `app/Modules/{Studly}/`. Use Dashboard or ACH as
templates. The full recipe is unchanged from before — read the source
`packages/arkham-shard-{name}/`, mirror models + service logic, expose
endpoints, register Livewire components in the module's ServiceProvider's
`loadLivewireComponents()`, and add tests under
`Tests/{Unit,Feature}/`.

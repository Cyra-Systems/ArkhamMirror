-- Shattered initial Postgres setup. Runs once on first container start.

CREATE EXTENSION IF NOT EXISTS vector;
CREATE EXTENSION IF NOT EXISTS pg_trgm;

-- Schemas are created by Laravel migrations; we just enable the extensions
-- and let the application bring up the rest via `php artisan migrate`.

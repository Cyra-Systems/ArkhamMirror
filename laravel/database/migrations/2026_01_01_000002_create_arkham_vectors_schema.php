<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS arkham_vectors');

        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS arkham_vectors.collections (
                name VARCHAR(100) PRIMARY KEY,
                vector_size INTEGER NOT NULL,
                distance_metric VARCHAR(20) NOT NULL DEFAULT 'cosine',
                index_type VARCHAR(20) NOT NULL DEFAULT 'ivfflat',
                lists INTEGER NOT NULL DEFAULT 100,
                probes INTEGER NOT NULL DEFAULT 10,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                last_reindex TIMESTAMP,
                vector_count INTEGER DEFAULT 0,
                CONSTRAINT valid_metric CHECK (distance_metric IN ('cosine', 'euclidean', 'dot')),
                CONSTRAINT valid_index CHECK (index_type IN ('ivfflat', 'hnsw', 'none'))
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS arkham_vectors.embeddings (
                id VARCHAR(36) PRIMARY KEY,
                collection VARCHAR(100) NOT NULL,
                embedding vector,
                payload JSONB DEFAULT '{}',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        SQL);

        DB::statement('CREATE INDEX IF NOT EXISTS idx_embeddings_collection ON arkham_vectors.embeddings(collection)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_embeddings_payload ON arkham_vectors.embeddings USING gin (payload jsonb_path_ops)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_embeddings_created ON arkham_vectors.embeddings(collection, created_at)');

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION arkham_vectors.update_timestamp() RETURNS TRIGGER AS $$
            BEGIN
                NEW.updated_at = CURRENT_TIMESTAMP;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql
        SQL);

        DB::statement('DROP TRIGGER IF EXISTS trg_embeddings_updated ON arkham_vectors.embeddings');
        DB::statement(<<<'SQL'
            CREATE TRIGGER trg_embeddings_updated
                BEFORE UPDATE ON arkham_vectors.embeddings
                FOR EACH ROW EXECUTE FUNCTION arkham_vectors.update_timestamp()
        SQL);

        // Seed default collections from config
        foreach ((array) config('shattered.vectors.collections', []) as $name => $cfg) {
            DB::table('arkham_vectors.collections')->updateOrInsert(
                ['name' => $name],
                [
                    'vector_size' => (int) ($cfg['dimensions'] ?? 1536),
                    'distance_metric' => (string) ($cfg['metric'] ?? 'cosine'),
                    'index_type' => 'ivfflat',
                    'lists' => (int) ($cfg['lists'] ?? 100),
                    'probes' => (int) ($cfg['probes'] ?? 10),
                ],
            );
        }
    }

    public function down(): void
    {
        DB::statement('DROP SCHEMA IF EXISTS arkham_vectors CASCADE');
    }
};

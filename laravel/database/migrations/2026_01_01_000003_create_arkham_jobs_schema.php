<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS arkham_jobs');

        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS arkham_jobs.jobs (
                id VARCHAR(36) PRIMARY KEY DEFAULT gen_random_uuid()::text,
                pool VARCHAR(50) NOT NULL,
                job_type VARCHAR(100) NOT NULL DEFAULT 'default',
                payload JSONB NOT NULL DEFAULT '{}',
                priority INTEGER NOT NULL DEFAULT 5,
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                scheduled_at TIMESTAMP,
                started_at TIMESTAMP,
                completed_at TIMESTAMP,
                worker_id VARCHAR(100),
                retry_count INTEGER DEFAULT 0,
                max_retries INTEGER DEFAULT 3,
                last_error TEXT,
                result JSONB,
                CONSTRAINT valid_status CHECK (status IN ('pending', 'scheduled', 'processing', 'completed', 'failed', 'dead')),
                CONSTRAINT valid_priority CHECK (priority BETWEEN 1 AND 10)
            )
        SQL);

        DB::statement("CREATE INDEX IF NOT EXISTS idx_jobs_pending ON arkham_jobs.jobs (pool, priority, created_at) WHERE status = 'pending'");
        DB::statement("CREATE INDEX IF NOT EXISTS idx_jobs_scheduled ON arkham_jobs.jobs (scheduled_at) WHERE status = 'scheduled'");
        DB::statement("CREATE INDEX IF NOT EXISTS idx_jobs_processing ON arkham_jobs.jobs (worker_id, started_at) WHERE status = 'processing'");
        DB::statement("CREATE INDEX IF NOT EXISTS idx_jobs_cleanup ON arkham_jobs.jobs (completed_at) WHERE status IN ('completed', 'failed', 'dead')");

        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS arkham_jobs.workers (
                id VARCHAR(100) PRIMARY KEY,
                pool VARCHAR(50) NOT NULL,
                name VARCHAR(100) NOT NULL,
                hostname VARCHAR(100),
                pid INTEGER,
                state VARCHAR(20) NOT NULL DEFAULT 'starting',
                jobs_completed INTEGER DEFAULT 0,
                jobs_failed INTEGER DEFAULT 0,
                current_job VARCHAR(36),
                started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                last_heartbeat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT valid_state CHECK (state IN ('starting', 'idle', 'processing', 'stopping', 'stopped', 'error'))
            )
        SQL);

        DB::statement('CREATE INDEX IF NOT EXISTS idx_workers_pool ON arkham_jobs.workers (pool, state)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_workers_heartbeat ON arkham_jobs.workers (last_heartbeat)');

        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS arkham_jobs.dead_letters (
                id SERIAL PRIMARY KEY,
                job_id VARCHAR(36) NOT NULL,
                pool VARCHAR(50) NOT NULL,
                job_type VARCHAR(100),
                payload JSONB NOT NULL,
                error TEXT,
                retry_count INTEGER,
                original_created_at TIMESTAMP,
                failed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                reprocessed_at TIMESTAMP,
                reprocessed_job_id VARCHAR(36)
            )
        SQL);

        DB::statement('CREATE INDEX IF NOT EXISTS idx_dlq_pool ON arkham_jobs.dead_letters (pool, failed_at)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_dlq_pending ON arkham_jobs.dead_letters (pool) WHERE reprocessed_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP SCHEMA IF EXISTS arkham_jobs CASCADE');
    }
};

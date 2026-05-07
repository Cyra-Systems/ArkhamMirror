<?php

declare(strict_types=1);

namespace App\Frame\Services;

use Illuminate\Support\Facades\DB;

/**
 * Schema-isolated database access. Mirrors the Python DatabaseService at
 * packages/arkham-frame/arkham_frame/services/database.py.
 *
 * Each shard owns a Postgres schema named arkham_{shard}; this service
 * exposes helpers to create/inspect/maintain those schemas.
 */
final class DatabaseService
{
    public function createSchema(string $name): void
    {
        $name = $this->safeIdentifier($name);
        DB::statement("CREATE SCHEMA IF NOT EXISTS {$name}");
    }

    public function dropSchema(string $name): void
    {
        $name = $this->safeIdentifier($name);
        DB::statement("DROP SCHEMA IF EXISTS {$name} CASCADE");
    }

    /**
     * Per-schema row-count + size statistics.
     *
     * @return array<string, array{tables:int, rows:int, size_bytes:int}>
     */
    public function getStats(): array
    {
        $rows = DB::select(<<<'SQL'
            SELECT n.nspname AS schema,
                   COUNT(c.oid) FILTER (WHERE c.relkind = 'r') AS tables,
                   COALESCE(SUM(c.reltuples)::bigint, 0) AS rows,
                   COALESCE(SUM(pg_total_relation_size(c.oid)), 0)::bigint AS size_bytes
            FROM pg_namespace n
            LEFT JOIN pg_class c ON c.relnamespace = n.oid
            WHERE n.nspname LIKE 'arkham_%'
            GROUP BY n.nspname
            ORDER BY n.nspname
        SQL);

        $out = [];
        foreach ($rows as $r) {
            $out[(string) $r->schema] = [
                'tables' => (int) $r->tables,
                'rows' => (int) $r->rows,
                'size_bytes' => (int) $r->size_bytes,
            ];
        }

        return $out;
    }

    /**
     * @return list<array{name:string, rows:int, size_bytes:int}>
     */
    public function getTableInfo(string $schema): array
    {
        $schema = $this->safeIdentifier($schema);
        $rows = DB::select(<<<SQL
            SELECT c.relname AS name,
                   c.reltuples::bigint AS rows,
                   pg_total_relation_size(c.oid)::bigint AS size_bytes
            FROM pg_class c
            JOIN pg_namespace n ON n.oid = c.relnamespace
            WHERE n.nspname = ? AND c.relkind = 'r'
            ORDER BY c.relname
        SQL, [$schema]);

        return array_map(static fn ($r) => [
            'name' => (string) $r->name,
            'rows' => (int) $r->rows,
            'size_bytes' => (int) $r->size_bytes,
        ], $rows);
    }

    public function vacuumAnalyze(?string $schema = null): void
    {
        if ($schema !== null) {
            $schema = $this->safeIdentifier($schema);
            $tables = DB::select('SELECT relname FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname=? AND c.relkind=\'r\'', [$schema]);
            foreach ($tables as $t) {
                $tbl = $this->safeIdentifier((string) $t->relname);
                DB::statement("VACUUM ANALYZE {$schema}.{$tbl}");
            }

            return;
        }
        DB::statement('VACUUM ANALYZE');
    }

    private function safeIdentifier(string $identifier): string
    {
        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier)) {
            throw new \InvalidArgumentException("Unsafe SQL identifier: {$identifier}");
        }

        return $identifier;
    }
}

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS arkham_frame');

        Schema::create('arkham_frame.events', function ($t) {
            $t->bigIncrements('id');
            $t->string('event_type', 200)->index();
            $t->string('source', 200)->nullable()->index();
            $t->jsonb('payload')->default(DB::raw("'{}'::jsonb"));
            $t->bigInteger('sequence');
            $t->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('arkham_frame.rate_limits', function ($t) {
            $t->bigIncrements('id');
            $t->string('key', 200);
            $t->timestamp('window_start');
            $t->integer('request_count')->default(1);
            $t->unique(['key', 'window_start']);
            $t->index(['key', 'window_start']);
        });

        Schema::create('arkham_frame.maintenance_settings', function ($t) {
            $t->string('key', 100)->primary();
            $t->jsonb('value');
            $t->timestamp('updated_at')->useCurrent();
        });

        DB::table('arkham_frame.maintenance_settings')->insert([
            ['key' => 'vector_reindex',  'value' => json_encode(['schedule' => 'weekly', 'day_of_week' => 0, 'hour' => 3, 'last_run' => null])],
            ['key' => 'job_cleanup',     'value' => json_encode(['retention_days' => 7, 'last_run' => null])],
            ['key' => 'worker_cleanup',  'value' => json_encode(['timeout_seconds' => 120, 'last_run' => null])],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_frame.events');
        Schema::dropIfExists('arkham_frame.rate_limits');
        Schema::dropIfExists('arkham_frame.maintenance_settings');
        DB::statement('DROP SCHEMA IF EXISTS arkham_frame CASCADE');
    }
};

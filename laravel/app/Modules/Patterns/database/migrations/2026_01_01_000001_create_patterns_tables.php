<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_patterns.patterns', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name');
            $t->string('kind', 64)->default('frequency')->index(); // frequency, sequence, cluster, correlation
            $t->text('description')->nullable();
            $t->jsonb('signature')->nullable();
            $t->jsonb('matches')->nullable();
            $t->float('confidence')->default(0.5);
            $t->integer('occurrence_count')->default(0);
            $t->uuid('project_id')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_patterns.patterns');
    }
};

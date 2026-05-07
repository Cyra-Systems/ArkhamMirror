<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_graph.nodes', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('label');
            $t->string('type', 64)->index();
            $t->jsonb('attributes')->nullable();
            $t->uuid('project_id')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('arkham_graph.edges', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('source_id')->index();
            $t->uuid('target_id')->index();
            $t->string('type', 64)->index();
            $t->float('weight')->default(1.0);
            $t->jsonb('attributes')->nullable();
            $t->uuid('project_id')->nullable()->index();
            $t->timestamps();
            $t->foreign('source_id')->references('id')->on('arkham_graph.nodes')->cascadeOnDelete();
            $t->foreign('target_id')->references('id')->on('arkham_graph.nodes')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_graph.edges');
        Schema::dropIfExists('arkham_graph.nodes');
    }
};

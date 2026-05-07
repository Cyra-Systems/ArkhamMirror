<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_ach.premortems', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('matrix_id')->index();
            $t->uuid('hypothesis_id')->index();
            $t->text('imagined_outcome');
            $t->jsonb('failure_modes')->nullable();   // [{title, likelihood, impact, mitigation}]
            $t->text('rationale')->nullable();
            $t->string('author')->nullable();
            $t->timestamps();
            $t->foreign('matrix_id')->references('id')->on('arkham_ach.matrices')->cascadeOnDelete();
            $t->foreign('hypothesis_id')->references('id')->on('arkham_ach.hypotheses')->cascadeOnDelete();
        });

        Schema::create('arkham_ach.scenario_trees', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('matrix_id')->index();
            $t->string('root_label');
            $t->jsonb('nodes');                       // [{id, parent_id?, label, probability, payload}]
            $t->jsonb('metadata')->nullable();
            $t->string('author')->nullable();
            $t->timestamps();
            $t->foreign('matrix_id')->references('id')->on('arkham_ach.matrices')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_ach.scenario_trees');
        Schema::dropIfExists('arkham_ach.premortems');
    }
};

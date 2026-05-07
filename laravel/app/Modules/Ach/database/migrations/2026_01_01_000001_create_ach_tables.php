<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_ach.matrices', function ($t) {
            $t->uuid('id')->primary();
            $t->string('name');
            $t->text('question');
            $t->text('description')->nullable();
            $t->string('status', 20)->default('draft')->index();
            $t->string('author')->nullable();
            $t->jsonb('metadata')->nullable();
            $t->timestamps();
        });

        Schema::create('arkham_ach.hypotheses', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('matrix_id')->index();
            $t->string('title');
            $t->text('description')->nullable();
            $t->integer('column_index')->default(0);
            $t->string('author')->nullable();
            $t->boolean('is_lead')->default(false);
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->foreign('matrix_id')->references('id')->on('arkham_ach.matrices')->cascadeOnDelete();
        });

        Schema::create('arkham_ach.evidence', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('matrix_id')->index();
            $t->text('description');
            $t->text('source')->nullable();
            $t->string('evidence_type', 32)->default('fact');
            $t->float('credibility')->default(1.0);
            $t->float('relevance')->default(1.0);
            $t->integer('row_index')->default(0);
            $t->string('author')->nullable();
            $t->jsonb('document_ids')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->foreign('matrix_id')->references('id')->on('arkham_ach.matrices')->cascadeOnDelete();
        });

        Schema::create('arkham_ach.ratings', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('matrix_id')->index();
            $t->uuid('hypothesis_id')->index();
            $t->uuid('evidence_id')->index();
            $t->string('rating', 4);
            $t->float('confidence')->default(1.0);
            $t->text('notes')->nullable();
            $t->text('rationale')->nullable();
            $t->timestamps();
            $t->unique(['hypothesis_id', 'evidence_id']);
            $t->foreign('matrix_id')->references('id')->on('arkham_ach.matrices')->cascadeOnDelete();
            $t->foreign('hypothesis_id')->references('id')->on('arkham_ach.hypotheses')->cascadeOnDelete();
            $t->foreign('evidence_id')->references('id')->on('arkham_ach.evidence')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_ach.ratings');
        Schema::dropIfExists('arkham_ach.evidence');
        Schema::dropIfExists('arkham_ach.hypotheses');
        Schema::dropIfExists('arkham_ach.matrices');
    }
};

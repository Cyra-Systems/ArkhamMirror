<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_entities.entities', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('canonical_name');
            $t->string('type', 32)->default('person')->index();
            $t->jsonb('aliases')->nullable();
            $t->jsonb('attributes')->nullable();
            $t->jsonb('document_ids')->nullable();
            $t->float('credibility_score')->default(0.5);
            $t->integer('mention_count')->default(0);
            $t->uuid('project_id')->nullable()->index();
            $t->timestamp('first_mention_at')->nullable();
            $t->timestamp('last_mention_at')->nullable();
            $t->timestamps();
            $t->index('canonical_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_entities.entities');
    }
};

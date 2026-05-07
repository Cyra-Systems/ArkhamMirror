<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_timeline.events', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('title');
            $t->text('description')->nullable();
            $t->timestamp('occurred_at')->index();
            $t->timestamp('ended_at')->nullable();
            $t->string('category', 64)->nullable()->index();
            $t->jsonb('entity_ids')->nullable();
            $t->jsonb('document_ids')->nullable();
            $t->jsonb('attributes')->nullable();
            $t->float('confidence')->default(1.0);
            $t->uuid('project_id')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_timeline.events');
    }
};

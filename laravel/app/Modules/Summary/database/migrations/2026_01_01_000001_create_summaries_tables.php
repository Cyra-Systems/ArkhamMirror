<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_summary.summaries', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('subject_type', 32)->index();
            $t->string('subject_id', 36)->index();
            $t->text('content');
            $t->string('format', 32)->default('markdown');
            $t->jsonb('citations')->nullable();
            $t->string('model', 100)->nullable();
            $t->uuid('project_id')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_summary.summaries');
    }
};

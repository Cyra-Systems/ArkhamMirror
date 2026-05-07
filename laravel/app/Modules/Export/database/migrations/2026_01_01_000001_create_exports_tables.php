<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_export.exports', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('kind', 32)->index();             // pdf, docx, html, json, csv
            $t->string('subject_type', 32)->nullable()->index();
            $t->string('subject_id', 36)->nullable()->index();
            $t->uuid('template_id')->nullable()->index();
            $t->string('storage_path', 500)->nullable();
            $t->bigInteger('size_bytes')->default(0);
            $t->string('status', 32)->default('queued')->index();
            $t->jsonb('parameters')->nullable();
            $t->text('error')->nullable();
            $t->string('owner')->nullable();
            $t->uuid('project_id')->nullable()->index();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_export.exports');
    }
};

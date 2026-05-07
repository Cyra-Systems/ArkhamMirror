<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_documents.documents', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('title');
            $t->string('mime_type', 100)->nullable();
            $t->string('extension', 16)->nullable();
            $t->bigInteger('size_bytes')->default(0);
            $t->string('hash_sha256', 64)->index();
            $t->string('storage_path', 500)->nullable();
            $t->string('source')->nullable();
            $t->jsonb('metadata')->nullable();
            $t->string('status', 32)->default('uploaded')->index();
            $t->integer('page_count')->default(0);
            $t->text('extracted_text')->nullable();
            $t->string('language', 10)->nullable();
            $t->uuid('project_id')->nullable()->index();
            $t->string('uploaded_by')->nullable();
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
            $t->unique(['hash_sha256', 'project_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_documents.documents');
    }
};

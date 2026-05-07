<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_claims.claims', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->text('text');
            $t->string('type', 32)->default('factual')->index();
            $t->float('confidence')->default(0.5);
            $t->jsonb('entities')->nullable();
            $t->jsonb('document_ids')->nullable();
            $t->uuid('source_document_id')->nullable()->index();
            $t->uuid('project_id')->nullable()->index();
            $t->string('author')->nullable();
            $t->string('status', 32)->default('open')->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_claims.claims');
    }
};

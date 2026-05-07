<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_parse.chunks', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('document_id')->index();
            $t->integer('chunk_index');
            $t->text('text');
            $t->integer('start_offset')->default(0);
            $t->integer('end_offset')->default(0);
            $t->integer('token_count')->nullable();
            $t->jsonb('metadata')->nullable();
            $t->timestamps();
            $t->index(['document_id', 'chunk_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_parse.chunks');
    }
};

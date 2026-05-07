<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_templates.templates', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('format', 32)->default('markdown'); // markdown, html, blade
            $t->string('category', 64)->nullable()->index();
            $t->text('content');
            $t->jsonb('variables')->nullable(); // [{name,type,default,required}]
            $t->jsonb('metadata')->nullable();
            $t->boolean('is_system')->default(false);
            $t->string('owner')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_templates.templates');
    }
};

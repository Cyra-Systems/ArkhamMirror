<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_credibility.sources', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name');
            $t->string('domain', 255)->nullable()->index();
            $t->string('type', 32)->default('web');
            $t->float('score')->default(0.5);
            $t->jsonb('factors')->nullable();
            $t->text('rationale')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_credibility.sources');
    }
};

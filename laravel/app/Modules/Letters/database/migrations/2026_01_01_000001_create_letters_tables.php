<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_letters.letters', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('subject');
            $t->string('recipient');
            $t->text('body');
            $t->uuid('template_id')->nullable()->index();
            $t->uuid('export_id')->nullable()->index();
            $t->uuid('project_id')->nullable()->index();
            $t->string('status', 32)->default('draft');
            $t->string('sender')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_letters.letters');
    }
};

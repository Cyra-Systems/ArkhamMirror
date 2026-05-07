<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_settings.settings', function (Blueprint $t) {
            $t->id();
            $t->string('group', 100)->index();
            $t->string('key', 200);
            $t->jsonb('value');
            $t->string('type', 32)->default('string');
            $t->boolean('is_secret')->default(false);
            $t->timestamps();
            $t->unique(['group', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_settings.settings');
    }
};

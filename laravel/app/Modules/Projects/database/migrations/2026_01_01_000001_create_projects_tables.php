<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_projects.projects', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('status', 32)->default('active')->index();
            $t->string('owner')->nullable();
            $t->jsonb('metadata')->nullable();
            $t->jsonb('tags')->nullable();
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
        });

        Schema::create('arkham_projects.project_members', function (Blueprint $t) {
            $t->id();
            $t->uuid('project_id')->index();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('role', 32)->default('member');
            $t->timestamps();
            $t->unique(['project_id', 'user_id']);
            $t->foreign('project_id')->references('id')->on('arkham_projects.projects')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_projects.project_members');
        Schema::dropIfExists('arkham_projects.projects');
    }
};

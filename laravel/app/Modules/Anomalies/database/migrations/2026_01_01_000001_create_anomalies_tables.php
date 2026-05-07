<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_anomalies.anomalies', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type', 64)->index();
            $t->float('score')->default(0.5);
            $t->text('description');
            $t->jsonb('subject')->nullable();
            $t->jsonb('evidence_ids')->nullable();
            $t->string('status', 32)->default('open')->index();
            $t->uuid('project_id')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_anomalies.anomalies');
    }
};

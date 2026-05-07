<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_contradictions.contradictions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('claim_a_id')->nullable()->index();
            $t->uuid('claim_b_id')->nullable()->index();
            $t->text('description');
            $t->float('severity')->default(0.5);
            $t->string('status', 32)->default('open')->index();
            $t->jsonb('evidence_ids')->nullable();
            $t->uuid('project_id')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_contradictions.contradictions');
    }
};

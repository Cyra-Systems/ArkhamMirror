<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_provenance.lineage', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('subject_type', 32)->index();
            $t->string('subject_id', 36)->index();
            $t->string('event_type', 64)->index();
            $t->jsonb('inputs')->nullable();
            $t->jsonb('outputs')->nullable();
            $t->string('actor', 200)->nullable();
            $t->string('source', 100)->nullable();
            $t->jsonb('metadata')->nullable();
            $t->timestamp('occurred_at')->useCurrent();
            $t->index(['subject_type', 'subject_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_provenance.lineage');
    }
};

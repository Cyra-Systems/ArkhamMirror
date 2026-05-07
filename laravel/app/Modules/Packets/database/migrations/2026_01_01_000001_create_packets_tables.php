<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkham_packets.packets', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name');
            $t->jsonb('items');                          // [{type:'document'|'export'|'report', id:...}]
            $t->uuid('export_id')->nullable()->index();
            $t->uuid('project_id')->nullable()->index();
            $t->string('status', 32)->default('draft')->index();
            $t->string('owner')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkham_packets.packets');
    }
};

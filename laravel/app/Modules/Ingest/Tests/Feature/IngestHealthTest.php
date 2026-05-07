<?php

declare(strict_types=1);

namespace App\Modules\Ingest\Tests\Feature;

use Tests\TestCase;

final class IngestHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/ingest/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'ingest']);
    }
}
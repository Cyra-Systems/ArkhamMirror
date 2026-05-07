<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Tests\Feature;

use Tests\TestCase;

final class DashboardHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $resp = $this->getJson('/api/dashboard/health');
        $resp->assertOk();
        $resp->assertJsonStructure(['status', 'checks' => ['database', 'redis', 'frame', 'shards']]);
    }

    public function test_database_endpoint(): void
    {
        $this->getJson('/api/dashboard/database')
            ->assertOk()
            ->assertJsonStructure(['schemas']);
    }

    public function test_workers_endpoint(): void
    {
        $this->getJson('/api/dashboard/workers')
            ->assertOk()
            ->assertJsonStructure(['pools', 'configured']);
    }

    public function test_events_endpoint(): void
    {
        $this->getJson('/api/dashboard/events?limit=10')
            ->assertOk()
            ->assertJsonStructure(['events']);
    }

    public function test_llm_endpoint(): void
    {
        $this->getJson('/api/dashboard/llm')
            ->assertOk()
            ->assertJsonStructure(['provider', 'model', 'configured']);
    }

    public function test_count_endpoint(): void
    {
        $this->getJson('/api/dashboard/count')
            ->assertOk()
            ->assertJsonStructure(['count']);
    }
}

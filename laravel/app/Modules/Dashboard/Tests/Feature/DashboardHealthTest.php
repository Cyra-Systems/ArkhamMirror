<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Tests\Feature;

use Tests\TestCase;

final class DashboardHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/dashboard/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'dashboard']);
    }
}
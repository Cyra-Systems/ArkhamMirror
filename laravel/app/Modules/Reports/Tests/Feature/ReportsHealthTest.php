<?php

declare(strict_types=1);

namespace App\Modules\Reports\Tests\Feature;

use Tests\TestCase;

final class ReportsHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/reports/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'reports']);
    }
}
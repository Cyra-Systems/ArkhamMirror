<?php

declare(strict_types=1);

namespace App\Modules\Anomalies\Tests\Feature;

use Tests\TestCase;

final class AnomaliesHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/anomalies/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'anomalies']);
    }
}
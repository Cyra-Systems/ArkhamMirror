<?php

declare(strict_types=1);

namespace App\Modules\Summary\Tests\Feature;

use Tests\TestCase;

final class SummaryHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/summary/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'summary']);
    }
}
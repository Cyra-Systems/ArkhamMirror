<?php

declare(strict_types=1);

namespace App\Modules\Timeline\Tests\Feature;

use Tests\TestCase;

final class TimelineHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/timeline/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'timeline']);
    }
}
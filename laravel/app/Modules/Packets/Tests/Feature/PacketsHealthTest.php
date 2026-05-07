<?php

declare(strict_types=1);

namespace App\Modules\Packets\Tests\Feature;

use Tests\TestCase;

final class PacketsHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/packets/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'packets']);
    }
}
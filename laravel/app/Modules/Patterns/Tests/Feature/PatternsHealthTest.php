<?php

declare(strict_types=1);

namespace App\Modules\Patterns\Tests\Feature;

use Tests\TestCase;

final class PatternsHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/patterns/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'patterns']);
    }
}
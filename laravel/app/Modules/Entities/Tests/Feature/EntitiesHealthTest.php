<?php

declare(strict_types=1);

namespace App\Modules\Entities\Tests\Feature;

use Tests\TestCase;

final class EntitiesHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/entities/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'entities']);
    }
}
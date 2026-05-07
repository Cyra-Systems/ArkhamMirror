<?php

declare(strict_types=1);

namespace App\Modules\Ach\Tests\Feature;

use Tests\TestCase;

final class AchHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/ach/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'ach']);
    }
}
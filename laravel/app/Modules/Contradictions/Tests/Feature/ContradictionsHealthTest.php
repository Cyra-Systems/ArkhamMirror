<?php

declare(strict_types=1);

namespace App\Modules\Contradictions\Tests\Feature;

use Tests\TestCase;

final class ContradictionsHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/contradictions/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'contradictions']);
    }
}
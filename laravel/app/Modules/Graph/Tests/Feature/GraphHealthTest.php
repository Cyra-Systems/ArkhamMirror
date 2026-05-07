<?php

declare(strict_types=1);

namespace App\Modules\Graph\Tests\Feature;

use Tests\TestCase;

final class GraphHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/graph/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'graph']);
    }
}
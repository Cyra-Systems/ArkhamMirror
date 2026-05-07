<?php

declare(strict_types=1);

namespace App\Modules\Parse\Tests\Feature;

use Tests\TestCase;

final class ParseHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/parse/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'parse']);
    }
}
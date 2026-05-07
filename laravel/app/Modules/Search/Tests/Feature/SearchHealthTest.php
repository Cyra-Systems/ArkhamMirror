<?php

declare(strict_types=1);

namespace App\Modules\Search\Tests\Feature;

use Tests\TestCase;

final class SearchHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/search/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'search']);
    }
}
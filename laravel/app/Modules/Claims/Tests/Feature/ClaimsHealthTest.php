<?php

declare(strict_types=1);

namespace App\Modules\Claims\Tests\Feature;

use Tests\TestCase;

final class ClaimsHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/claims/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'claims']);
    }
}
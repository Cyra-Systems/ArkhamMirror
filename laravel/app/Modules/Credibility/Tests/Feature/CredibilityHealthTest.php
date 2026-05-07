<?php

declare(strict_types=1);

namespace App\Modules\Credibility\Tests\Feature;

use Tests\TestCase;

final class CredibilityHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/credibility/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'credibility']);
    }
}
<?php

declare(strict_types=1);

namespace App\Modules\Templates\Tests\Feature;

use Tests\TestCase;

final class TemplatesHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/templates/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'templates']);
    }
}
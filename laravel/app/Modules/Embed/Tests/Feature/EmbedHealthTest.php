<?php

declare(strict_types=1);

namespace App\Modules\Embed\Tests\Feature;

use Tests\TestCase;

final class EmbedHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/embed/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'embed']);
    }
}
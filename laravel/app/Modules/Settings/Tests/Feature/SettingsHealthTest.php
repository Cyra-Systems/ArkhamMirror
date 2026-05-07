<?php

declare(strict_types=1);

namespace App\Modules\Settings\Tests\Feature;

use Tests\TestCase;

final class SettingsHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/settings/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'settings']);
    }
}
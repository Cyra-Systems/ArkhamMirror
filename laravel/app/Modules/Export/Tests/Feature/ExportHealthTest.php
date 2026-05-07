<?php

declare(strict_types=1);

namespace App\Modules\Export\Tests\Feature;

use Tests\TestCase;

final class ExportHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/export/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'export']);
    }
}
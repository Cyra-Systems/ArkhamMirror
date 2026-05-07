<?php

declare(strict_types=1);

namespace App\Modules\Documents\Tests\Feature;

use Tests\TestCase;

final class DocumentsHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/documents/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'documents']);
    }
}
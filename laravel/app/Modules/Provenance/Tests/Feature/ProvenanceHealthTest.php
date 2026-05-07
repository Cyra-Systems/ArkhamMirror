<?php

declare(strict_types=1);

namespace App\Modules\Provenance\Tests\Feature;

use Tests\TestCase;

final class ProvenanceHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/provenance/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'provenance']);
    }
}
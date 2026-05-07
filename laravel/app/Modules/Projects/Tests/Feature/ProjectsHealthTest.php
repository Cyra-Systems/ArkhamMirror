<?php

declare(strict_types=1);

namespace App\Modules\Projects\Tests\Feature;

use Tests\TestCase;

final class ProjectsHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/projects/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'projects']);
    }
}
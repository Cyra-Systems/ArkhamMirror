<?php

declare(strict_types=1);

namespace App\Modules\MediaForensics\Tests\Feature;

use Tests\TestCase;

final class MediaForensicsHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/media-forensics/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'media-forensics']);
    }
}
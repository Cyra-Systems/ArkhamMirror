<?php

declare(strict_types=1);

namespace App\Modules\Ocr\Tests\Feature;

use Tests\TestCase;

final class OcrHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/ocr/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'ocr']);
    }
}
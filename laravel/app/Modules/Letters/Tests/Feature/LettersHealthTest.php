<?php

declare(strict_types=1);

namespace App\Modules\Letters\Tests\Feature;

use Tests\TestCase;

final class LettersHealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        $this->get('/api/letters/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => 'letters']);
    }
}
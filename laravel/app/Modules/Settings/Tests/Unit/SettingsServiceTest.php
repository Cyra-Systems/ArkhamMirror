<?php

declare(strict_types=1);

namespace App\Modules\Settings\Tests\Unit;

use App\Frame\Contracts\EventBus;
use App\Modules\Settings\Services\SettingsService;
use Mockery;
use PHPUnit\Framework\TestCase;

/**
 * The SettingsService delegates to Eloquent + Laravel Cache, both of which
 * need a working DB. These unit tests only exercise the wiring around the
 * EventBus to keep them DB-free; deeper coverage lives in feature tests
 * that require Postgres.
 */
final class SettingsServiceTest extends TestCase
{
    public function test_service_constructs_with_event_bus(): void
    {
        $bus = Mockery::mock(EventBus::class);
        $svc = new SettingsService($bus);
        $this->assertInstanceOf(SettingsService::class, $svc);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}

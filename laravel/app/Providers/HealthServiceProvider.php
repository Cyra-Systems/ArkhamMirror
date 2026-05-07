<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Horizon\Horizon;
use Laravel\Pulse\Facades\Pulse;
use Spatie\Health\Checks\Checks\CacheCheck;
use Spatie\Health\Checks\Checks\DatabaseCheck;
use Spatie\Health\Checks\Checks\DebugModeCheck;
use Spatie\Health\Checks\Checks\EnvironmentCheck;
use Spatie\Health\Checks\Checks\OptimizedAppCheck;
use Spatie\Health\Checks\Checks\RedisCheck;
use Spatie\Health\Checks\Checks\ScheduleCheck;
use Spatie\Health\Checks\Checks\UsedDiskSpaceCheck;
use Spatie\Health\Facades\Health;

/**
 * Wires Spatie Health checks, Horizon dashboard auth, and Pulse auth.
 */
final class HealthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->registerHealthChecks();
        $this->gateHorizonAndPulse();
    }

    private function registerHealthChecks(): void
    {
        if (! class_exists(Health::class)) {
            return;
        }

        Health::checks([
            EnvironmentCheck::new(),
            DebugModeCheck::new(),
            OptimizedAppCheck::new(),
            DatabaseCheck::new(),
            CacheCheck::new(),
            RedisCheck::new(),
            ScheduleCheck::new()->heartbeatMaxAgeInMinutes(5),
            UsedDiskSpaceCheck::new()->warnWhenUsedSpaceIsAbovePercentage(80),
        ]);
    }

    private function gateHorizonAndPulse(): void
    {
        // Horizon dashboard guard
        if (class_exists(Horizon::class)) {
            Horizon::auth(function ($request) {
                $user = $request->user();

                return $user && method_exists($user, 'hasRole') && $user->hasRole('admin');
            });
        }

        // Pulse dashboard guard via Gate
        Gate::define('viewPulse', function ($user = null): bool {
            return $user && method_exists($user, 'hasRole') && $user->hasRole('admin');
        });
    }
}

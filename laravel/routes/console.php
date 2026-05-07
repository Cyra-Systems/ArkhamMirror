<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// -----------------------------------------------------------------------------
// Scheduled tasks
// -----------------------------------------------------------------------------

// Database + storage backups (daily at 02:00).
Schedule::command('backup:clean')->daily()->at('01:30')->withoutOverlapping();
Schedule::command('backup:run --only-db')->daily()->at('02:00')->withoutOverlapping()->onFailure(function () {
    \Log::error('Daily database backup failed.');
});
Schedule::command('backup:run')->weekly()->at('03:00')->withoutOverlapping();

// Spatie health: queue background checks every 5 minutes.
Schedule::command('health:queue-check-results')->everyFiveMinutes();

// Pulse cache snapshot (Pulse trims own data on schedule).
Schedule::command('pulse:check')->everyMinute();

// Cleanup stale arkham_jobs.workers / completed jobs (mirrors Python service).
Schedule::call(function () {
    if (\DB::connection()->getDriverName() === 'pgsql') {
        \DB::statement('SELECT arkham_jobs.cleanup_stale_workers(120)');
        \DB::statement('SELECT arkham_jobs.cleanup_old_jobs(7)');
        \DB::statement('SELECT arkham_frame.cleanup_rate_limits()');
    }
})->name('arkham-jobs-cleanup')->hourly();

// Trim event log + export artifacts.
Schedule::command('events:cleanup --days=30 --keep=1000')->dailyAt('03:30');
Schedule::command('exports:cleanup --days=30')->weeklyOn(1, '04:00');

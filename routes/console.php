<?php

use App\Console\Commands\CloseOverdueAttempts;
use App\Console\Commands\ExpireEnrolments;
use App\Console\Commands\SyncAwards;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(CloseOverdueAttempts::class)->everyFiveMinutes()->withoutOverlapping();

Schedule::command(ExpireEnrolments::class)->hourly()->withoutOverlapping();

Schedule::command(SyncAwards::class)->dailyAt('03:00')->withoutOverlapping();

// Sends the emails. One scheduler entry on the server is then enough, without a separate queue worker.
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping(5)->runInBackground();

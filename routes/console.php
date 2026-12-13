<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Opt-in backups; disabled until the operator configures a schedule.
if (config('marketplace.backup.schedule_enabled')) {
    Schedule::command('marketplace:db-backup')
        ->cron(config('marketplace.backup.cron'))->withoutOverlapping();
}

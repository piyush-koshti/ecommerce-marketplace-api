<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Opt-in backups; disabled until the operator configures a schedule.
if (config('marketplace.backup.schedule_enabled')) {
    Illuminate\Support\Facades\Schedule::command('marketplace:db-backup')
        ->cron(config('marketplace.backup.cron'))->withoutOverlapping();
}

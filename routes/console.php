<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('portal:prune-history')
    ->dailyAt('03:00')
    ->withoutOverlapping();

Schedule::command('portal:send-expiry-reminders --days=14')
    ->dailyAt('09:00')
    ->withoutOverlapping();

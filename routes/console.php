<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('borrows:check-due-dates')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

Schedule::command('queue:work --stop-when-empty --tries=3 --timeout=60')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('db:backup')
    ->dailyAt('01:30')
    ->withoutOverlapping()
    ->onOneServer();

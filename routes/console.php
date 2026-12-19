<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('ingataja:send-reminders')
    ->hourlyAt(0)
    ->withoutOverlapping();

Schedule::command('ingataja:send-routine-reminders')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('ingataja:send-schedule-reminders')
    ->everyMinute()
    ->withoutOverlapping();

<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

Schedule::command('reminders:dispatch')->everyMinute();
Schedule::command('recurrences:spawn')->dailyAt('00:10');
Schedule::command('tasks:due-reminders')->dailyAt('09:00');

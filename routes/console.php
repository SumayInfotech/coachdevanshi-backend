<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:send-checkin-reminders')->hourly()->withoutOverlapping();
Schedule::command('app:send-daily-checkin-reminders')->dailyAt(config('tracking.daily_reminder_time'))
    ->timezone(config('tracking.reminder_timezone'))->withoutOverlapping();
Schedule::command('app:send-weekly-checkin-reminders')->dailyAt(config('tracking.weekly_reminder_time'))
    ->timezone(config('tracking.reminder_timezone'))->withoutOverlapping();
Schedule::command('app:send-broadcast-notifications')->everyMinute()->withoutOverlapping();

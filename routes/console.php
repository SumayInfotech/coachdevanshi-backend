<?php

use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Shared hosting disables proc_open, which Schedule::command() needs to start a new PHP process.
 * So every command is run inside the `schedule:run` process instead. Don't use Schedule::command()
 * or runInBackground() here.
 */
$inProcess = fn (string $command): CallbackEvent => Schedule::call(fn () => Artisan::call($command))
    ->name($command)          // must be set before withoutOverlapping(); shown by schedule:list
    ->withoutOverlapping(10); // minutes: a killed run can't block the job for a whole day

$inProcess('app:send-checkin-reminders')->hourly();
$inProcess('app:send-daily-checkin-reminders')->dailyAt(config('tracking.daily_reminder_time'))
    ->timezone(config('tracking.reminder_timezone'));
$inProcess('app:send-weekly-checkin-reminders')->dailyAt(config('tracking.weekly_reminder_time'))
    ->timezone(config('tracking.reminder_timezone'));
$inProcess('app:send-broadcast-notifications')->everyMinute();

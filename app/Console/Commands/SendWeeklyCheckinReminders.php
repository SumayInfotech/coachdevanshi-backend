<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Journey;
use Illuminate\Console\Command;

/**
 * Runs once a day at 9 AM IST (routes/console.php, config tracking.weekly_reminder_time).
 *
 * Weekly data is tracked in 15-day cycles that start on the client's plan start date (or joining date
 * when no plan is running). On day 12 of each cycle, a client who hasn't saved a weekly check-in in
 * that cycle gets a reminder. Plan starting on the 1st -> reminders on the 12th, the 27th, ...
 * See Journey::weeklyReminderCycle().
 */
class SendWeeklyCheckinReminders extends Command
{
    protected $signature = 'app:send-weekly-checkin-reminders';

    protected $description = 'Remind clients to add weekly data on day 12 of each 15-day cycle';

    public function handle(): int
    {
        $sent = 0;

        User::customer()->active()
            ->where('is_signup', true)
            ->where('is_onboarding_completed', true)
            ->chunkById(200, function ($users) use (&$sent) {
                foreach ($users as $user) {
                    $sent += $this->remind($user);
                }
            });

        $this->info("Weekly check-in reminders sent: {$sent}");

        return self::SUCCESS;
    }

    protected function remind(User $user): int
    {
        $cycle = Journey::weeklyReminderCycle($user);
        if (! $cycle['is_reminder_day']) {
            return 0;
        }

        $submitted = WeeklyCheckin()->where('user_uuid', $user->uuid)
            ->whereDate('record_date', '>=', $cycle['cycle_start'])
            ->whereDate('record_date', '<=', $cycle['reminder_date'])
            ->exists();
        if ($submitted) {
            return 0;
        }

        $lang = $user->language ?: 'en';

        return (int) (bool) notifyUser($user, 'weekly_checkin_reminder',
            __('api.reminder_weekly_cycle_title', [], $lang),
            __('api.reminder_weekly_cycle_body', [], $lang),
            [
                'badge' => __('api.badge_due_today', [], $lang),
                'action' => 'weekly_checkin',
                'data' => array_filter([
                    'cycle_start' => $cycle['cycle_start'],
                    'cycle_end' => $cycle['cycle_end'],
                    'plan_uuid' => $cycle['plan_uuid'],
                ]),
                'dedupe_key' => 'weekly_cycle:'.($cycle['plan_uuid'] ?? 'joined').':'.$cycle['cycle_start'],
            ]
        );
    }
}

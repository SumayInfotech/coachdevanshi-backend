<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Journey;
use Illuminate\Console\Command;

/**
 * Runs once a day at 9 PM IST (routes/console.php, config tracking.daily_reminder_time).
 * Pushes a reminder to every client who hasn't saved today's daily check-in.
 * "Today" is the client's own date (users.timezone, IST for most clients).
 */
class SendDailyCheckinReminders extends Command
{
    protected $signature = 'app:send-daily-checkin-reminders';

    protected $description = 'Remind clients who have not added today\'s daily check-in';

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

        $this->info("Daily check-in reminders sent: {$sent}");

        return self::SUCCESS;
    }

    protected function remind(User $user): int
    {
        $today = Journey::today($user)->toDateString();

        if (DailyCheckin()->where('user_uuid', $user->uuid)->whereDate('record_date', $today)->exists()) {
            return 0;
        }

        $lang = $user->language ?: 'en';

        return (int) (bool) notifyUser($user, 'daily_checkin_reminder',
            __('api.reminder_daily_title', [], $lang),
            __('api.reminder_daily_body', [], $lang),
            [
                'badge' => __('api.badge_due_today', [], $lang),
                'action' => 'micro_checkin',
                'data' => ['date' => $today],
                'dedupe_key' => 'daily_checkin:'.$today,
            ]
        );
    }
}

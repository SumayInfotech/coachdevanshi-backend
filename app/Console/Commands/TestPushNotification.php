<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Sends a test push to every device of one user and prints what FCM answered for each,
 * to tell server / Firebase / app problems apart (e.g. "push works on Android, not on iOS").
 */
class TestPushNotification extends Command
{
    protected $signature = 'app:test-push {user : Email, mobile number or uuid of the user}';

    protected $description = 'Send a test push notification to a user\'s devices and show the FCM response';

    public function handle(): int
    {
        $needle = $this->argument('user');
        $user = User::where('uuid', $needle)->orWhere('email', $needle)->orWhere('mobile', $needle)->first();
        if (!$user) {
            $this->error('User not found.');

            return self::FAILURE;
        }
        if (!firebaseCredentials()) {
            $this->error('Firebase service-account JSON not found. Check FIREBASE_CREDENTIALS in .env.');

            return self::FAILURE;
        }
        if (!$user->push_notification) {
            $this->warn('This user has push notifications switched off, so normal notifications are not pushed to them.');
        }

        $devices = UserFcmToken()->where('user_uuid', $user->uuid)->get();
        if ($devices->isEmpty()) {
            $this->error('No FCM token saved for this user. The app must call POST api/v1/fcm-token after login.');

            return self::FAILURE;
        }

        $failed = 0;
        foreach ($devices as $device) {
            $this->line('');
            $this->info(sprintf('%s | %s | token %s... (%d chars)', $device->device_type ?: 'unknown type',
                $device->device_name ?: 'unknown device', substr($device->fcm_token, 0, 12), strlen($device->fcm_token)));

            try {
                $result = sendNotification($device->fcm_token, 'Test notification', 'Push is working.', ['type' => 'test'])[0] ?? null;
            } catch (\Throwable $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }

            if (isset($result['name'])) {
                $this->line('Accepted by FCM. If nothing appears on the device, check notification permission and the app\'s push setup.');
                continue;
            }

            $failed++;
            $code = collect($result['error']['details'] ?? [])->pluck('errorCode')->filter()->first();
            $message = (string) ($result['error']['message'] ?? 'No response from FCM, see storage/logs.');
            $this->error('Rejected: ' . ($code ? $code . ' - ' : '') . $message);
            if ($hint = fcmErrorHint($code, $message)) {
                $this->line($hint);
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}

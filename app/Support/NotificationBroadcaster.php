<?php

namespace App\Support;

use App\Models\BroadcastNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

/**
 * Common sender for notifications that go to many clients at once (marketing offers, announcements).
 *
 * Every recipient goes through notifyUser(), so they get an in-app list entry (GET api/v1/notifications)
 * plus an FCM push when push notifications are on. The dedupe key `broadcast:<uuid>` makes a re-run
 * (after a crash or timeout) skip clients who already received it.
 */
class NotificationBroadcaster
{
    /**
     * Clients a broadcast with these settings would reach.
     * Marketing broadcasts only reach clients who accepted the marketing consent.
     */
    public static function recipientsQuery(string $type, string $audience, array $pathwayUuids = [], array $userUuids = []): Builder
    {
        $query = User::query()->customer()->active();

        if ($type === 'marketing') {
            $query->whereHas('consent', fn ($q) => $q->where('marketing', true));
        }

        $today = now()->toDateString();
        $activePlan = fn ($q) => $q->where('status', 'Active')->whereDate('end_date', '>=', $today);

        match ($audience) {
            'pathway'        => $query->whereIn('pathway_uuid', $pathwayUuids ?: ['']),
            'active_plan'    => $query->whereHas('plans', $activePlan),
            'no_active_plan' => $query->whereDoesntHave('plans', $activePlan),
            'selected'       => $query->whereIn('uuid', $userUuids ?: ['']),
            default          => null,
        };

        return $query;
    }

    public static function recipientsFor(BroadcastNotification $broadcast): Builder
    {
        return self::recipientsQuery(
            $broadcast->type,
            $broadcast->audience,
            (array) $broadcast->pathway_uuids,
            (array) $broadcast->user_uuids,
        );
    }

    /**
     * Send every broadcast whose time has come. Called by the scheduler every minute.
     */
    public static function sendDue(): int
    {
        $sent = 0;
        BroadcastNotification::due()->orderBy('scheduled_at')->get()
            ->each(function (BroadcastNotification $broadcast) use (&$sent) {
                if (self::send($broadcast)) {
                    $sent++;
                }
            });

        return $sent;
    }

    /**
     * Deliver one broadcast. Returns false when another process already claimed it.
     */
    public static function send(BroadcastNotification $broadcast): bool
    {
        // Claim it atomically so the scheduler and a "send now" request never both deliver it.
        $claimed = BroadcastNotification::whereKey($broadcast->id)
            ->where('status', BroadcastNotification::STATUS_SCHEDULED)
            ->update(['status' => BroadcastNotification::STATUS_SENDING, 'updated_at' => now()]);
        if (!$claimed) {
            return false;
        }
        $broadcast->refresh();

        $data = array_filter([
            'broadcast_uuid' => $broadcast->uuid,
            'image'          => $broadcast->image ? getFileUrl($broadcast->image) : null,
            'url'            => $broadcast->url,
        ]);
        $options = [
            'action'     => $broadcast->action,
            'data'       => $data,
            'image'      => $data['image'] ?? null,
            'dedupe_key' => 'broadcast:' . $broadcast->uuid,
        ];

        $recipients = 0;
        $pushes = 0;

        try {
            self::recipientsFor($broadcast)
                ->withCount('fcmTokens')
                ->chunkById(200, function ($users) use ($broadcast, $options, &$recipients, &$pushes) {
                    foreach ($users as $user) {
                        notifyUser($user, $broadcast->type, $broadcast->title, $broadcast->body, $options);
                        $recipients++;
                        if ($user->push_notification && $user->fcm_tokens_count > 0) {
                            $pushes++;
                        }
                    }
                });

            $broadcast->update([
                'status'           => BroadcastNotification::STATUS_SENT,
                'sent_at'          => now(),
                'recipients_count' => $recipients,
                'push_count'       => $pushes,
                'error'            => null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Broadcast notification failed', ['uuid' => $broadcast->uuid, 'error' => $e->getMessage()]);
            $broadcast->update([
                'status'           => BroadcastNotification::STATUS_FAILED,
                'recipients_count' => $recipients,
                'push_count'       => $pushes,
                'error'            => mb_substr($e->getMessage(), 0, 1000),
            ]);
        }

        activity_log(
            log: 'Broadcast Notification',
            event: 'broadcast_notification_sent',
            subject: $broadcast,
            properties: [
                'title'      => $broadcast->title,
                'status'     => $broadcast->status,
                'recipients' => $recipients,
            ],
            explicitCauser: $broadcast->creator,
        );

        return true;
    }
}

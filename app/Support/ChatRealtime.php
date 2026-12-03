<?php

namespace App\Support;

use App\Events\ChatMessageSent;
use App\Models\ChatMessage;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Real-time delivery of chat messages to the admin panel:
 *  - live socket (Pusher or any Pusher-compatible server such as Reverb) to open admin pages
 *  - browser push (FCM web) to coaches when a client writes, even with the panel in the background
 * Both are off until configured; the chat page then keeps working by polling.
 */
class ChatRealtime
{
    /** Called for every new chat message, after the response has been sent. */
    public static function publish(ChatMessage $message): void
    {
        if (self::socketConfig()) {
            try {
                ChatMessageSent::dispatch($message);
            } catch (\Throwable $e) {
                Log::error('Chat broadcast failed: ' . $e->getMessage(), ['message_uuid' => $message->uuid]);
            }
        }

        if ($message->sender_type === 'client') {
            self::pushToCoaches($message);
        }
    }

    /** Push to the browsers of every active admin who may chat with clients. */
    public static function pushToCoaches(ChatMessage $message): void
    {
        try {
            $roleUuids = Role::withoutGlobalScope('exclude_super_admin')
                ->with('permissions')->where('status', 'Active')->get()
                ->filter(fn ($role) => $role->permissions->contains('name', 'chat_client'))
                ->pluck('uuid');
            $adminUuids = User::where('user_type', 'admin')->where('status', 'Active')
                ->whereIn('role_uuid', $roleUuids)->pluck('uuid');
            $tokens = UserFcmToken()->whereIn('user_uuid', $adminUuids)->where('device_type', 'web')
                ->pluck('fcm_token')->all();
            if (!$tokens) {
                Log::info('Coach push skipped: no coach browser is registered.', ['message_uuid' => $message->uuid]);

                return;
            }

            $client = $message->user;
            sendNotification(
                $tokens,
                'New message from ' . (trim(($client?->name ?? '') . ' ' . ($client?->last_name ?? '')) ?: 'a client'),
                $message->message ? Str::limit($message->message, 120) : 'Photo',
                [
                    'type'        => 'chat_message',
                    'client_uuid' => $message->user_uuid,
                    'link'        => route('admin.clients.show', $message->user_uuid) . '#tab-chat',
                ]
            );
        } catch (\Throwable $e) {
            Log::error('Coach push notification failed: ' . $e->getMessage(), ['message_uuid' => $message->uuid]);
        }
    }

    /** Browser socket settings (public values only), or null when no live socket is configured. */
    public static function socketConfig(): ?array
    {
        $driver = config('broadcasting.default');
        if (!in_array($driver, ['pusher', 'reverb'], true)) {
            return null;
        }
        $connection = config("broadcasting.connections.{$driver}");
        if (empty($connection['key']) || empty($connection['secret']) || empty($connection['app_id'])) {
            return null;
        }

        $options = $connection['options'] ?? [];
        $host = (string) ($options['host'] ?? '');
        // Pusher's own host is derived from the cluster; anything else is a self-hosted server.
        $selfHosted = $driver === 'reverb' || ($host !== '' && !str_ends_with($host, '.pusher.com'));

        return array_filter([
            'key'     => $connection['key'],
            'cluster' => ($options['cluster'] ?? null) ?: 'mt1',
            'host'    => $selfHosted ? $host : null,
            'port'    => $selfHosted ? (int) ($options['port'] ?? 443) : null,
            'tls'     => ($options['scheme'] ?? 'https') === 'https',
        ], fn ($value) => $value !== null);
    }

    /** Firebase web app settings (public values only), or null when browser push isn't configured. */
    public static function webPushConfig(): ?array
    {
        $web = (array) config('services.firebase.web');
        if (empty($web['api_key']) || empty($web['app_id']) || empty($web['messaging_sender_id']) || empty($web['vapid_key'])) {
            return null;
        }
        $projectId = config('services.firebase.project_id') ?: (firebaseCredentials()['project_id'] ?? null);
        if (!$projectId) {
            return null;
        }

        return [
            'vapidKey' => $web['vapid_key'],
            'firebase' => [
                'apiKey'            => $web['api_key'],
                'appId'             => $web['app_id'],
                'messagingSenderId' => $web['messaging_sender_id'],
                'projectId'         => $projectId,
            ],
        ];
    }
}

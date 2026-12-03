<?php

namespace App\Events;

use App\Models\ChatMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Support\Str;

/**
 * Tells open admin panels, and that client's app, that a chat thread has a new message. Broadcast
 * "now" because the hosting runs no queue worker. Both fetch the full message with their own login.
 */
class ChatMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public ChatMessage $message)
    {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('admin.chat'),
            new PrivateChannel('chat.' . $this->message->user_uuid),
        ];
    }

    public function broadcastAs(): string
    {
        return 'chat.message';
    }

    public function broadcastWith(): array
    {
        $client = $this->message->user;

        return [
            'id'          => $this->message->id,
            'uuid'        => $this->message->uuid,
            'client_uuid' => $this->message->user_uuid,
            'client_name' => trim(($client?->name ?? '') . ' ' . ($client?->last_name ?? '')) ?: 'Client',
            'sender_type' => $this->message->sender_type,
            'preview'     => $this->message->message ? Str::limit($this->message->message, 120) : 'Photo',
        ];
    }
}

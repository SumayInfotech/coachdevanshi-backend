<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasUuid;
use App\Support\ChatRealtime;
use function Illuminate\Support\defer;

class ChatMessage extends Model
{
    use HasUuid;

    protected $table = 'chat_messages';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        // Every new message (app, admin or system) goes live once the response has been sent.
        static::created(function (ChatMessage $message) {
            defer(fn () => ChatRealtime::publish($message));
        });
    }

    protected function casts(): array
    {
        return [
            'attachments' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_uuid', 'uuid');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_uuid', 'uuid');
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }
}

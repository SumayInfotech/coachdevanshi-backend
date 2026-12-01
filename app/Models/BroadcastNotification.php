<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;

/**
 * A notification the coach sends to many app users at once (marketing offers, announcements).
 * Each recipient gets an `app_notifications` row plus an FCM push; see App\Support\NotificationBroadcaster.
 */
class BroadcastNotification extends Model
{
    use HasUuid;

    public const TYPES = [
        'marketing'    => 'Marketing / Offer',
        'announcement' => 'Announcement',
    ];

    public const AUDIENCES = [
        'all'            => 'All active clients',
        'pathway'        => 'Clients on selected pathways',
        'active_plan'    => 'Clients with an active plan',
        'no_active_plan' => 'Clients without an active plan',
        'selected'       => 'Selected clients',
    ];

    /** Screens the app can open when the notification is tapped. */
    public const ACTIONS = [
        'home'           => 'Home / Dashboard',
        'plan'           => 'My Plan',
        'plan_renewal'   => 'Plan Renewal',
        'chat'           => 'Coach Chat',
        'micro_checkin'  => 'Daily Check-in',
        'weekly_checkin' => 'Weekly Check-in',
        'url'            => 'Open link (URL)',
    ];

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_SENDING = 'sending';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';

    protected $table = 'broadcast_notifications';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'pathway_uuids'    => 'array',
            'user_uuids'       => 'array',
            'scheduled_at'     => 'datetime',
            'sent_at'          => 'datetime',
            'recipients_count' => 'integer',
            'push_count'       => 'integer',
        ];
    }

    public function getRouteKeyName()
    {
        return 'uuid';
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_uuid', 'uuid');
    }

    public function isEditable(): bool
    {
        return $this->status === self::STATUS_SCHEDULED;
    }

    public function scopeDue($query)
    {
        return $query->where('status', self::STATUS_SCHEDULED)
            ->where(fn ($q) => $q->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now()));
    }
}

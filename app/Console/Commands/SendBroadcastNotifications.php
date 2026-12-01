<?php

namespace App\Console\Commands;

use App\Support\NotificationBroadcaster;
use Illuminate\Console\Command;

class SendBroadcastNotifications extends Command
{
    protected $signature = 'app:send-broadcast-notifications';

    protected $description = 'Send scheduled broadcast (marketing / announcement) notifications that are due';

    public function handle(): int
    {
        $sent = NotificationBroadcaster::sendDue();
        $this->info("Broadcast notifications sent: {$sent}");

        return self::SUCCESS;
    }
}

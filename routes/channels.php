<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// One client's thread, for the mobile app. Authorised at api/v1/broadcasting/auth (Passport token).
Broadcast::channel('chat.{clientUuid}', fn (User $user, string $clientUuid) => $user->user_type === 'customer' && $user->uuid === $clientUuid);

// New-message events for the whole admin panel. Authorised at admin/broadcasting/auth (session).
Broadcast::channel('admin.chat', fn (User $user) => $user->user_type === 'admin' && hasPermission('chat_client'));

<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// New-message events for the whole admin panel. Authorised at admin/broadcasting/auth (session).
Broadcast::channel('admin.chat', fn (User $user) => $user->user_type === 'admin' && hasPermission('chat_client'));

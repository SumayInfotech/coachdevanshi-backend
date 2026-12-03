<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ChatRealtime;
use Illuminate\Http\Request;

/**
 * Browser push for coaches: the service worker and the token of each subscribed browser.
 */
class ChatNotificationController extends Controller
{
    public function storeToken(Request $request)
    {
        if (!hasPermission('chat_client')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }
        $data = $request->validate(['fcm_token' => ['required', 'string', 'max:255']]);

        $request->merge(['device_type' => 'web', 'device_name' => mb_substr((string) $request->userAgent(), 0, 100)]);
        storeUserFcmToken($request->user(), $request);
        // Remembered so that logging out stops the pushes to this browser.
        $request->session()->put('web_push_token', $data['fcm_token']);

        return response()->json(['success' => true]);
    }

    public function serviceWorker()
    {
        return response()
            ->view('admin.chat.service-worker', ['webPush' => ChatRealtime::webPushConfig()])
            ->header('Content-Type', 'application/javascript')
            ->header('Cache-Control', 'no-cache');
    }
}

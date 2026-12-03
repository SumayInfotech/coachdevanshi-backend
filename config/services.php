<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    // FCM push: path (relative to the project root, or absolute) to the Firebase service-account JSON.
    // project_id defaults to the one inside that JSON.
    'firebase' => [
        'credentials' => env('FIREBASE_CREDENTIALS'),
        'project_id'  => env('FIREBASE_PROJECT_ID'),
        // Browser push for the admin panel. All public values, from the Firebase web app settings.
        'web' => [
            'api_key'             => env('FIREBASE_WEB_API_KEY'),
            'app_id'              => env('FIREBASE_WEB_APP_ID'),
            'messaging_sender_id' => env('FIREBASE_WEB_MESSAGING_SENDER_ID'),
            'vapid_key'           => env('FIREBASE_WEB_VAPID_KEY'),
        ],
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];

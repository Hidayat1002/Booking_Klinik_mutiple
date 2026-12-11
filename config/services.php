<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    // API buatan sendiri untuk kirim email & WhatsApp
    'notif_api' => [
        'enabled'       => env('NOTIF_API_ENABLED', false),
        'url'           => env('NOTIF_API_URL'),
        'key'           => env('NOTIF_API_KEY'),
        'email_path'    => env('NOTIF_API_EMAIL_PATH', '/email'),
        'whatsapp_path' => env('NOTIF_API_WHATSAPP_PATH', '/whatsapp'),
        'timeout'       => env('NOTIF_API_TIMEOUT', 15),
    ],

    // === TAMBAHAN BARU: Konfigurasi Fonnte ===
    'fonnte' => [
        'enabled' => env('FONNTE_ENABLED', false),
        'token'   => env('FONNTE_TOKEN'),
    ],

];

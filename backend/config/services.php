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

    /*
    |--------------------------------------------------------------------------
    | Teknikal Support
    |--------------------------------------------------------------------------
    |
    | Nomor support SENGAJA tidak ditulis di frontend. Nomor ini hanya
    | dikirim ke pengguna yang sudah terdaftar (lewat endpoint ber-auth),
    | supaya orang yang tidak punya akun tidak bisa membaca/menghubungi
    | nomor tersebut dari bundle JavaScript publik.
    |
    | Format `phone` internasional tanpa "+" dan spasi (dipakai wa.me/tel).
    |
    */
    'support' => [
        'phone' => env('SUPPORT_PHONE', '62882006644656'),
        'phone_display' => env('SUPPORT_PHONE_DISPLAY', '+62 882-0066-44656'),
    ],

];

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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // signing in for visitors; without the keys the site has no such button
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => '/auth/google/callback',
        // of a GA4 web stream; without a right one nobody is counted
        'analytics_id' => preg_match('/^G-[A-Z0-9]+$/', (string) env('GOOGLE_ANALYTICS_ID')) ? env('GOOGLE_ANALYTICS_ID') : null,
    ],

    // the parser's API (computer_components_parser, `make run-api`), read by app:import-parts
    'parser' => [
        'url' => env('MOTHERBOARDS_API_URL', preg_replace('#/login/?$#', '', (string) env('MOTHERBOARDS_API_LOGIN_URL'))),
        'username' => env('MOTHERBOARDS_API_USERNAME'),
        'password' => env('MOTHERBOARDS_API_PASSWORD'),
    ],

];

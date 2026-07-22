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

    /*
     * «جلسه آنلاین» — self-hosted PeerJS signaling + coturn relay.
     * Leave MEET_PEER_HOST empty to fall back to public Jitsi rooms.
     */
    'meet' => [
        'peer_host' => env('MEET_PEER_HOST'),
        'peer_port' => (int) env('MEET_PEER_PORT', 443),
        'peer_path' => env('MEET_PEER_PATH', '/'),
        'peer_key' => env('MEET_PEER_KEY', 'peerjs'),
        'peer_secure' => (bool) env('MEET_PEER_SECURE', true),
        'stun_url' => env('MEET_STUN_URL', 'stun:stun.l.google.com:19302'),
        'turn_url' => env('MEET_TURN_URL'),
        'turn_username' => env('MEET_TURN_USERNAME'),
        'turn_credential' => env('MEET_TURN_CREDENTIAL'),
    ],

];

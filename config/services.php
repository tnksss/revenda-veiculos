<?php

return [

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

    'analytics' => [
        'ga4_id' => env('ANALYTICS_GA4_ID'),
        'clarity_id' => env('ANALYTICS_CLARITY_ID'),
    ],

    'plate_recognizer' => [
        'token' => env('PLATE_RECOGNIZER_TOKEN'),
        'regions' => env('PLATE_RECOGNIZER_REGIONS', 'br'),
        'mode' => env('PLATE_RECOGNIZER_MODE', 'cover'),
    ],

    'leads' => [
        'distribution_mode' => env('LEAD_DISTRIBUTION_MODE', 'round_robin'),
    ],

    'whatsapp_webhook' => [
        'url' => env('WHATSAPP_WEBHOOK_URL'),
        'token' => env('WHATSAPP_WEBHOOK_TOKEN'),
        'provider' => env('WHATSAPP_WEBHOOK_PROVIDER', 'generic'), // generic | evolution | zapi
    ],
];

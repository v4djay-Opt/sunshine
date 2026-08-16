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

    'meta' => [
        'base_url' => env('META_GRAPH_BASE_URL', 'https://graph.facebook.com'),
        'graph_version' => env('META_GRAPH_API_VERSION', 'v25.0'),
        'access_token' => env('META_ACCESS_TOKEN'),
        'timeout_seconds' => (int) env('META_TIMEOUT_SECONDS', 30),
        'maximum_attempts' => (int) env('META_MAXIMUM_ATTEMPTS', 4),
        'retry_base_milliseconds' => (int) env('META_RETRY_BASE_MILLISECONDS', 500),
        'page_size' => (int) env('META_PAGE_SIZE', 100),
        'maximum_pages' => (int) env('META_MAXIMUM_PAGES', 1000),
        'sync_lookback_days' => (int) env('META_SYNC_LOOKBACK_DAYS', 3),
        'lead_action_types' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env(
                'META_LEAD_ACTION_TYPES',
                'lead,onsite_conversion.lead_grouped,offsite_conversion.fb_pixel_lead',
            )),
        ))),
    ],

];

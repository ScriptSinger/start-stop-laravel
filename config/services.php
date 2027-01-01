<?php

return [
    'chat_crm' => ['token_hash' => env('SHOP_CRM_TOKEN_HASH')],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    'yandex_maps' => [
        'key' => env('YANDEX_MAPS_API_KEY'),
    ],

    'smartcaptcha' => [
        'site_key' => env('YANDEX_SMARTCAPTCHA_SITE_KEY'),
        'secret_key' => env('YANDEX_SMARTCAPTCHA_SECRET_KEY'),
    ],

    // Подсказки адреса при оформлении заказа (см. AddressSuggestions). Без ключа поле
    // адреса остаётся обычным. Подсказки только по Уфе (kladr_id города): доставка у нас по городу.
    'dadata' => [
        'key' => env('DADATA_API_KEY'),
        'url' => 'https://suggestions.dadata.ru/suggestions/api/4_1/rs/suggest/address',
        'city_kladr_id' => '0200000100000',
    ],

    'yandex' => [
        'client_id' => env('YANDEX_CLIENT_ID'),
        'client_secret' => env('YANDEX_CLIENT_SECRET'),
        'redirect' => env('YANDEX_REDIRECT_URI'),
    ],

    'vkid' => [
        'client_id' => env('VKID_CLIENT_ID'),
        'redirect' => env('VKID_REDIRECT_URI', rtrim((string) env('APP_URL', ''), '/').'/auth/vkid/callback'),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        'topic_id' => env('TELEGRAM_TOPIC_ID'),
        'proxy' => env('TELEGRAM_PROXY'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        'production_bot_username' => 'start_stop_akb_bot',
    ],

    'onec' => [
        'sync_enabled' => env('ONEC_SYNC_ENABLED', false),
    ],

    'metrika' => [
        'oauth_token' => env('METRIKA_OAUTH_TOKEN'),
    ],

    'clarity' => [
        'project_id' => env('CLARITY_PROJECT_ID', 'zkoq0wqj9z'),
    ],

    'google_tag_manager' => [
        'container_id' => env('GOOGLE_TAG_MANAGER_ID', 'GTM-NJ6NBMLH'),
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

];

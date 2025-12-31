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

    'mvp' => [
        'base_url' => env('MVPW_API_BASE_URL', 'https://rs-api.testnet.apexfusion.org/api'),
        'direct_url' => env('MVPW_API_DIRECT_URL', 'http://77.42.20.103/api'),
        'api_key' => env('MVPW_API_KEY', '36cc0fdf-a440-428e-b780-ae508288566c'),
    ],

    'afns' => [
        'base_url' => env('AFNS_API_BASE_URL', 'http://afns:8888'),
    ],

    'repservices' => [
           'base_url' => env('REPSCORE_API_SERVICES', 'http://repscore-services:8889'),
    ],

    'verification' => [
        'base_url' => env('VERIFICATION_API_BASE_URL', 'http://verification-service:8890'),
    ],

    'koios' => [
        'mainnet' => env('KOIOS_MAINNET_API_URL', 'https://beta-explorer-koios.prime.mainnet.apexfusion.org/api/v1'),
        'testnet' => env('KOIOS_TESTNET_API_URL', 'https://beta-explorer-koios.prime.testnet.apexfusion.org/api/v1'),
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

    'twitter' => [
        'client_id' => env('X_CLIENT_ID'),
        'client_secret' => env('X_CLIENT_SECRET'),
        'redirect' => env('X_REDIRECT_URI'),
        'oauth' => 2,
        'bearer_token' => env('X_BEARER_TOKEN'),
    ],

    'telegram' => [
        'bot' => env('TELEGRAM_BOT_NAME'),
        'client_id' => null,
        'client_secret' => env('TELEGRAM_TOKEN'),
        'redirect' => env('TELEGRAM_REDIRECT_URI'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI')
    ],

    'apple' => [
        'client_id' => env('APPLE_CLIENT_ID'),
        'client_secret' => env('APPLE_CLIENT_SECRET'),
        'redirect' => env('APPLE_REDIRECT_URI')
    ],

    'medium' => [
        'client_id' => env('MEDIUM_CLIENT_ID'),
        'client_secret' => env('MEDIUM_CLIENT_SECRET'),
        'redirect' => env('MEDIUM_REDIRECT_URI')
    ],

    'linkedin' => [
        'client_id' => env('LINKEDIN_CLIENT_ID'),
        'client_secret' => env('LINKEDIN_CLIENT_SECRET'),
        'redirect' => env('LINKEDIN_REDIRECT_URI')
    ],

    'reddit' => [
        'client_id' => env('REDDIT_CLIENT_ID'),
        'client_secret' => env('REDDIT_CLIENT_SECRET'),
        'redirect' => env('REDDIT_REDIRECT_URI')
    ],

    'tiktok' => [
        'client_id' => env('TIKTOK_CLIENT_ID'),
        'client_secret' => env('TIKTOK_CLIENT_SECRET'),
        'redirect' => env('TIKTOK_REDIRECT_URI')
    ],

    'instagram' => [
        'client_id' => env('INSTAGRAM_CLIENT_ID'),
        'client_secret' => env('INSTAGRAM_CLIENT_SECRET'),
        'redirect' => env('INSTAGRAM_REDIRECT_URI')
    ],

    'github' => [
        'client_id' => env('GITHUB_CLIENT_ID'),
        'client_secret' => env('GITHUB_CLIENT_SECRET'),
        'redirect' => env('GITHUB_REDIRECT_URI'),
    ],

    'discord' => [
        'client_id' => env('DISCORD_CLIENT_ID'),
        'client_secret' => env('DISCORD_CLIENT_SECRET'),
        'redirect' => env('DISCORD_REDIRECT_URI'),

        // optional
        'allow_gif_avatars' => (bool)env('DISCORD_AVATAR_GIF', true),
        'avatar_default_extension' => env('DISCORD_EXTENSION_DEFAULT', 'png'), // only pick from jpg, png, webp
    ],

    'bugsnag_api_keys' => [
        'reputation.apexfusion.org' => env('BUGSNAG_API_KEY_REP', ''),
        'developers.apexfusion.org' => env('BUGSNAG_API_KEY_DEV', ''),
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'organization' => env('OPENAI_ORGANIZATION'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'models' => [
            'text' => env('OPENAI_TEXT_MODEL', 'gpt-4'),
            'image' => env('OPENAI_IMAGE_MODEL', 'gpt-image-1'),
        ],
        'limits' => [
            'requests_per_minute' => env('OPENAI_REQUESTS_PER_MINUTE', 60),
            'tokens_per_minute' => env('OPENAI_TOKENS_PER_MINUTE', 90000),
        ],
        'caching' => [
            'enabled' => env('OPENAI_CACHING_ENABLED', true),
            'ttl_hours' => env('OPENAI_CACHE_TTL_HOURS', 24),
        ],
    ],

];

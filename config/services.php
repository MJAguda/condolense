<?php

return [

    'groq' => [
        'api_key' => env('GROQ_API_KEY'),
    ],

    'reddit' => [
        'client_id' => env('REDDIT_CLIENT_ID'),
        'client_secret' => env('REDDIT_CLIENT_SECRET'),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'bot_username' => env('TELEGRAM_BOT_USERNAME'),
    ],

    'facebook' => [
        'consumer_app_id' => env('FACEBOOK_APP_ID_CONSUMER'),
        'consumer_app_secret' => env('FACEBOOK_APP_SECRET_CONSUMER'),
        'business_app_id' => env('FACEBOOK_APP_ID_BUSINESS'),
        'business_app_secret' => env('FACEBOOK_APP_SECRET_BUSINESS'),
        'webhook_verify_token' => env('FACEBOOK_WEBHOOK_VERIFY_TOKEN'),
    ],

];

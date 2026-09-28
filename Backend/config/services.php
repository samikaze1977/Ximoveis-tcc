<?php

return [
    'cpf' => ['token' => env('CPF_API_TOKEN')],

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

    //provedor da busca e da descrição com IA: 'gemini' (padrão) ou 'openai'
    //(formato Chat Completions; ex.: Xiaomi MiMo em https://api.xiaomimimo.com/v1)
    'ai' => [
        'provider' => env('AI_PROVIDER', 'gemini'),
        'base_url' => env('AI_BASE_URL'),
        'api_key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL'),
        'timeout' => (int) env('AI_TIMEOUT', 30),
    ],

    'google_gemini' => [
        'key' => env('GOOGLE_GEMINI_API_KEY'),
        'model' => env('GOOGLE_GEMINI_MODEL', 'gemini-flash-latest'),
        'timeout' => (int) env('GOOGLE_GEMINI_TIMEOUT', 30),
    ],

    'mapbox' => [
        'nearby_enabled' => (bool) env('MAPBOX_NEARBY_ENABLED', false),
        'access_token' => env('COORDINATES_API_TOKEN'),
        'timeout' => (int) env('MAPBOX_TIMEOUT', 30),
    ],

    //proximidade ("perto da praia") quando o Mapbox está desligado
    'overpass' => [
        'enabled' => (bool) env('OVERPASS_ENABLED', true),
        'url' => env('OVERPASS_URL', 'https://overpass-api.de/api/interpreter'),
        'timeout' => (int) env('OVERPASS_TIMEOUT', 20),
    ],

    'google_places' => [
        'key' => env('GOOGLE_PLACES_API_KEY'),
        //proximidade ("perto da praia") pelo Google Maps — Places API (New), Text Search.
        //Sem chave, a busca usa o OpenStreetMap
        'timeout' => (int) env('GOOGLE_PLACES_TIMEOUT', 15),
    ],

];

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

    //"Continuar com o Google": o ID do cliente OAuth (tipo "Aplicativo da Web")
    //criado no Google Cloud. É o mesmo valor de VITE_GOOGLE_CLIENT_ID no
    //Front-end e não é segredo; vazio, o login com o Google fica desligado
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'timeout' => (int) env('GOOGLE_TIMEOUT', 10),
    ],

    'here' => [
        'api_key' => env('HERE_API_KEY'),
        'timeout' => (int) env('HERE_TIMEOUT', 10),
    ],

    //formulário de anúncio: municípios oficiais (sugestões de cidade) e
    //preenchimento do endereço pelo CEP. Os dois são gratuitos e sem chave
    'ibge' => [
        'url' => env('IBGE_URL', 'https://servicodados.ibge.gov.br/api/v1/localidades'),
        'timeout' => (int) env('IBGE_TIMEOUT', 5),
    ],

    'viacep' => [
        'url' => env('VIACEP_URL', 'https://viacep.com.br/ws'),
        'timeout' => (int) env('VIACEP_TIMEOUT', 5),
    ],

    //modelo 3D do imóvel (.glb). A otimização roda no envio com o glTF
    //Transform (Node); se falhar ou passar do tempo, o original é guardado.
    //Tempo curto de propósito: o php -S do iniciar.bat atende uma requisição
    //por vez, e uma otimização longa trava o site inteiro
    'model_3d' => [
        'max_mb' => (int) env('MODEL_3D_MAX_MB', 50),
        'optimize' => (bool) env('GLTF_OPTIMIZE', true),
        'timeout' => (int) env('GLTF_OPTIMIZE_TIMEOUT', 30),
        'node' => env('NODE_BINARY', 'node'),
    ],

];

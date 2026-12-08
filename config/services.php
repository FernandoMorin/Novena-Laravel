<?php

return [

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

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Credenciales de prueba (sandbox) de Mercado Pago: developers → Tus integraciones → Credenciales de prueba.
    'mercadopago' => [
        'access_token' => env('MP_ACCESS_TOKEN'),
        'sandbox' => env('MP_SANDBOX', true),
    ],

    // Ubicación de Novena Studio que se muestra en el mapa del Home.
    'studio' => [
        'address' => env('STUDIO_ADDRESS', 'Centro Histórico, San Luis Potosí, S.L.P.'),
        'lat' => env('STUDIO_LAT', 22.1517),
        'lng' => env('STUDIO_LNG', -100.9765),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];

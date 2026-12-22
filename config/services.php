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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'api' => [
        // HRIS API. Callers append paths, so it always ends in one slash.
        'base_url' => rtrim((string) env('API_BASE_URL'), '/') . '/',
        // Sent as X-HRIS-Client; HRIS names its refresh cookie after it.
        'client_id' => env('HRIS_CLIENT_ID', 'dtis'),
        // HRIS uses the DOHWV internal CA: path to that root certificate (PEM).
        'ca_bundle' => env('HRIS_CA_BUNDLE'),
        // Turn off for local development only.
        'verify_ssl' => (bool) env('HRIS_VERIFY_SSL', true),
        // Both run inside a user's request, so they give up quickly.
        'refresh_timeout' => 5,
        'logout_timeout' => 3,
        // API-issued JWTs live for 5 minutes; refresh once they pass 4.
        'token_ttl' => env('API_TOKEN_TTL', 300),
        'refresh_threshold' => env('API_TOKEN_REFRESH_THRESHOLD', 240),
    ],

];

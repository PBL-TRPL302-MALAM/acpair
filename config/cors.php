<?php

$rawAllowedOrigins = env('CORS_ALLOWED_ORIGINS', '*');
$allowedOrigins = array_values(array_filter(array_map(
    static fn (string $origin): string => trim($origin),
    explode(',', (string) $rawAllowedOrigins)
), static fn (string $origin): bool => $origin !== ''));

if ($allowedOrigins === []) {
    $allowedOrigins = ['*'];
}

$rawAllowedOriginPatterns = env('CORS_ALLOWED_ORIGIN_PATTERNS', '');
$allowedOriginPatterns = array_values(array_filter(array_map(
    static fn (string $pattern): string => trim($pattern),
    explode(',', (string) $rawAllowedOriginPatterns)
), static fn (string $pattern): bool => $pattern !== ''));

$supportsCredentials = filter_var(env('CORS_SUPPORTS_CREDENTIALS', false), FILTER_VALIDATE_BOOLEAN);

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Konfigurasi CORS untuk endpoint API. Untuk deployment HTTPS, atur
    | CORS_ALLOWED_ORIGINS di file .env dengan daftar domain frontend yang
    | diizinkan (dipisahkan koma), misalnya:
    | CORS_ALLOWED_ORIGINS=https://app.example.com,https://admin.example.com
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $allowedOrigins,

    'allowed_origins_patterns' => $allowedOriginPatterns,

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => (int) env('CORS_MAX_AGE', 0),

    'supports_credentials' => $supportsCredentials,

];

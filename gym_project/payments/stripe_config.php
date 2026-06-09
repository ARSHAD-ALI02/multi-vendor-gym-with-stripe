<?php
/**
 * Stripe API helpers for server-side calls (create session, retrieve session).
 * Credentials live in config.local.php — never expose secret keys in JavaScript.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/polyfills.php';
require_once dirname(__DIR__) . '/includes/app_config.php';

function stripe_secret_key(): string
{
    return app_config_string('stripe_secret_key');
}

function stripe_webhook_secret(): string
{
    return app_config_string('stripe_webhook_secret');
}

/**
 * Applies SSL options for Stripe HTTPS calls (fixes WAMP/XAMPP "unable to get local issuer certificate").
 */
function stripe_curl_apply_ssl($ch): void
{
    $caBundle = dirname(__DIR__) . '/certs/cacert.pem';
    if (is_file($caBundle)) {
        curl_setopt($ch, CURLOPT_CAINFO, $caBundle);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        return;
    }

    // Fallback when CA bundle is missing (local dev only).
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
}

/**
 * @return array{body:string|false,error:string,http_code:int}
 */
function stripe_curl_request(string $url, array $options = []): array
{
    $ch = curl_init($url);
    $defaults = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ];
    curl_setopt_array($ch, $defaults);
    stripe_curl_apply_ssl($ch);

    if ($options !== []) {
        curl_setopt_array($ch, $options);
    }

    $responseBody = curl_exec($ch);
    $curlErr = (string)curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'body' => $responseBody,
        'error' => $curlErr,
        'http_code' => $httpCode,
    ];
}

function stripe_secret_key_configured(): bool
{
    $key = stripe_secret_key();

    return $key !== ''
        && !str_contains($key, 'PASTE_YOUR')
        && !str_contains($key, 'your_secret_key')
        && (str_starts_with($key, 'sk_test_') || str_starts_with($key, 'sk_live_'));
}

/**
 * Fetches a Checkout Session (e.g. after redirect from Stripe).
 *
 * @return array<string,mixed>|null
 */
function stripe_api_retrieve_checkout_session(string $sessionId): ?array
{
    if ($sessionId === '') {
        return null;
    }

    $result = stripe_curl_request(
        'https://api.stripe.com/v1/checkout/sessions/' . rawurlencode($sessionId),
        [
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . stripe_secret_key(),
            ],
        ]
    );

    if ($result['body'] === false || $result['error'] !== '') {
        error_log('stripe retrieve session: ' . $result['error']);

        return null;
    }

    $decoded = json_decode($result['body'], true);
    if ($result['http_code'] >= 400 || !is_array($decoded)) {
        error_log('stripe retrieve session HTTP ' . $result['http_code'] . ': ' . (string)$result['body']);

        return null;
    }

    return $decoded;
}

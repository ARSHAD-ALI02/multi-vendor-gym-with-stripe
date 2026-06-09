<?php
/**
 * Stripe webhook endpoint: confirms payment and records the 30% / 70% revenue split.
 *
 * Configure in Stripe Dashboard → Developers → Webhooks:
 * - Endpoint URL: https://your-domain/gym_project/payments/process_payment.php
 * - Events: checkout.session.completed
 *
 * For local testing use Stripe CLI: stripe listen --forward-to localhost/.../process_payment.php
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once __DIR__ . '/stripe_config.php';
require_once __DIR__ . '/stripe_apply_paid_session.php';

http_response_code(400);

$payload = file_get_contents('php://input');
if ($payload === false || $payload === '') {
    exit('empty payload');
}

$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
if ($sigHeader === '' || !is_string($sigHeader)) {
    exit('missing stripe-signature');
}

try {
    verify_stripe_webhook_signature($payload, $sigHeader, stripe_webhook_secret());
} catch (Throwable $e) {
    error_log('Stripe webhook signature: ' . $e->getMessage());
    exit('invalid signature');
}

$event = json_decode($payload, true);
if (!is_array($event) || !isset($event['type'])) {
    exit('invalid json');
}

// Acknowledge other event types without DB work.
if (($event['type'] ?? '') !== 'checkout.session.completed') {
    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['received' => true]);
    exit;
}

$session = $event['data']['object'] ?? null;
if (!is_array($session)) {
    exit('invalid session object');
}

try {
    $pdo = get_pdo();
    $result = stripe_apply_paid_checkout_session($pdo, $session);
    if ($result === 'invalid') {
        error_log('process_payment: apply returned invalid');
        exit('invalid session data');
    }
    if ($result === 'duplicate') {
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['received' => true, 'duplicate' => true]);
        exit;
    }
} catch (Throwable $e) {
    error_log('process_payment: ' . $e->getMessage());
    http_response_code(500);
    exit('server error');
}

http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['received' => true]);

/**
 * Verifies the Stripe-Signature header (HMAC SHA-256) without the Stripe PHP SDK.
 *
 * @throws RuntimeException on failure
 */
function verify_stripe_webhook_signature(string $payload, string $sigHeader, string $secret): void
{
    if ($secret === '' || str_contains($secret, 'PASTE_YOUR') || !str_starts_with($secret, 'whsec_')) {
        throw new RuntimeException('Set stripe_webhook_secret in config.local.php (must start with whsec_)');
    }

    $timestamp = null;
    $signatures = [];
    foreach (explode(',', $sigHeader) as $part) {
        $part = trim($part);
        if ($part === '' || !str_contains($part, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $part, 2);
        $key = trim($key);
        if ($key === 't') {
            $timestamp = $value;
        } elseif ($key === 'v1') {
            $signatures[] = $value;
        }
    }

    if ($timestamp === null || $signatures === []) {
        throw new RuntimeException('Malformed Stripe-Signature header');
    }

    $toleranceSeconds = 300;
    if (abs(time() - (int)$timestamp) > $toleranceSeconds) {
        throw new RuntimeException('Webhook timestamp outside tolerance');
    }

    $signedPayload = $timestamp . '.' . $payload;
    $expected = hash_hmac('sha256', $signedPayload, $secret);

    $valid = false;
    foreach ($signatures as $sig) {
        if (hash_equals($expected, $sig)) {
            $valid = true;
            break;
        }
    }

    if (!$valid) {
        throw new RuntimeException('Signature mismatch');
    }
}

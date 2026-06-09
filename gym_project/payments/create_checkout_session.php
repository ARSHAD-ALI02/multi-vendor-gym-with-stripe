<?php
/**
 * Creates a Stripe Checkout Session (server-side) and returns JSON { "url": "..." }.
 * The browser redirects to that URL (hosted Stripe Checkout — no card data touches your server).
 *
 * Prerequisites:
 * - Member must be logged in (same session keys as process_login.php).
 * - Run sql/create_transactions_table.sql
 * - Stripe Dashboard → Developers → Webhooks → add endpoint pointing to process_payment.php
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/stripe_config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

require_role('member');

$memberId = (int)($_SESSION['member_id'] ?? 0);
$memberGymId = (int)($_SESSION['gym_id'] ?? 0);
$planId = (int)($_POST['membership_plan_id'] ?? 0);

if ($memberId <= 0 || $memberGymId <= 0 || $planId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid checkout request.']);
    exit;
}

if (!stripe_secret_key_configured()) {
    http_response_code(500);
    echo json_encode(['error' => 'Stripe is not configured. Set stripe_secret_key in config.local.php.']);
    exit;
}

try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare(
        'SELECT mp.id, mp.name, mp.price, mp.is_active, g.vendor_id
         FROM membership_plans mp
         INNER JOIN gyms g ON g.id = mp.gym_id
         WHERE mp.id = ? AND mp.gym_id = ?
         LIMIT 1'
    );
    $stmt->execute([$planId, $memberGymId]);
    $plan = $stmt->fetch();

    if (!$plan || (int)$plan['is_active'] !== 1) {
        http_response_code(400);
        echo json_encode(['error' => 'Plan not found or inactive for your gym.']);
        exit;
    }

    $price = (float)$plan['price'];
    if ($price <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Plan price must be greater than zero.']);
        exit;
    }

    // Stripe amounts are in the smallest currency unit (e.g. cents for USD).
    $unitAmount = (int)round($price * 100);
    $vendorId = (int)$plan['vendor_id'];
    $planName = (string)$plan['name'];

    $publicBase = checkout_public_base_url();
    $successUrl = $publicBase . '/member/payment_return.php?session_id={CHECKOUT_SESSION_ID}';
    $cancelUrl = $publicBase . '/member/payment_required.php?payment=cancelled';

    $postFields = http_build_query([
        'payment_method_types[0]' => 'card',
        'mode' => 'payment',
        'success_url' => $successUrl,
        'cancel_url' => $cancelUrl,
        'metadata[member_id]' => (string)$memberId,
        'metadata[vendor_id]' => (string)$vendorId,
        'metadata[membership_plan_id]' => (string)$planId,
        'line_items[0][quantity]' => 1,
        'line_items[0][price_data][currency]' => 'usd',
        'line_items[0][price_data][unit_amount]' => $unitAmount,
        'line_items[0][price_data][product_data][name]' => $planName,
    ]);

    $result = stripe_curl_request('https://api.stripe.com/v1/checkout/sessions', [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postFields,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . stripe_secret_key(),
            'Content-Type: application/x-www-form-urlencoded',
        ],
    ]);

    $responseBody = $result['body'];
    $curlErr = $result['error'];
    $httpCode = $result['http_code'];

    if ($responseBody === false || $curlErr !== '') {
        error_log('Stripe curl error: ' . $curlErr);
        http_response_code(502);
        echo json_encode(['error' => 'Payment provider unreachable.']);
        exit;
    }

    $decoded = json_decode($responseBody, true);
    if ($httpCode >= 400 || !is_array($decoded)) {
        $msg = is_array($decoded) && isset($decoded['error']['message'])
            ? (string)$decoded['error']['message']
            : 'Could not start checkout.';
        error_log('Stripe API error: ' . $responseBody);
        http_response_code(400);
        echo json_encode(['error' => $msg]);
        exit;
    }

    $url = $decoded['url'] ?? '';
    if ($url === '') {
        http_response_code(500);
        echo json_encode(['error' => 'Invalid response from payment provider.']);
        exit;
    }

    echo json_encode(['url' => $url]);
} catch (Throwable $e) {
    error_log('create_checkout_session: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Server error.']);
}

/**
 * Absolute site URL for success/cancel redirects (adjust if you use HTTPS locally).
 */
function checkout_public_base_url(): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (string)$_SERVER['SERVER_PORT'] === '443');
    $scheme = $https ? 'https' : 'http';

    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    // .../project_gym/gym_project/payments/create_checkout_session.php → .../gym_project
    $appRoot = dirname($script, 2);
    if ($appRoot === '/' || $appRoot === '\\') {
        $appRoot = '';
    }

    return $scheme . '://' . $host . $appRoot;
}

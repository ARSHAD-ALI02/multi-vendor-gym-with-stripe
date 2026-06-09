<?php
/**
 * After Stripe Checkout: verifies the session server-side and applies payment immediately
 * (webhook may run later; duplicate payment_intent is ignored).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/payments/stripe_config.php';
require_once dirname(__DIR__) . '/payments/stripe_apply_paid_session.php';

require_role('member');

$sessionId = trim((string)($_GET['session_id'] ?? ''));
if ($sessionId === '' || !preg_match('/^cs_[a-zA-Z0-9_]+$/', $sessionId)) {
    header('Location: payment_required.php?err=session');
    exit;
}

$session = stripe_api_retrieve_checkout_session($sessionId);
if ($session === null) {
    header('Location: payment_required.php?err=stripe');
    exit;
}

if (($session['payment_status'] ?? '') !== 'paid') {
    header('Location: payment_required.php?err=unpaid');
    exit;
}

$meta = $session['metadata'] ?? [];
if (!is_array($meta)) {
    $meta = [];
}
if ((int)($meta['member_id'] ?? 0) !== (int)$_SESSION['member_id']) {
    http_response_code(403);
    exit('This payment does not match your account.');
}

try {
    $pdo = get_pdo();
    $result = stripe_apply_paid_checkout_session($pdo, $session);
    if ($result === 'invalid') {
        header('Location: payment_required.php?err=apply');
        exit;
    }
} catch (Throwable $e) {
    error_log('payment_return: ' . $e->getMessage());
    header('Location: payment_required.php?err=apply');
    exit;
}

header('Location: dashboard.php?payment=success');
exit;

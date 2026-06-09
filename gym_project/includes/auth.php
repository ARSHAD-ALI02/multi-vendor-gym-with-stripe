<?php
/**
 * Session-based auth helpers for Super Admin, Vendor, and Member roles.
 */

declare(strict_types=1);

require_once __DIR__ . '/polyfills.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (string)$_SERVER['SERVER_PORT'] === '443');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function login_redirect_path(): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    if (str_contains($script, '/admin/')
        || str_contains($script, '/vendor/')
        || str_contains($script, '/member/')) {
        return '../login.php';
    }
    return 'login.php';
}

/** @return string|null Role: super_admin | vendor | member */
function current_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

function require_role(string $role): void
{
    if (current_role() !== $role) {
        header('Location: ' . login_redirect_path());
        exit;
    }
}

/**
 * Members must complete at least one Stripe payment (amount_paid greater than 0) before using the portal.
 * Unpaid users are sent to payment_required.php (always allowed for members).
 */
function require_member_paid_gate(): void
{
    if (current_role() !== 'member') {
        return;
    }

    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $base = basename($script);
    if ($base === 'payment_required.php') {
        return;
    }

    require_once dirname(__DIR__) . '/db_connection.php';

    $mid = (int)($_SESSION['member_id'] ?? 0);
    if ($mid <= 0) {
        header('Location: ' . login_redirect_path());
        exit;
    }

    try {
        $pdo = get_pdo();
        $stmt = $pdo->prepare('SELECT amount_paid FROM members WHERE id = ? LIMIT 1');
        $stmt->execute([$mid]);
        $row = $stmt->fetch();
        if (!$row || (float)($row['amount_paid'] ?? 0) <= 0) {
            header('Location: payment_required.php');
            exit;
        }
    } catch (Throwable $e) {
        error_log('require_member_paid_gate: ' . $e->getMessage());
        header('Location: payment_required.php');
        exit;
    }
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

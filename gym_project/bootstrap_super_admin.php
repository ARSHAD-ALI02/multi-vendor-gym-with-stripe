<?php
/**
 * ONE-TIME local setup: ensures Super Admin bcrypt password works.
 * Only runs on localhost. DELETE this file after use.
 *
 * Open: bootstrap_super_admin.php?run=1
 */
declare(strict_types=1);

$remote = $_SERVER['REMOTE_ADDR'] ?? '';
$allowed = in_array($remote, ['127.0.0.1', '::1'], true);
if (!$allowed) {
    http_response_code(403);
    exit('Forbidden — this script only runs on localhost.');
}

if (($_GET['run'] ?? '') !== '1') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "Add ?run=1 to the URL once on localhost, then delete bootstrap_super_admin.php.\n";
    exit;
}

require_once __DIR__ . '/db_connection.php';

$hash = password_hash('Admin@123', PASSWORD_BCRYPT);

try {
    $pdo = get_pdo();
    $pdo->beginTransaction();

    $pdo->prepare("
        INSERT INTO super_admins (email, password_hash, full_name)
        VALUES ('admin@platform.local', ?, 'Platform Super Admin')
        ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), full_name = VALUES(full_name)
    ")->execute([$hash]);

    $fix = $pdo->prepare("
        UPDATE super_admins SET password_hash = ?
        WHERE password_hash NOT LIKE '\$2y\$%' OR CHAR_LENGTH(password_hash) < 50
    ");
    $fix->execute([$hash]);

    $pdo->commit();
    header('Content-Type: text/plain; charset=utf-8');
    echo "OK. Super admin password reset for local demo account.\n";
    echo "Login: admin@platform.local / Admin@123\n";
    echo "Change this password immediately, then DELETE bootstrap_super_admin.php.\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Error: ' . $e->getMessage() . "\nCheck config.local.php and that database.sql was imported.\n";
}

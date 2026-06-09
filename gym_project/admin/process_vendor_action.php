<?php
/**
 * POST: approve or reject a vendor application (Super Admin only).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_role('super_admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: vendors.php');
    exit;
}

$vendorId = (int)($_POST['vendor_id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($vendorId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
    $_SESSION['flash'] = 'Invalid request.';
    header('Location: vendors.php');
    exit;
}

$status = $action === 'approve' ? 'approved' : 'rejected';

try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare('UPDATE vendors SET approval_status = ? WHERE id = ?');
    $stmt->execute([$status, $vendorId]);
    $_SESSION['flash'] = $action === 'approve' ? 'Vendor approved. Their gym is now public.' : 'Vendor rejected.';
} catch (Throwable $e) {
    $_SESSION['flash'] = 'Update failed.';
}

header('Location: vendors.php');
exit;

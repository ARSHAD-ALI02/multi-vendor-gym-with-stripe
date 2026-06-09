<?php
/**
 * Approve or reject gym vendors (pending queue + status overview).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_role('super_admin');

$title = 'Super Admin — Vendors';

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

try {
    $pdo = get_pdo();
    $rows = $pdo->query("
        SELECT v.id, v.full_name, v.email, v.phone, v.approval_status, v.created_at, g.name AS gym_name
        FROM vendors v
        LEFT JOIN gyms g ON g.vendor_id = v.id
        ORDER BY v.approval_status = 'pending' DESC, v.created_at DESC
    ")->fetchAll();
} catch (Throwable $e) {
    $rows = [];
    $err = $e->getMessage();
}

$panel_root = '..';
?><!DOCTYPE html>
<html lang="en">
<head>
<?php require dirname(__DIR__) . '/includes/panel_head.php'; ?>
</head>
<body class="panel-app">
<?php require __DIR__ . '/admin_nav.php'; ?>

<div class="container py-4">
    <h1 class="h3 mb-3">Vendor approvals</h1>
    <?php if ($flash !== ''): ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if (!empty($err)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Vendor</th>
                        <th>Gym</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Applied</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars((string)$r['gym_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($r['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <span class="badge bg-<?php
                                    echo $r['approval_status'] === 'approved' ? 'success' : ($r['approval_status'] === 'pending' ? 'warning text-dark' : 'secondary');
                                ?>"><?php echo htmlspecialchars($r['approval_status'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </td>
                            <td class="small text-muted"><?php echo htmlspecialchars((string)$r['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="text-end">
                                <?php if ($r['approval_status'] === 'pending'): ?>
                                    <form action="process_vendor_action.php" method="post" class="d-inline">
                                        <input type="hidden" name="vendor_id" value="<?php echo (int)$r['id']; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                    </form>
                                    <form action="process_vendor_action.php" method="post" class="d-inline">
                                        <input type="hidden" name="vendor_id" value="<?php echo (int)$r['id']; ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

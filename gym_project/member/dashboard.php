<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_role('member');
require_member_paid_gate();

$mid = (int)$_SESSION['member_id'];

try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare("
        SELECT m.*, g.name AS gym_name, mp.name AS plan_name, mp.price AS plan_price
        FROM members m
        INNER JOIN gyms g ON g.id = m.gym_id
        INNER JOIN membership_plans mp ON mp.id = m.membership_plan_id
        WHERE m.id = ?
        LIMIT 1
    ");
    $stmt->execute([$mid]);
    $row = $stmt->fetch();

    $planChoices = [];
    if ($row) {
        $ps = $pdo->prepare(
            'SELECT id, name, price FROM membership_plans
             WHERE gym_id = ? AND is_active = 1
             ORDER BY price ASC, name ASC'
        );
        $ps->execute([(int)$row['gym_id']]);
        $planChoices = $ps->fetchAll();
    }
} catch (Throwable $e) {
    $row = null;
    $planChoices = [];
}

$pageTitle = 'My membership';
$panel_root = '..';
?><!DOCTYPE html>
<html lang="en">
<head>
<?php require dirname(__DIR__) . '/includes/panel_head.php'; ?>
</head>
<body class="panel-app">
<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">Multi<span style="color:var(--main-color);">Vendor</span> <small class="fw-normal" style="font-size:0.55em;letter-spacing:3px;color:rgba(255,255,255,0.45);">MEMBER</small></a>
        <a class="btn btn-outline-danger btn-sm" href="../logout.php">Logout</a>
    </div>
</nav>
<div class="container py-4">
    <h1 class="h4 mb-3">Hello, <?php echo htmlspecialchars((string)($_SESSION['display_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h1>
    <?php
    $payFlash = $_GET['payment'] ?? '';
    if ($payFlash === 'success') {
        echo '<div class="alert alert-success">Payment completed. If your gym updates memberships manually, they will confirm your renewal shortly.</div>';
    } elseif ($payFlash === 'cancelled') {
        echo '<div class="alert alert-warning">Checkout was cancelled. You can try again when you are ready.</div>';
    }
    ?>
    <?php if (!$row): ?>
        <div class="alert alert-danger">Membership record not found.</div>
    <?php else: ?>
        <div class="card shadow-sm">
            <div class="card-body d-flex flex-column flex-md-row gap-4 align-items-start">
                <?php $ph = trim((string)($row['photo_url'] ?? '')); ?>
                <?php if ($ph !== ''): ?>
                    <img src="../<?php echo htmlspecialchars($ph, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="rounded-3 flex-shrink-0" style="width:140px;height:140px;object-fit:cover;border:1px solid rgba(69,255,202,0.25);" onerror="this.style.display='none'">
                <?php endif; ?>
                <div class="flex-grow-1">
                    <p><strong>Gym:</strong> <?php echo htmlspecialchars($row['gym_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>Plan:</strong> <?php echo htmlspecialchars($row['plan_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>Status:</strong> <?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>Valid:</strong> <?php echo htmlspecialchars((string)$row['membership_start'], ENT_QUOTES, 'UTF-8'); ?> — <?php echo htmlspecialchars((string)$row['membership_end'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="mb-0 text-muted small">Paid via Stripe (total): <?php echo number_format((float)$row['amount_paid'], 2); ?></p>
                </div>
            </div>
        </div>
        <a href="../gym_profile.php?gym_id=<?php echo (int)$row['gym_id']; ?>" class="btn btn-primary mt-3">View gym page</a>

        <?php
        $currentPlanId = (int)$row['membership_plan_id'];
        require dirname(__DIR__) . '/includes/member_stripe_checkout_form.php';
        ?>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

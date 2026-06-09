<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_role('member');

$mid = (int)$_SESSION['member_id'];

try {
    $pdo = get_pdo();
    $paidStmt = $pdo->prepare('SELECT amount_paid FROM members WHERE id = ? LIMIT 1');
    $paidStmt->execute([$mid]);
    $paidRow = $paidStmt->fetch();
    if ($paidRow && (float)($paidRow['amount_paid'] ?? 0) > 0) {
        header('Location: dashboard.php');
        exit;
    }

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

$currentPlanId = $row ? (int)$row['membership_plan_id'] : 0;

$pageTitle = 'Payment required';
$panel_root = '..';
?><!DOCTYPE html>
<html lang="en">
<head>
<?php require dirname(__DIR__) . '/includes/panel_head.php'; ?>
</head>
<body class="panel-app">
<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">
        <span class="navbar-brand">Multi<span style="color:var(--main-color);">Vendor</span> <small class="fw-normal" style="font-size:0.55em;letter-spacing:3px;color:rgba(255,255,255,0.45);">MEMBER</small></span>
        <a class="btn btn-outline-danger btn-sm" href="../logout.php">Logout</a>
    </div>
</nav>
<div class="container py-4">
    <h1 class="h4 mb-3">Payment required</h1>
    <p class="text-muted">Your account is active, but you need to complete payment before using the member portal.</p>

    <?php
    $err = $_GET['err'] ?? '';
    if ($err === 'session') {
        echo '<div class="alert alert-warning">Invalid return from checkout. Try paying again.</div>';
    } elseif ($err === 'stripe') {
        echo '<div class="alert alert-danger">Could not confirm payment with Stripe. Check your connection and try again.</div>';
    } elseif ($err === 'unpaid') {
        echo '<div class="alert alert-warning">This checkout session is not marked as paid yet. Wait a moment or try again.</div>';
    } elseif ($err === 'apply') {
        echo '<div class="alert alert-danger">Payment could not be saved. Contact support with your receipt.</div>';
    }

    $payFlash = $_GET['payment'] ?? '';
    if ($payFlash === 'cancelled') {
        echo '<div class="alert alert-warning">Checkout was cancelled. You can try again when you are ready.</div>';
    }
    ?>

    <?php if (!$row): ?>
        <div class="alert alert-danger">Membership record not found.</div>
    <?php else: ?>
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <p class="mb-1"><strong>Gym:</strong> <?php echo htmlspecialchars($row['gym_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="mb-0"><strong>Plan:</strong> <?php echo htmlspecialchars($row['plan_name'], ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        </div>
        <?php require dirname(__DIR__) . '/includes/member_stripe_checkout_form.php'; ?>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
/**
 * Vendor dashboard: gym-scoped stats + gym cover upload.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_role('vendor');

$gymId = (int)$_SESSION['gym_id'];
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

try {
    $pdo = get_pdo();
    $g = $pdo->prepare('SELECT * FROM gyms WHERE id = ? LIMIT 1');
    $g->execute([$gymId]);
    $gym = $g->fetch();

    $stats = $pdo->prepare("
        SELECT
            (SELECT COUNT(*) FROM trainers WHERE gym_id = ?) AS trainers,
            (SELECT COUNT(*) FROM membership_plans WHERE gym_id = ? AND is_active = 1) AS plans,
            (SELECT COUNT(*) FROM members WHERE gym_id = ?) AS members,
            (SELECT COALESCE(SUM(amount_paid),0) FROM members WHERE gym_id = ?) AS revenue
    ");
    $stats->execute([$gymId, $gymId, $gymId, $gymId]);
    $s = $stats->fetch();
} catch (Throwable $e) {
    $gym = null;
    $s = ['trainers' => 0, 'plans' => 0, 'members' => 0, 'revenue' => 0];
    $err = $e->getMessage();
}

$pageTitle = 'Vendor Dashboard';
$panel_root = '..';
?><!DOCTYPE html>
<html lang="en">
<head>
<?php require dirname(__DIR__) . '/includes/panel_head.php'; ?>
</head>
<body class="panel-app">
<?php require __DIR__ . '/vendor_nav.php'; ?>

<div class="container py-4">
    <h1 class="h3 mb-1"><?php echo htmlspecialchars((string)($gym['name'] ?? 'Your gym'), ENT_QUOTES, 'UTF-8'); ?></h1>
    <p class="text-muted">Welcome, <?php echo htmlspecialchars((string)($_SESSION['display_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>.</p>
    <?php if (!empty($err)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if ($flash !== ''): ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Trainers</div>
                <div class="fs-3"><?php echo (int)$s['trainers']; ?></div>
                <a href="trainers.php" class="small">Manage</a>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Active plans</div>
                <div class="fs-3"><?php echo (int)$s['plans']; ?></div>
                <a href="plans.php" class="small">Manage</a>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Members</div>
                <div class="fs-3"><?php echo (int)$s['members']; ?></div>
                <a href="members.php" class="small">Manage</a>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100 border-success"><div class="card-body">
                <div class="text-muted small">Total revenue</div>
                <div class="fs-3 text-success"><?php echo number_format((float)$s['revenue'], 2); ?></div>
                <span class="small text-muted">Sum of Stripe-paid totals on members</span>
            </div></div>
        </div>
    </div>

    <?php if ($gym): ?>
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-header">Gym cover image</div>
                    <div class="card-body">
                        <?php
                        $cov = trim((string)($gym['image_url'] ?? ''));
                        if ($cov !== ''): ?>
                            <img src="../<?php echo htmlspecialchars($cov, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="img-fluid rounded mb-3" style="max-height:180px;width:100%;object-fit:cover;" onerror="this.style.display='none'">
                        <?php endif; ?>
                        <form action="process_gym_cover.php" method="post" enctype="multipart/form-data" class="row g-2">
                            <div class="col-12">
                                <label class="form-label">Upload file</label>
                                <input type="file" name="gym_image" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp,image/gif">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Or image URL</label>
                                <input type="url" name="image_url" class="form-control form-control-sm" placeholder="https://...">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary btn-sm">Update cover</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-header">Gym details</div>
                    <div class="card-body">
                        <p class="mb-1"><strong>City:</strong> <?php echo htmlspecialchars((string)$gym['city'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="mb-1"><strong>Address:</strong> <?php echo htmlspecialchars((string)$gym['address'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="mb-0"><strong>Phone:</strong> <?php echo htmlspecialchars((string)$gym['phone'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

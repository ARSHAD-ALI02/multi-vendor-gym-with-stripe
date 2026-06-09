<?php
/**
 * Member self-registration for a specific gym + membership plan.
 */
declare(strict_types=1);

require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/includes/auth.php';

$gymId = isset($_GET['gym_id']) ? (int)$_GET['gym_id'] : 0;
$planId = isset($_GET['plan_id']) ? (int)$_GET['plan_id'] : 0;

$gym = null;
$plan = null;
$error = '';

if ($gymId <= 0 || $planId <= 0) {
    $error = 'Missing gym or plan. Start from a gym profile.';
} else {
    try {
        $pdo = get_pdo();
        $stmt = $pdo->prepare("
            SELECT g.id, g.name
            FROM gyms g
            INNER JOIN vendors v ON v.id = g.vendor_id
            WHERE g.id = ? AND v.approval_status = 'approved' AND g.is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$gymId]);
        $gym = $stmt->fetch();

        $p = $pdo->prepare("
            SELECT * FROM membership_plans
            WHERE id = ? AND gym_id = ? AND is_active = 1
            LIMIT 1
        ");
        $p->execute([$planId, $gymId]);
        $plan = $p->fetch();

        if (!$gym) {
            $error = 'Gym not found or not approved.';
        } elseif (!$plan) {
            $error = 'This plan is not available.';
        }
    } catch (Throwable $e) {
        $error = 'Database error.';
    }
}

$page_title = 'Join Gym — Registration';
$active_nav = 'login';
$link_prefix = '';

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

require __DIR__ . '/header.php';
?>

<section class="auth-section py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="auth-card">
                    <?php if ($error !== ''): ?>
                        <div class="alert alert-warning"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                        <a href="index.php" class="btn-outline-main">Back to gyms</a>
                    <?php else: ?>
                        <h2 class="mb-1">Join <?php echo htmlspecialchars($gym['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <p class="mb-4" style="color:rgba(255,255,255,0.55);">
                            Plan: <strong><?php echo htmlspecialchars($plan['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            — <?php echo number_format((float)$plan['price'], 2); ?>
                            <span class="plan-duration">(<?php echo (int)$plan['duration_months']; ?> month(s))</span>
                        </p>
                        <?php if ($flash !== ''): ?>
                            <div class="alert alert-danger small"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php endif; ?>

                        <form action="process_member_register.php" method="post" enctype="multipart/form-data">
                            <input type="hidden" name="gym_id" value="<?php echo (int)$gym['id']; ?>">
                            <input type="hidden" name="plan_id" value="<?php echo (int)$plan['id']; ?>">
                            <div class="mb-3">
                                <label class="form-label">Full name</label>
                                <input type="text" name="full_name" class="form-control" required maxlength="150">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email (login)</label>
                                <input type="email" name="email" class="form-control" required maxlength="255">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" maxlength="40">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">CNIC</label>
                                <input type="text" name="cnic" class="form-control" required maxlength="20" placeholder="12345-1234567-1 or 13 digits">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Profile photo (optional)</label>
                                <input type="file" name="member_photo" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                                <div class="form-text" style="color:rgba(255,255,255,0.45);">JPG, PNG, WebP or GIF — max 2MB. Or add a URL below.</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Or photo URL</label>
                                <input type="url" name="photo_url" class="form-control" maxlength="500" placeholder="https://...">
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control" required minlength="8">
                            </div>
                            <button type="submit" class="btn-main w-100">Complete registration</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>

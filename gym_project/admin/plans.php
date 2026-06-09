<?php
/**
 * Super Admin: full CRUD for membership plans (select gym, plan cards + form).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_role('super_admin');

$title = 'Membership plans — Super Admin';
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$editWarn = '';

$gymId = isset($_GET['gym_id']) ? (int)$_GET['gym_id'] : 0;
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

try {
    $pdo = get_pdo();
    $gyms = $pdo->query("
        SELECT g.id, g.name, v.approval_status
        FROM gyms g
        INNER JOIN vendors v ON v.id = g.vendor_id
        ORDER BY v.approval_status = 'approved' DESC, g.name ASC
    ")->fetchAll();

    if ($gymId <= 0 && count($gyms) > 0) {
        $gymId = (int)$gyms[0]['id'];
    }

    $plans = [];
    $gymName = '';
    $editRow = null;

    if ($gymId > 0) {
        $gstmt = $pdo->prepare('SELECT g.name FROM gyms g WHERE g.id = ? LIMIT 1');
        $gstmt->execute([$gymId]);
        $grow = $gstmt->fetch();
        $gymName = (string)($grow['name'] ?? '');

        $pstmt = $pdo->prepare('SELECT * FROM membership_plans WHERE gym_id = ? ORDER BY is_active DESC, price ASC');
        $pstmt->execute([$gymId]);
        $plans = $pstmt->fetchAll();

        if ($editId > 0) {
            $estmt = $pdo->prepare('SELECT * FROM membership_plans WHERE id = ? AND gym_id = ? LIMIT 1');
            $estmt->execute([$editId, $gymId]);
            $editRow = $estmt->fetch() ?: null;
            if ($editRow === null) {
                $editWarn = 'Plan not found for this gym.';
            }
        }
    }
} catch (Throwable $e) {
    $gyms = [];
    $plans = [];
    $gymName = '';
    $editRow = null;
    $dbErr = $e->getMessage();
}

$isEdit = $editRow !== null;
$pageTitle = $title;
$panel_root = '..';
?><!DOCTYPE html>
<html lang="en">
<head>
<?php require dirname(__DIR__) . '/includes/panel_head.php'; ?>
</head>
<body class="panel-app">
<?php require __DIR__ . '/admin_nav.php'; ?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Membership plans</h1>
            <p class="text-muted small mb-0">Create, edit, activate, or remove plans for any gym.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <label class="text-muted small mb-0 text-uppercase" style="letter-spacing:1px;">Gym</label>
            <select class="form-select form-select-sm" style="min-width:220px;" onchange="location='plans.php?gym_id='+this.value">
                <?php foreach ($gyms as $g): ?>
                    <option value="<?php echo (int)$g['id']; ?>" <?php echo (int)$g['id'] === $gymId ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8'); ?>
                        <?php if ($g['approval_status'] !== 'approved'): ?> (<?php echo htmlspecialchars($g['approval_status'], ENT_QUOTES, 'UTF-8'); ?>)<?php endif; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <?php if (!empty($dbErr)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($dbErr, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if ($flash !== ''): ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if ($editWarn !== ''): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($editWarn, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <?php if (empty($gyms)): ?>
        <div class="card shadow-sm"><div class="card-body text-muted">No gyms in the database yet.</div></div>
    <?php else: ?>

        <div class="row g-4 mb-5">
            <div class="col-lg-4">
                <div class="card shadow-sm h-100 plan-form-card">
                    <div class="card-header d-flex align-items-center gap-2">
                        <i class="bi bi-<?php echo $isEdit ? 'clipboard-check' : 'plus-circle'; ?>"></i>
                        <?php echo $isEdit ? 'Edit plan' : 'New plan'; ?>
                    </div>
                    <div class="card-body">
                        <?php if ($isEdit): ?>
                            <a href="plans.php?gym_id=<?php echo $gymId; ?>" class="btn btn-sm btn-outline-secondary mb-3">Cancel edit</a>
                        <?php endif; ?>
                        <form action="process_admin_plan.php" method="post" class="row g-3">
                            <input type="hidden" name="gym_id" value="<?php echo $gymId; ?>">
                            <input type="hidden" name="action" value="<?php echo $isEdit ? 'update' : 'add'; ?>">
                            <?php if ($isEdit): ?>
                                <input type="hidden" name="plan_id" value="<?php echo (int)$editRow['id']; ?>">
                            <?php endif; ?>
                            <div class="col-12">
                                <label class="form-label">Plan name</label>
                                <input type="text" name="name" class="form-control" required maxlength="120"
                                    value="<?php echo $isEdit ? htmlspecialchars((string)$editRow['name'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Price</label>
                                <input type="number" name="price" class="form-control" step="0.01" min="0" required
                                    value="<?php echo $isEdit ? htmlspecialchars((string)$editRow['price'], ENT_QUOTES, 'UTF-8') : '0'; ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Months</label>
                                <input type="number" name="duration_months" class="form-control" min="1" required
                                    value="<?php echo $isEdit ? (int)$editRow['duration_months'] : 1; ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3"><?php echo $isEdit ? htmlspecialchars((string)($editRow['description'] ?? ''), ENT_QUOTES, 'UTF-8') : ''; ?></textarea>
                            </div>
                            <?php if ($isEdit): ?>
                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="planActive"
                                            <?php echo !empty($editRow['is_active']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="planActive">Active (visible for new sign-ups)</label>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-check2-circle me-1"></i> <?php echo $isEdit ? 'Save plan' : 'Create plan'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <h2 class="h5 mb-3" style="font-family:var(--font-display);letter-spacing:2px;color:var(--main-color);">Plans for <?php echo htmlspecialchars($gymName, ENT_QUOTES, 'UTF-8'); ?></h2>
                <?php if (empty($plans)): ?>
                    <div class="empty-roster text-center py-5 rounded-3" style="border:1px dashed rgba(69,255,202,0.25);background:rgba(69,255,202,0.03);">
                        <i class="bi bi-credit-card-2-front display-4 d-block mb-2" style="color:rgba(69,255,202,0.35);"></i>
                        <p class="text-muted mb-0">No plans yet. Create one with the form.</p>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($plans as $pl): ?>
                            <div class="col-md-6">
                                <div class="card plan-roster-card h-100 shadow-sm border-0 <?php echo empty($pl['is_active']) ? 'opacity-75' : ''; ?>">
                                    <div class="plan-roster-card__top">
                                        <span class="plan-roster-card__price"><?php echo number_format((float)$pl['price'], 2); ?></span>
                                        <span class="plan-roster-card__period"><?php echo (int)$pl['duration_months']; ?> mo</span>
                                        <?php if (empty($pl['is_active'])): ?>
                                            <span class="badge bg-secondary position-absolute top-0 end-0 m-2">Inactive</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body">
                                        <h3 class="h6 mb-2"><?php echo htmlspecialchars($pl['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                        <?php if (!empty($pl['description'])): ?>
                                            <p class="small text-muted mb-3"><?php echo htmlspecialchars((string)$pl['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                                        <?php else: ?>
                                            <p class="small text-muted mb-3 fst-italic">No description</p>
                                        <?php endif; ?>
                                        <div class="d-flex flex-wrap gap-2">
                                            <a href="plans.php?gym_id=<?php echo $gymId; ?>&edit=<?php echo (int)$pl['id']; ?>" class="btn btn-primary btn-sm">
                                                <i class="bi bi-pencil me-1"></i> Edit
                                            </a>
                                            <?php if (!empty($pl['is_active'])): ?>
                                                <form action="process_admin_plan.php" method="post" class="d-inline" onsubmit="return confirm('Deactivate this plan?');">
                                                    <input type="hidden" name="gym_id" value="<?php echo $gymId; ?>">
                                                    <input type="hidden" name="action" value="deactivate">
                                                    <input type="hidden" name="plan_id" value="<?php echo (int)$pl['id']; ?>">
                                                    <button type="submit" class="btn btn-outline-warning btn-sm">Deactivate</button>
                                                </form>
                                            <?php endif; ?>
                                            <form action="process_admin_plan.php" method="post" class="d-inline" onsubmit="return confirm('Permanently delete? Fails if members use this plan.');">
                                                <input type="hidden" name="gym_id" value="<?php echo $gymId; ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="plan_id" value="<?php echo (int)$pl['id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

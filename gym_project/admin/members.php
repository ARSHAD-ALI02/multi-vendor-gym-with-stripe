<?php
/**
 * Super Admin: full CRUD for members (gym picker + form + table).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_role('super_admin');

$title = 'Members — Super Admin';
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$editWarn = '';

$gymId = isset($_GET['gym_id']) ? (int)$_GET['gym_id'] : 0;
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$dbErr = null;

try {
    $pdo = get_pdo();
    $gyms = $pdo->query("
        SELECT g.id, g.name, g.city, v.approval_status
        FROM gyms g
        INNER JOIN vendors v ON v.id = g.vendor_id
        ORDER BY v.approval_status = 'approved' DESC, g.name ASC
    ")->fetchAll();

    if ($gymId <= 0 && count($gyms) > 0) {
        $gymId = (int)$gyms[0]['id'];
    }

    $list = [];
    $planOpts = [];
    $gymName = '';
    $editRow = null;

    if ($gymId > 0) {
        $gstmt = $pdo->prepare('SELECT g.name FROM gyms g WHERE g.id = ? LIMIT 1');
        $gstmt->execute([$gymId]);
        $grow = $gstmt->fetch();
        $gymName = (string)($grow['name'] ?? '');

        $pstmt = $pdo->prepare('
            SELECT id, name, price, is_active
            FROM membership_plans
            WHERE gym_id = ?
            ORDER BY is_active DESC, name ASC
        ');
        $pstmt->execute([$gymId]);
        $planOpts = $pstmt->fetchAll();

        $stmt = $pdo->prepare("
            SELECT m.*, mp.name AS plan_name
            FROM members m
            INNER JOIN membership_plans mp ON mp.id = m.membership_plan_id
            WHERE m.gym_id = ?
            ORDER BY m.joined_at DESC
        ");
        $stmt->execute([$gymId]);
        $list = $stmt->fetchAll();

        if ($editId > 0) {
            $estmt = $pdo->prepare('
                SELECT m.*, mp.name AS plan_name
                FROM members m
                INNER JOIN membership_plans mp ON mp.id = m.membership_plan_id
                WHERE m.id = ? AND m.gym_id = ?
                LIMIT 1
            ');
            $estmt->execute([$editId, $gymId]);
            $editRow = $estmt->fetch() ?: null;
            if ($editRow === null) {
                $editWarn = 'Member not found for this gym.';
            }
        }
    }
} catch (Throwable $e) {
    $gyms = [];
    $list = [];
    $planOpts = [];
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
            <h1 class="h3 mb-1">Members</h1>
            <p class="text-muted small mb-0">Create, edit, or remove members for any gym.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <label class="text-muted small mb-0 text-uppercase" style="letter-spacing:1px;">Gym</label>
            <select class="form-select form-select-sm" style="min-width:220px;" id="gymPicker" onchange="location='members.php?gym_id='+this.value">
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
    <?php elseif (empty($planOpts) && !$isEdit): ?>
        <div class="card shadow-sm"><div class="card-body text-muted">This gym has no membership plans yet. Add a plan first.</div></div>
    <?php else: ?>

        <div class="row g-4 mb-4">
            <div class="col-lg-5">
                <div class="card shadow-sm h-100">
                    <div class="card-header d-flex align-items-center gap-2">
                        <i class="bi bi-<?php echo $isEdit ? 'pencil-square' : 'person-plus-fill'; ?>"></i>
                        <?php echo $isEdit ? 'Edit member' : 'Add member'; ?>
                    </div>
                    <div class="card-body">
                        <?php if ($isEdit): ?>
                            <a href="members.php?gym_id=<?php echo $gymId; ?>" class="btn btn-sm btn-outline-secondary mb-3">Cancel edit</a>
                        <?php endif; ?>
                        <?php if (empty($planOpts)): ?>
                            <p class="text-muted small mb-0">Add at least one plan for this gym to create members.</p>
                        <?php else: ?>
                            <form action="process_admin_member.php" method="post" enctype="multipart/form-data" class="row g-3">
                                <input type="hidden" name="gym_id" value="<?php echo $gymId; ?>">
                                <input type="hidden" name="action" value="<?php echo $isEdit ? 'update' : 'add'; ?>">
                                <?php if ($isEdit): ?>
                                    <input type="hidden" name="member_id" value="<?php echo (int)$editRow['id']; ?>">
                                <?php endif; ?>

                                <div class="col-12">
                                    <label class="form-label">Membership plan</label>
                                    <select name="plan_id" class="form-select" required>
                                        <?php foreach ($planOpts as $o): ?>
                                            <option value="<?php echo (int)$o['id']; ?>"
                                                <?php
                                                $selId = $isEdit ? (int)$editRow['membership_plan_id'] : (int)$planOpts[0]['id'];
                                                echo (int)$o['id'] === $selId ? 'selected' : '';
                                                ?>>
                                                <?php echo htmlspecialchars($o['name'], ENT_QUOTES, 'UTF-8'); ?>
                                                — <?php echo number_format((float)$o['price'], 2); ?>
                                                <?php if (!(int)$o['is_active']): ?> (inactive)<?php endif; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Full name</label>
                                    <input type="text" name="full_name" class="form-control" required maxlength="150"
                                        value="<?php echo $isEdit ? htmlspecialchars((string)$editRow['full_name'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" required maxlength="255"
                                        value="<?php echo $isEdit ? htmlspecialchars((string)$editRow['email'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="phone" class="form-control" maxlength="40"
                                        value="<?php echo $isEdit ? htmlspecialchars((string)($editRow['phone'] ?? ''), ENT_QUOTES, 'UTF-8') : ''; ?>">
                                </div>

                                <?php if ($isEdit): ?>
                                    <?php
                                    $edStart = (string)($editRow['membership_start'] ?? '');
                                    if ($edStart === '' || $edStart === '0000-00-00') {
                                        $edStart = date('Y-m-d');
                                    }
                                    $edEnd = (string)($editRow['membership_end'] ?? '');
                                    if ($edEnd === '' || $edEnd === '0000-00-00') {
                                        $edEnd = date('Y-m-d', strtotime($edStart . ' +1 month'));
                                    }
                                    ?>
                                    <div class="col-md-6">
                                        <label class="form-label">Membership start</label>
                                        <input type="date" name="membership_start" class="form-control" required value="<?php echo htmlspecialchars($edStart, ENT_QUOTES, 'UTF-8'); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Membership end</label>
                                        <input type="date" name="membership_end" class="form-control" required value="<?php echo htmlspecialchars($edEnd, ENT_QUOTES, 'UTF-8'); ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Status</label>
                                        <select name="status" class="form-select">
                                            <?php foreach (['active', 'expired', 'cancelled'] as $st): ?>
                                                <option value="<?php echo $st; ?>" <?php echo strtolower((string)$editRow['status']) === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Paid via Stripe (read-only)</label>
                                        <p class="mb-0 fw-semibold"><?php echo number_format((float)$editRow['amount_paid'], 2); ?></p>
                                        <div class="form-text text-muted">Updated when the member completes Stripe checkout.</div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">New password</label>
                                        <input type="password" name="password" class="form-control" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep current">
                                        <div class="form-text text-muted">Optional. Min 8 characters if set.</div>
                                    </div>
                                <?php else: ?>
                                    <div class="col-12">
                                        <label class="form-label">Password</label>
                                        <input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Membership start</label>
                                        <input type="date" name="membership_start" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                                        <div class="form-text text-muted">End date follows plan duration; Stripe payment extends membership.</div>
                                    </div>
                                <?php endif; ?>

                                <div class="col-12">
                                    <label class="form-label">Photo file</label>
                                    <input type="file" name="member_photo" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp,image/gif">
                                    <div class="form-text text-muted">Max 2MB. <?php echo $isEdit ? 'Leave empty to keep current unless URL below is set.' : ''; ?></div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Or photo URL</label>
                                    <input type="url" name="photo_url" class="form-control form-control-sm" placeholder="https://..."
                                        value="<?php
                                            if (!$isEdit) {
                                                echo '';
                                            } else {
                                                $pu = (string)($editRow['photo_url'] ?? '');
                                                echo ($pu !== '' && preg_match('#^https?://#i', $pu) === 1) ? htmlspecialchars($pu, ENT_QUOTES, 'UTF-8') : '';
                                            }
                                        ?>">
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="bi bi-check2-circle me-1"></i> <?php echo $isEdit ? 'Save changes' : 'Add member'; ?>
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="mb-3">
                    <h2 class="h5 mb-1" style="font-family:var(--font-display);letter-spacing:2px;color:var(--main-color);">Roster</h2>
                    <p class="text-muted small mb-0"><?php echo htmlspecialchars($gymName, ENT_QUOTES, 'UTF-8'); ?> — <?php echo count($list); ?> member(s)</p>
                </div>
                <?php if (empty($list)): ?>
                    <div class="text-center py-5 rounded-3" style="border:1px dashed rgba(69,255,202,0.25);background:rgba(69,255,202,0.03);">
                        <i class="bi bi-people display-4 d-block mb-2" style="color:rgba(69,255,202,0.35);"></i>
                        <p class="text-muted mb-0">No members yet for this gym.</p>
                    </div>
                <?php else: ?>
                    <div class="card shadow-sm panel-members-card">
                        <div class="card-header py-2">All members</div>
                        <div class="table-responsive">
                            <table class="table mb-0 align-middle table-sm panel-members-table">
                                <thead>
                                    <tr>
                                        <th class="border-0" style="width:56px;" scope="col"></th>
                                        <th class="border-0" scope="col">Name</th>
                                        <th class="border-0" scope="col">Email</th>
                                        <th class="border-0" scope="col">Plan</th>
                                        <th class="border-0" scope="col">Paid (Stripe)</th>
                                        <th class="border-0" scope="col">Period</th>
                                        <th class="border-0" scope="col">Status</th>
                                        <th class="border-0 text-end" scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($list as $m): ?>
                                        <?php
                                        $st = strtolower((string)($m['status'] ?? ''));
                                        $badgeClass = $st === 'active' ? 'badge rounded-pill badge-status-active' : 'badge rounded-pill badge-status-other';
                                        ?>
                                        <tr>
                                            <td>
                                                <?php $ph = trim((string)($m['photo_url'] ?? '')); ?>
                                                <?php if ($ph !== ''): ?>
                                                    <span class="d-inline-flex">
                                                        <img src="../<?php echo htmlspecialchars($ph, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="member-avatar-thumb" width="44" height="44" onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');">
                                                        <span class="member-avatar-placeholder d-none" aria-hidden="true"><i class="bi bi-person"></i></span>
                                                    </span>
                                                <?php else: ?>
                                                    <div class="member-avatar-placeholder" aria-hidden="true"><i class="bi bi-person"></i></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="fw-semibold text-white"><?php echo htmlspecialchars($m['full_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td class="col-email"><?php echo htmlspecialchars($m['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($m['plan_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td class="col-paid"><?php echo number_format((float)$m['amount_paid'], 2); ?></td>
                                            <td class="col-period"><?php echo htmlspecialchars((string)($m['membership_start'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?> → <?php echo htmlspecialchars((string)($m['membership_end'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><span class="<?php echo $badgeClass; ?>"><?php echo htmlspecialchars($m['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                            <td class="text-end text-nowrap">
                                                <a href="members.php?gym_id=<?php echo $gymId; ?>&edit=<?php echo (int)$m['id']; ?>" class="btn btn-primary btn-sm me-1"><i class="bi bi-pencil"></i></a>
                                                <form action="process_admin_member.php" method="post" class="d-inline" onsubmit="return confirm('Delete this member? This cannot be undone.');">
                                                    <input type="hidden" name="gym_id" value="<?php echo $gymId; ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="member_id" value="<?php echo (int)$m['id']; ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

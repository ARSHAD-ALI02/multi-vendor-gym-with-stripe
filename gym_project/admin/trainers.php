<?php
/**
 * Super Admin: full CRUD for trainers (select gym, card grid + form).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_role('super_admin');

$title = 'Trainers — Super Admin';
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$editWarn = '';

$gymId = isset($_GET['gym_id']) ? (int)$_GET['gym_id'] : 0;
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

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

    $trainers = [];
    $gymName = '';
    $editRow = null;

    if ($gymId > 0) {
        $gstmt = $pdo->prepare('SELECT g.name FROM gyms g WHERE g.id = ? LIMIT 1');
        $gstmt->execute([$gymId]);
        $grow = $gstmt->fetch();
        $gymName = (string)($grow['name'] ?? '');

        $tstmt = $pdo->prepare('SELECT * FROM trainers WHERE gym_id = ? ORDER BY full_name ASC');
        $tstmt->execute([$gymId]);
        $trainers = $tstmt->fetchAll();

        if ($editId > 0) {
            $estmt = $pdo->prepare('SELECT * FROM trainers WHERE id = ? AND gym_id = ? LIMIT 1');
            $estmt->execute([$editId, $gymId]);
            $editRow = $estmt->fetch() ?: null;
            if ($editRow === null) {
                $editWarn = 'Trainer not found for this gym.';
            }
        }
    }
} catch (Throwable $e) {
    $gyms = [];
    $trainers = [];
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
            <h1 class="h3 mb-1">Trainers</h1>
            <p class="text-muted small mb-0">Manage coaching staff for any gym on the platform.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <label class="text-muted small mb-0 text-uppercase" style="letter-spacing:1px;">Gym</label>
            <select class="form-select form-select-sm" style="min-width:220px;" id="gymPicker" onchange="location='trainers.php?gym_id='+this.value">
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
            <div class="col-lg-5">
                <div class="card shadow-sm trainer-form-card h-100">
                    <div class="card-header d-flex align-items-center gap-2">
                        <i class="bi bi-<?php echo $isEdit ? 'pencil-square' : 'person-plus-fill'; ?>"></i>
                        <?php echo $isEdit ? 'Edit trainer' : 'Add trainer'; ?>
                    </div>
                    <div class="card-body">
                        <?php if ($isEdit): ?>
                            <a href="trainers.php?gym_id=<?php echo $gymId; ?>" class="btn btn-sm btn-outline-secondary mb-3">Cancel edit</a>
                        <?php endif; ?>
                        <form action="process_admin_trainer.php" method="post" enctype="multipart/form-data" class="row g-3">
                            <input type="hidden" name="gym_id" value="<?php echo $gymId; ?>">
                            <input type="hidden" name="action" value="<?php echo $isEdit ? 'update' : 'add'; ?>">
                            <?php if ($isEdit): ?>
                                <input type="hidden" name="trainer_id" value="<?php echo (int)$editRow['id']; ?>">
                            <?php endif; ?>
                            <div class="col-12">
                                <label class="form-label">Full name</label>
                                <input type="text" name="full_name" class="form-control" required maxlength="150"
                                    value="<?php echo $isEdit ? htmlspecialchars((string)$editRow['full_name'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Specialty</label>
                                <input type="text" name="specialty" class="form-control" maxlength="150"
                                    value="<?php echo $isEdit ? htmlspecialchars((string)($editRow['specialty'] ?? ''), ENT_QUOTES, 'UTF-8') : ''; ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Bio</label>
                                <textarea name="bio" class="form-control" rows="3" placeholder="Short bio"><?php echo $isEdit ? htmlspecialchars((string)($editRow['bio'] ?? ''), ENT_QUOTES, 'UTF-8') : ''; ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Photo file</label>
                                <input type="file" name="trainer_photo" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp,image/gif">
                                <div class="form-text text-muted">Max 2MB. <?php echo $isEdit ? 'Leave empty to keep current image unless you set URL below.' : ''; ?></div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Or photo URL</label>
                                <input type="url" name="photo_url" class="form-control form-control-sm" placeholder="https://..."
                                    value="<?php
                                        $pu = (string)($editRow['photo_url'] ?? '');
                                        echo ($isEdit && $pu !== '' && preg_match('#^https?://#i', $pu) === 1) ? htmlspecialchars($pu, ENT_QUOTES, 'UTF-8') : '';
                                    ?>">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-check2-circle me-1"></i> <?php echo $isEdit ? 'Save changes' : 'Add trainer'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="trainer-roster-intro mb-3">
                    <h2 class="h5 mb-1" style="font-family:var(--font-display);letter-spacing:2px;color:var(--main-color);">Roster</h2>
                    <p class="text-muted small mb-0"><?php echo htmlspecialchars($gymName, ENT_QUOTES, 'UTF-8'); ?> — <?php echo count($trainers); ?> trainer(s)</p>
                </div>
                <?php if (empty($trainers)): ?>
                    <div class="empty-roster text-center py-5 rounded-3" style="border:1px dashed rgba(69,255,202,0.25);background:rgba(69,255,202,0.03);">
                        <i class="bi bi-people display-4 d-block mb-2" style="color:rgba(69,255,202,0.35);"></i>
                        <p class="text-muted mb-0">No trainers yet. Use the form to add the first one.</p>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($trainers as $t): ?>
                            <?php
                            $ph = trim((string)($t['photo_url'] ?? ''));
                            $img = $ph !== '' ? '../' . htmlspecialchars($ph, ENT_QUOTES, 'UTF-8') : '';
                            ?>
                            <div class="col-md-6">
                                <div class="card trainer-roster-card h-100 shadow-sm border-0">
                                    <div class="trainer-roster-card__img-wrap">
                                        <?php if ($img !== ''): ?>
                                            <img src="<?php echo $img; ?>" alt="" class="trainer-roster-card__img" onerror="this.parentElement.classList.add('trainer-roster-card__img--fallback')">
                                        <?php else: ?>
                                            <div class="trainer-roster-card__placeholder"><i class="bi bi-person-badge"></i></div>
                                        <?php endif; ?>
                                        <span class="trainer-roster-card__accent"></span>
                                    </div>
                                    <div class="card-body d-flex flex-column">
                                        <h3 class="h6 mb-1" style="font-family:var(--font-display);letter-spacing:1px;"><?php echo htmlspecialchars($t['full_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                        <?php if (!empty($t['specialty'])): ?>
                                            <p class="small text-success mb-2 mb-md-3" style="color:var(--main-color)!important;font-weight:600;"><?php echo htmlspecialchars((string)$t['specialty'], ENT_QUOTES, 'UTF-8'); ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($t['bio'])): ?>
                                            <p class="small text-muted flex-grow-1" style="line-height:1.5;"><?php
                                                $bio = (string)$t['bio'];
                                                if (strlen($bio) > 140) {
                                                    $bio = substr($bio, 0, 140) . '…';
                                                }
                                                echo htmlspecialchars($bio, ENT_QUOTES, 'UTF-8');
                                            ?></p>
                                        <?php else: ?>
                                            <div class="flex-grow-1"></div>
                                        <?php endif; ?>
                                        <div class="d-flex gap-2 mt-2">
                                            <a href="trainers.php?gym_id=<?php echo $gymId; ?>&edit=<?php echo (int)$t['id']; ?>" class="btn btn-primary btn-sm flex-fill">
                                                <i class="bi bi-pencil me-1"></i> Edit
                                            </a>
                                            <form action="process_admin_trainer.php" method="post" class="flex-fill" onsubmit="return confirm('Delete this trainer?');">
                                                <input type="hidden" name="gym_id" value="<?php echo $gymId; ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="trainer_id" value="<?php echo (int)$t['id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-trash me-1"></i> Delete</button>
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

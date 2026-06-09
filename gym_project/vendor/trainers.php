<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_role('vendor');

$gymId = (int)$_SESSION['gym_id'];
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$editWarn = '';

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editRow = null;
$gymName = '';

try {
    $pdo = get_pdo();
    $gstmt = $pdo->prepare('SELECT name FROM gyms WHERE id = ? LIMIT 1');
    $gstmt->execute([$gymId]);
    $grow = $gstmt->fetch();
    $gymName = (string)($grow['name'] ?? 'Your gym');

    $stmt = $pdo->prepare('SELECT * FROM trainers WHERE gym_id = ? ORDER BY full_name ASC');
    $stmt->execute([$gymId]);
    $list = $stmt->fetchAll();

    if ($editId > 0) {
        $estmt = $pdo->prepare('SELECT * FROM trainers WHERE id = ? AND gym_id = ? LIMIT 1');
        $estmt->execute([$editId, $gymId]);
        $editRow = $estmt->fetch() ?: null;
        if ($editRow === null) {
            $editWarn = 'Trainer not found.';
        }
    }
} catch (Throwable $e) {
    $list = [];
    $editRow = null;
    $gymName = '';
}

$isEdit = $editRow !== null;
$pageTitle = 'Trainers';
$panel_root = '..';
?><!DOCTYPE html>
<html lang="en">
<head>
<?php require dirname(__DIR__) . '/includes/panel_head.php'; ?>
</head>
<body class="panel-app">
<?php require __DIR__ . '/vendor_nav.php'; ?>
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Trainers</h1>
            <p class="text-muted small mb-0"><?php echo htmlspecialchars($gymName, ENT_QUOTES, 'UTF-8'); ?> — manage your coaching team</p>
        </div>
    </div>

    <?php if ($flash !== ''): ?><div class="alert alert-info"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <?php if ($editWarn !== ''): ?><div class="alert alert-danger"><?php echo htmlspecialchars($editWarn, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>

    <div class="row g-4 mb-2">
        <div class="col-lg-5">
            <div class="card shadow-sm trainer-form-card h-100">
                <div class="card-header d-flex align-items-center gap-2">
                    <i class="bi bi-<?php echo $isEdit ? 'pencil-square' : 'person-plus-fill'; ?>"></i>
                    <?php echo $isEdit ? 'Edit trainer' : 'Add trainer'; ?>
                </div>
                <div class="card-body">
                    <?php if ($isEdit): ?>
                        <a href="trainers.php" class="btn btn-sm btn-outline-secondary mb-3">Cancel edit</a>
                    <?php endif; ?>
                    <form action="process_trainer.php" method="post" enctype="multipart/form-data" class="row g-3">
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
                            <div class="form-text text-muted">Max 2MB. <?php echo $isEdit ? 'Leave empty to keep current unless you set URL below.' : ''; ?></div>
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
                <h2 class="h5 mb-1" style="font-family:var(--font-display);letter-spacing:2px;color:var(--main-color);">Your roster</h2>
                <p class="text-muted small mb-0"><?php echo count($list); ?> trainer(s)</p>
            </div>
            <?php if (empty($list)): ?>
                <div class="empty-roster text-center py-5 rounded-3" style="border:1px dashed rgba(69,255,202,0.25);background:rgba(69,255,202,0.03);">
                    <i class="bi bi-people display-4 d-block mb-2" style="color:rgba(69,255,202,0.35);"></i>
                    <p class="text-muted mb-0">No trainers yet. Add your first coach with the form.</p>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($list as $t): ?>
                        <?php
                        $ph = trim((string)($t['photo_url'] ?? ''));
                        $img = $ph !== '' ? '../' . htmlspecialchars($ph, ENT_QUOTES, 'UTF-8') : '';
                        ?>
                        <div class="col-md-6">
                            <div class="card trainer-roster-card h-100 shadow-sm border-0">
                                <div class="trainer-roster-card__img-wrap">
                                    <?php if ($img !== ''): ?>
                                        <img src="<?php echo $img; ?>" alt="" class="trainer-roster-card__img">
                                    <?php else: ?>
                                        <div class="trainer-roster-card__placeholder"><i class="bi bi-person-badge"></i></div>
                                    <?php endif; ?>
                                    <span class="trainer-roster-card__accent"></span>
                                </div>
                                <div class="card-body d-flex flex-column">
                                    <h3 class="h6 mb-1" style="font-family:var(--font-display);letter-spacing:1px;"><?php echo htmlspecialchars($t['full_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <?php if (!empty($t['specialty'])): ?>
                                        <p class="small mb-2 mb-md-3" style="color:var(--main-color)!important;font-weight:600;"><?php echo htmlspecialchars((string)$t['specialty'], ENT_QUOTES, 'UTF-8'); ?></p>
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
                                        <a href="trainers.php?edit=<?php echo (int)$t['id']; ?>" class="btn btn-primary btn-sm flex-fill">
                                            <i class="bi bi-pencil me-1"></i> Edit
                                        </a>
                                        <form action="process_trainer.php" method="post" class="flex-fill" onsubmit="return confirm('Remove this trainer?');">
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
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

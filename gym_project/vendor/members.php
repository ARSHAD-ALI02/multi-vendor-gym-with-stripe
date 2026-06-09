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
$dbErr = null;

try {
    $pdo = get_pdo();
    $trainersList = [];

    $gn = $pdo->prepare('SELECT name FROM gyms WHERE id = ? LIMIT 1');
    $gn->execute([$gymId]);
    $gymName = (string)($gn->fetch()['name'] ?? '');

    $planOpts = [];
    $editRow = null;

    if ($editId > 0) {
        $estmt = $pdo->prepare("
            SELECT m.*, mp.name AS plan_name, t.full_name AS trainer_name
            FROM members m
            INNER JOIN membership_plans mp ON mp.id = m.membership_plan_id
            LEFT JOIN trainers t ON t.id = m.selected_trainer_id
            WHERE m.id = ? AND m.gym_id = ?
            LIMIT 1
        ");
        $estmt->execute([$editId, $gymId]);
        $editRow = $estmt->fetch() ?: null;
        if ($editRow === null) {
            $editWarn = 'Member not found.';
        }
    }

    $isEdit = $editRow !== null;
    $currentPlanId = $isEdit ? (int)$editRow['membership_plan_id'] : 0;

    if ($isEdit) {
        $pstmt = $pdo->prepare('
            SELECT id, name, price, is_active
            FROM membership_plans
            WHERE gym_id = ? AND (is_active = 1 OR id = ?)
            ORDER BY is_active DESC, name ASC
        ');
        $pstmt->execute([$gymId, $currentPlanId]);
        $planOpts = $pstmt->fetchAll();
    } else {
        $pstmt = $pdo->prepare('SELECT id, name, price, is_active FROM membership_plans WHERE gym_id = ? AND is_active = 1 ORDER BY name ASC');
        $pstmt->execute([$gymId]);
        $planOpts = $pstmt->fetchAll();
    }

    $stmt = $pdo->prepare("
        SELECT m.*, mp.name AS plan_name, t.full_name AS trainer_display_name
        FROM members m
        INNER JOIN membership_plans mp ON mp.id = m.membership_plan_id
        LEFT JOIN trainers t ON t.id = m.selected_trainer_id AND t.gym_id = m.gym_id
        WHERE m.gym_id = ?
        ORDER BY m.joined_at DESC
    ");
    $stmt->execute([$gymId]);
    $list = $stmt->fetchAll();

    $tstmt = $pdo->prepare('SELECT id, full_name FROM trainers WHERE gym_id = ? ORDER BY full_name ASC');
    $tstmt->execute([$gymId]);
    $trainersList = $tstmt->fetchAll();
} catch (Throwable $e) {
    $planOpts = [];
    $list = [];
    $trainersList = [];
    $gymName = '';
    $editRow = null;
    $dbErr = $e->getMessage();
}

$isEdit = $editRow !== null;
$pageTitle = 'Members';
$panel_root = '..';
?><!DOCTYPE html>
<html lang="en">
<head>
<?php require dirname(__DIR__) . '/includes/panel_head.php'; ?>
</head>
<body class="panel-app">
<?php require __DIR__ . '/vendor_nav.php'; ?>
<div class="container py-4">
    <div class="mb-4">
        <h1 class="h3 mb-1">Members</h1>
        <p class="text-muted small mb-0"><?php echo htmlspecialchars($gymName, ENT_QUOTES, 'UTF-8'); ?> — add, edit, or remove members for your gym.</p>
    </div>

    <?php if ($dbErr !== null): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($dbErr, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if ($flash !== ''): ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if ($editWarn !== ''): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($editWarn, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <?php if (empty($planOpts) && !$isEdit): ?>
        <div class="card shadow-sm mb-4"><div class="card-body text-muted">Create an active membership plan first.</div></div>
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
                            <a href="members.php" class="btn btn-sm btn-outline-secondary mb-3">Cancel edit</a>
                        <?php endif; ?>
                        <?php if (empty($planOpts)): ?>
                            <p class="text-muted small mb-0">Add at least one active plan to manage members.</p>
                        <?php else: ?>
                            <form action="process_vendor_member.php" method="post" enctype="multipart/form-data" class="row g-3">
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
                                        <div class="form-text text-muted">This total updates when the member completes Stripe checkout.</div>
                                    </div>
                                    <?php
                                    $tid = isset($editRow['selected_trainer_id']) ? (int)$editRow['selected_trainer_id'] : 0;
                                    $tslot = trim((string)($editRow['booked_time_slot'] ?? ''));
                                    if ($tid > 0 || $tslot !== ''):
                                    ?>
                                    <div class="col-12">
                                        <label class="form-label">Trainer &amp; booking (read-only)</label>
                                        <p class="mb-0 small">
                                            <?php if ($tid > 0): ?>
                                                <strong>Trainer:</strong> <?php echo htmlspecialchars((string)($editRow['trainer_name'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?><br>
                                            <?php endif; ?>
                                            <?php if ($tslot !== ''): ?>
                                                <strong>Slot:</strong> <?php echo htmlspecialchars($tslot, ENT_QUOTES, 'UTF-8'); ?>
                                            <?php endif; ?>
                                        </p>
                                        <div class="form-text text-muted">Set when the member was added. To change, contact support or re-add booking in a future update.</div>
                                    </div>
                                    <?php endif; ?>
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
                                    <?php if (!empty($trainersList)): ?>
                                        <input type="hidden" name="gym_id" id="vendor_booking_gym_id" value="<?php echo (int)$gymId; ?>">
                                        <div class="col-12">
                                            <label for="vendor_selected_trainer_id" class="form-label">Select trainer</label>
                                            <select class="form-select" name="selected_trainer_id" id="vendor_selected_trainer_id" required>
                                                <option value="">— Choose a trainer —</option>
                                                <?php foreach ($trainersList as $tr): ?>
                                                    <option value="<?php echo (int)$tr['id']; ?>"><?php echo htmlspecialchars((string)$tr['full_name'], ENT_QUOTES, 'UTF-8'); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="form-text">Required while your gym has trainers. Add open slots under availability (see below) if the time list is empty.</div>
                                        </div>
                                        <div class="col-12">
                                            <label for="vendor_booked_availability_id" class="form-label">Select time</label>
                                            <select class="form-select" name="booked_availability_id" id="vendor_booked_availability_id" required disabled>
                                                <option value="">— Select a trainer first —</option>
                                            </select>
                                            <input type="hidden" name="booked_time_slot" id="vendor_booked_time_slot" value="">
                                            <div class="form-text text-muted small" id="vendor_slot_loading_hint" style="display:none;">Loading available times…</div>
                                        </div>
                                    <?php else: ?>
                                        <div class="col-12">
                                            <p class="text-muted small mb-0">No trainers in your gym yet. Add trainers first to enable trainer &amp; time booking for new members.</p>
                                        </div>
                                    <?php endif; ?>
                                    <div class="col-12">
                                        <label class="form-label">Membership start</label>
                                        <input type="date" name="membership_start" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                                        <div class="form-text text-muted">End date follows plan duration until the member pays via Stripe; successful payment extends the period.</div>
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
                    <p class="text-muted small mb-0"><?php echo count($list); ?> member(s)</p>
                </div>
                <?php if (empty($list)): ?>
                    <div class="text-center py-5 rounded-3" style="border:1px dashed rgba(69,255,202,0.25);background:rgba(69,255,202,0.03);">
                        <i class="bi bi-people display-4 d-block mb-2" style="color:rgba(69,255,202,0.35);"></i>
                        <p class="text-muted mb-0">No members yet.</p>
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
                                        <th class="border-0" scope="col">Trainer</th>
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
                                            <td class="small">
                                                <?php
                                                $tn = trim((string)($m['trainer_display_name'] ?? ''));
                                                echo $tn !== '' ? htmlspecialchars($tn, ENT_QUOTES, 'UTF-8') : '—';
                                                ?>
                                                <?php if (!empty($m['booked_time_slot'])): ?>
                                                    <br><span class="text-muted"><?php echo htmlspecialchars((string)$m['booked_time_slot'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="col-paid"><?php echo number_format((float)$m['amount_paid'], 2); ?></td>
                                            <td class="col-period"><?php echo htmlspecialchars((string)($m['membership_start'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?> → <?php echo htmlspecialchars((string)($m['membership_end'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><span class="<?php echo $badgeClass; ?>"><?php echo htmlspecialchars($m['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                            <td class="text-end text-nowrap">
                                                <a href="members.php?edit=<?php echo (int)$m['id']; ?>" class="btn btn-primary btn-sm me-1"><i class="bi bi-pencil"></i></a>
                                                <form action="process_vendor_member.php" method="post" class="d-inline" onsubmit="return confirm('Delete this member? This cannot be undone.');">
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
<?php if (!$isEdit && !empty($trainersList)): ?>
<script>
(function () {
  'use strict';
  var TIMES_URL = '../get_trainer_times.php';
  var trainerSelect = document.getElementById('vendor_selected_trainer_id');
  var timeSelect = document.getElementById('vendor_booked_availability_id');
  var gymInput = document.getElementById('vendor_booking_gym_id');
  var hiddenSlotLabel = document.getElementById('vendor_booked_time_slot');
  var loadingHint = document.getElementById('vendor_slot_loading_hint');
  if (!trainerSelect || !timeSelect || !gymInput || !hiddenSlotLabel) return;

  function resetTimeDropdown(message) {
    timeSelect.innerHTML = '';
    var opt = document.createElement('option');
    opt.value = '';
    opt.textContent = message || '— Select a trainer first —';
    timeSelect.appendChild(opt);
    timeSelect.disabled = true;
    hiddenSlotLabel.value = '';
  }
  function showLoading(show) {
    if (loadingHint) loadingHint.style.display = show ? 'block' : 'none';
  }
  trainerSelect.addEventListener('change', function () {
    var trainerId = trainerSelect.value;
    var gymId = gymInput.value;
    if (!trainerId || !gymId) {
      resetTimeDropdown('— Select a trainer first —');
      return;
    }
    timeSelect.disabled = true;
    resetTimeDropdown('Loading…');
    showLoading(true);
    var body = new URLSearchParams();
    body.set('trainer_id', trainerId);
    body.set('gym_id', gymId);
    fetch(TIMES_URL, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
      body: body.toString(),
      credentials: 'same-origin'
    })
      .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
      .then(function (result) {
        showLoading(false);
        var data = result.data;
        if (!result.ok || !data || data.ok !== true) {
          resetTimeDropdown((data && data.error) ? data.error : 'Could not load time slots.');
          return;
        }
        var slots = data.slots || [];
        timeSelect.innerHTML = '';
        if (slots.length === 0) {
          var empty = document.createElement('option');
          empty.value = '';
          empty.textContent = 'No open slots — add availability in the database';
          timeSelect.appendChild(empty);
          timeSelect.disabled = true;
          hiddenSlotLabel.value = '';
          return;
        }
        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = '— Choose a time —';
        timeSelect.appendChild(placeholder);
        slots.forEach(function (s) {
          var o = document.createElement('option');
          o.value = String(s.id);
          o.textContent = s.label;
          o.setAttribute('data-label', s.label);
          timeSelect.appendChild(o);
        });
        timeSelect.disabled = false;
        hiddenSlotLabel.value = '';
      })
      .catch(function () {
        showLoading(false);
        resetTimeDropdown('Network error — try again.');
      });
  });
  timeSelect.addEventListener('change', function () {
    var opt = timeSelect.options[timeSelect.selectedIndex];
    if (opt && opt.value && opt.getAttribute('data-label')) {
      hiddenSlotLabel.value = opt.getAttribute('data-label');
    } else {
      hiddenSlotLabel.value = '';
    }
  });
})();
</script>
<?php endif; ?>
</body>
</html>

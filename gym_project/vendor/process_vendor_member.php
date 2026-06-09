<?php
/**
 * Vendor: CRUD for members (session gym only).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/upload_image.php';

require_role('vendor');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: members.php');
    exit;
}

$gymId = (int)$_SESSION['gym_id'];
$action = trim((string)($_POST['action'] ?? 'add'));
if ($action === '') {
    $action = 'add';
}

$validStatus = ['active', 'expired', 'cancelled'];

function plan_active_for_gym(PDO $pdo, int $planId, int $gymId): ?array
{
    if ($planId <= 0) {
        return null;
    }
    $s = $pdo->prepare('SELECT id, price, duration_months FROM membership_plans WHERE id = ? AND gym_id = ? AND is_active = 1 LIMIT 1');
    $s->execute([$planId, $gymId]);
    $row = $s->fetch();

    return $row ?: null;
}

function plan_for_gym(PDO $pdo, int $planId, int $gymId): ?array
{
    if ($planId <= 0) {
        return null;
    }
    $s = $pdo->prepare('SELECT id, price, duration_months FROM membership_plans WHERE id = ? AND gym_id = ? LIMIT 1');
    $s->execute([$planId, $gymId]);
    $row = $s->fetch();

    return $row ?: null;
}

function redirect_vendor_members(?int $editId = null): void
{
    $q = 'members.php';
    if ($editId !== null && $editId > 0) {
        $q .= '?edit=' . $editId;
    }
    header('Location: ' . $q);
    exit;
}

try {
    $pdo = get_pdo();

    if ($action === 'delete') {
        $mid = (int)($_POST['member_id'] ?? 0);
        if ($mid <= 0) {
            $_SESSION['flash'] = 'Invalid member.';
            redirect_vendor_members();
        }
        $del = $pdo->prepare('DELETE FROM members WHERE id = ? AND gym_id = ?');
        $del->execute([$mid, $gymId]);
        $_SESSION['flash'] = $del->rowCount() > 0 ? 'Member removed.' : 'Member not found.';
        redirect_vendor_members();
    }

    if ($action === 'update') {
        $mid = (int)($_POST['member_id'] ?? 0);
        $planId = (int)($_POST['plan_id'] ?? 0);
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $photoUrlInput = trim((string)($_POST['photo_url'] ?? ''));
        $status = strtolower(trim((string)($_POST['status'] ?? 'active')));
        $startRaw = trim((string)($_POST['membership_start'] ?? ''));
        $endRaw = trim((string)($_POST['membership_end'] ?? ''));

        if ($mid <= 0 || $fullName === '' || $email === '') {
            $_SESSION['flash'] = 'Invalid update.';
            redirect_vendor_members($mid > 0 ? $mid : null);
        }
        if (!in_array($status, $validStatus, true)) {
            $_SESSION['flash'] = 'Invalid status.';
            redirect_vendor_members($mid);
        }

        $chk = $pdo->prepare('SELECT * FROM members WHERE id = ? AND gym_id = ? LIMIT 1');
        $chk->execute([$mid, $gymId]);
        $existing = $chk->fetch();
        if (!$existing) {
            $_SESSION['flash'] = 'Member not found.';
            redirect_vendor_members();
        }

        $plan = plan_for_gym($pdo, $planId, $gymId);
        if ($plan === null) {
            $_SESSION['flash'] = 'Choose a valid membership plan.';
            redirect_vendor_members($mid);
        }

        $dup = $pdo->prepare('SELECT id FROM members WHERE email = ? AND id != ? LIMIT 1');
        $dup->execute([$email, $mid]);
        if ($dup->fetch()) {
            $_SESSION['flash'] = 'That email is already used by another member.';
            redirect_vendor_members($mid);
        }

        $photo = (string)($existing['photo_url'] ?? '');
        $up = null;
        try {
            $up = save_uploaded_image(isset($_FILES['member_photo']) ? $_FILES['member_photo'] : null, 'members');
            if ($up !== null) {
                $photo = $up;
            }
        } catch (RuntimeException $e) {
            $_SESSION['flash'] = $e->getMessage();
            redirect_vendor_members($mid);
        }
        if ($up === null && $photoUrlInput !== '') {
            if (preg_match('#^https?://#i', $photoUrlInput) === 1 && !filter_var($photoUrlInput, FILTER_VALIDATE_URL)) {
                $_SESSION['flash'] = 'Invalid photo URL.';
                redirect_vendor_members($mid);
            }
            $photo = $photoUrlInput;
        }

        if ($startRaw === '' || $endRaw === '') {
            $_SESSION['flash'] = 'Membership start and end dates are required.';
            redirect_vendor_members($mid);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startRaw) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endRaw)) {
            $_SESSION['flash'] = 'Use valid YYYY-MM-DD dates.';
            redirect_vendor_members($mid);
        }

        $photoVal = $photo === '' ? null : $photo;

        if ($password !== '') {
            if (strlen($password) < 8) {
                $_SESSION['flash'] = 'New password must be at least 8 characters (or leave blank to keep current).';
                redirect_vendor_members($mid);
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare('
                UPDATE members SET membership_plan_id = ?, full_name = ?, email = ?, phone = ?, photo_url = ?, password_hash = ?,
                    membership_start = ?, membership_end = ?, status = ?
                WHERE id = ? AND gym_id = ?
            ')->execute([
                $planId,
                $fullName,
                $email,
                $phone === '' ? null : $phone,
                $photoVal,
                $hash,
                $startRaw,
                $endRaw,
                $status,
                $mid,
                $gymId,
            ]);
        } else {
            $pdo->prepare('
                UPDATE members SET membership_plan_id = ?, full_name = ?, email = ?, phone = ?, photo_url = ?,
                    membership_start = ?, membership_end = ?, status = ?
                WHERE id = ? AND gym_id = ?
            ')->execute([
                $planId,
                $fullName,
                $email,
                $phone === '' ? null : $phone,
                $photoVal,
                $startRaw,
                $endRaw,
                $status,
                $mid,
                $gymId,
            ]);
        }

        $_SESSION['flash'] = 'Member updated.';
        redirect_vendor_members();
    }

    if ($action === 'add') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $photoUrl = trim((string)($_POST['photo_url'] ?? ''));
        $startRaw = trim((string)($_POST['membership_start'] ?? ''));

        $tcountStmt = $pdo->prepare('SELECT COUNT(*) FROM trainers WHERE gym_id = ?');
        $tcountStmt->execute([$gymId]);
        $trainerCount = (int)$tcountStmt->fetchColumn();

        $selectedTrainerId = (int)($_POST['selected_trainer_id'] ?? 0);
        $bookedAvailabilityId = (int)($_POST['booked_availability_id'] ?? 0);
        $bookedTimeSlot = trim((string)($_POST['booked_time_slot'] ?? ''));

        if ($planId <= 0 || $fullName === '' || $email === '' || strlen($password) < 8) {
            $_SESSION['flash'] = 'Please complete the form (password min 8).';
            redirect_vendor_members();
        }

        if ($trainerCount > 0) {
            if ($selectedTrainerId <= 0 || $bookedAvailabilityId <= 0) {
                $_SESSION['flash'] = 'Choose a trainer and an available time slot.';
                redirect_vendor_members();
            }
            $tchk = $pdo->prepare('SELECT id FROM trainers WHERE id = ? AND gym_id = ? LIMIT 1');
            $tchk->execute([$selectedTrainerId, $gymId]);
            if (!$tchk->fetch()) {
                $_SESSION['flash'] = 'Invalid trainer for this gym.';
                redirect_vendor_members();
            }
            $slotChk = $pdo->prepare(
                'SELECT id FROM trainer_availability WHERE id = ? AND trainer_id = ? AND is_booked = 0 LIMIT 1'
            );
            $slotChk->execute([$bookedAvailabilityId, $selectedTrainerId]);
            if (!$slotChk->fetch()) {
                $_SESSION['flash'] = 'That time slot is no longer available. Pick another.';
                redirect_vendor_members();
            }
        } else {
            $selectedTrainerId = 0;
            $bookedAvailabilityId = 0;
            $bookedTimeSlot = '';
        }

        try {
            $up = save_uploaded_image(isset($_FILES['member_photo']) ? $_FILES['member_photo'] : null, 'members');
            if ($up !== null) {
                $photoUrl = $up;
            }
        } catch (RuntimeException $e) {
            $_SESSION['flash'] = $e->getMessage();
            redirect_vendor_members();
        }
        if ($photoUrl !== '' && preg_match('#^https?://#i', $photoUrl) === 1 && !filter_var($photoUrl, FILTER_VALIDATE_URL)) {
            $_SESSION['flash'] = 'Invalid photo URL.';
            redirect_vendor_members();
        }

        $plan = plan_active_for_gym($pdo, $planId, $gymId);
        if ($plan === null) {
            $_SESSION['flash'] = 'Invalid or inactive plan.';
            redirect_vendor_members();
        }

        $start = $startRaw !== '' ? $startRaw : date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            $_SESSION['flash'] = 'Invalid membership start date.';
            redirect_vendor_members();
        }
        $months = max(1, (int)$plan['duration_months']);
        $end = date('Y-m-d', strtotime($start . ' +' . $months . ' months'));

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $photoVal = $photoUrl === '' ? null : $photoUrl;

        $trainerIdVal = $trainerCount > 0 ? $selectedTrainerId : null;
        $slotLabelVal = ($trainerCount > 0 && $bookedTimeSlot !== '') ? $bookedTimeSlot : null;

        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare('
                INSERT INTO members (gym_id, membership_plan_id, selected_trainer_id, booked_time_slot, full_name, email, phone, photo_url, password_hash, amount_paid, membership_start, membership_end, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'active\')
            ');
            $ins->execute([
                $gymId,
                $planId,
                $trainerIdVal,
                $slotLabelVal,
                $fullName,
                $email,
                $phone === '' ? null : $phone,
                $photoVal,
                $hash,
                0.00,
                $start,
                $end,
            ]);

            if ($trainerCount > 0 && $bookedAvailabilityId > 0) {
                $mark = $pdo->prepare(
                    'UPDATE trainer_availability SET is_booked = 1 WHERE id = ? AND trainer_id = ? AND is_booked = 0'
                );
                $mark->execute([$bookedAvailabilityId, $selectedTrainerId]);
                if ($mark->rowCount() !== 1) {
                    throw new RuntimeException('slot_taken');
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            if ($e->getMessage() === 'slot_taken') {
                $_SESSION['flash'] = 'That time slot was just taken. Choose another.';
            } else {
                throw $e;
            }
            redirect_vendor_members();
        }

        $_SESSION['flash'] = 'Member added.';
        redirect_vendor_members();
    }
} catch (PDOException $e) {
    $sqlState = (string)($e->errorInfo[0] ?? '');
    $mysqlErr = (int)($e->errorInfo[1] ?? 0);
    if ($sqlState === '23000' || $mysqlErr === 1062) {
        $_SESSION['flash'] = 'Email already in use (members are unique by email).';
    } elseif (str_contains($e->getMessage(), 'photo_url')) {
        $_SESSION['flash'] = 'Run database_migration_member_photo.sql to add the photo_url column.';
    } else {
        $_SESSION['flash'] = 'Could not save member.';
    }
    $mid = (int)($_POST['member_id'] ?? 0);
    redirect_vendor_members(($action === 'update' && $mid > 0) ? $mid : null);
} catch (Throwable $e) {
    $_SESSION['flash'] = 'Operation failed.';
    redirect_vendor_members();
}

$_SESSION['flash'] = 'Unknown action.';
header('Location: members.php');
exit;

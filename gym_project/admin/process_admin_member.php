<?php
/**
 * Super Admin: CRUD for members (scoped by gym).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/upload_image.php';

require_role('super_admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: members.php');
    exit;
}

$action = (string)($_POST['action'] ?? '');
$gymId = (int)($_POST['gym_id'] ?? 0);

function gym_exists_member(PDO $pdo, int $gymId): bool
{
    if ($gymId <= 0) {
        return false;
    }
    $s = $pdo->prepare('SELECT 1 FROM gyms WHERE id = ? LIMIT 1');
    $s->execute([$gymId]);

    return (bool)$s->fetchColumn();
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

function redirect_members(int $gymId, ?int $editId = null): void
{
    if ($gymId <= 0) {
        header('Location: members.php');
        exit;
    }
    $q = 'members.php?gym_id=' . $gymId;
    if ($editId !== null && $editId > 0) {
        $q .= '&edit=' . $editId;
    }
    header('Location: ' . $q);
    exit;
}

$validStatus = ['active', 'expired', 'cancelled'];

try {
    $pdo = get_pdo();
    if (!gym_exists_member($pdo, $gymId)) {
        $_SESSION['flash'] = 'Invalid gym.';
        header('Location: members.php');
        exit;
    }

    if ($action === 'add') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $photoUrl = trim((string)($_POST['photo_url'] ?? ''));
        $startRaw = trim((string)($_POST['membership_start'] ?? ''));

        if ($fullName === '' || $email === '' || strlen($password) < 8) {
            $_SESSION['flash'] = 'Name, email, and password (min 8 characters) are required.';
            redirect_members($gymId);
        }

        $plan = plan_for_gym($pdo, $planId, $gymId);
        if ($plan === null) {
            $_SESSION['flash'] = 'Choose a valid membership plan for this gym.';
            redirect_members($gymId);
        }

        try {
            $up = save_uploaded_image(isset($_FILES['member_photo']) ? $_FILES['member_photo'] : null, 'members');
            if ($up !== null) {
                $photoUrl = $up;
            }
        } catch (RuntimeException $e) {
            $_SESSION['flash'] = $e->getMessage();
            redirect_members($gymId);
        }
        if ($photoUrl !== '' && preg_match('#^https?://#i', $photoUrl) === 1 && !filter_var($photoUrl, FILTER_VALIDATE_URL)) {
            $_SESSION['flash'] = 'Invalid photo URL.';
            redirect_members($gymId);
        }

        $start = $startRaw !== '' ? $startRaw : date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            $_SESSION['flash'] = 'Invalid membership start date.';
            redirect_members($gymId);
        }
        $months = max(1, (int)$plan['duration_months']);
        $end = date('Y-m-d', strtotime($start . ' +' . $months . ' months'));

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $photoVal = $photoUrl === '' ? null : $photoUrl;

        $ins = $pdo->prepare('
            INSERT INTO members (gym_id, membership_plan_id, full_name, email, phone, photo_url, password_hash, amount_paid, membership_start, membership_end, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'active\')
        ');
        $ins->execute([
            $gymId,
            $planId,
            $fullName,
            $email,
            $phone === '' ? null : $phone,
            $photoVal,
            $hash,
            0.00,
            $start,
            $end,
        ]);
        $_SESSION['flash'] = 'Member added.';
        redirect_members($gymId);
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
            redirect_members($gymId, $mid > 0 ? $mid : null);
        }
        if (!in_array($status, $validStatus, true)) {
            $_SESSION['flash'] = 'Invalid status.';
            redirect_members($gymId, $mid);
        }

        $chk = $pdo->prepare('SELECT * FROM members WHERE id = ? AND gym_id = ? LIMIT 1');
        $chk->execute([$mid, $gymId]);
        $existing = $chk->fetch();
        if (!$existing) {
            $_SESSION['flash'] = 'Member not found for this gym.';
            redirect_members($gymId);
        }

        $plan = plan_for_gym($pdo, $planId, $gymId);
        if ($plan === null) {
            $_SESSION['flash'] = 'Choose a valid membership plan for this gym.';
            redirect_members($gymId, $mid);
        }

        $dup = $pdo->prepare('SELECT id FROM members WHERE email = ? AND id != ? LIMIT 1');
        $dup->execute([$email, $mid]);
        if ($dup->fetch()) {
            $_SESSION['flash'] = 'That email is already used by another member.';
            redirect_members($gymId, $mid);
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
            redirect_members($gymId, $mid);
        }
        if ($up === null && $photoUrlInput !== '') {
            if (preg_match('#^https?://#i', $photoUrlInput) === 1 && !filter_var($photoUrlInput, FILTER_VALIDATE_URL)) {
                $_SESSION['flash'] = 'Invalid photo URL.';
                redirect_members($gymId, $mid);
            }
            $photo = $photoUrlInput;
        }

        if ($startRaw === '' || $endRaw === '') {
            $_SESSION['flash'] = 'Membership start and end dates are required.';
            redirect_members($gymId, $mid);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startRaw) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endRaw)) {
            $_SESSION['flash'] = 'Use valid YYYY-MM-DD dates.';
            redirect_members($gymId, $mid);
        }

        $photoVal = $photo === '' ? null : $photo;

        if ($password !== '') {
            if (strlen($password) < 8) {
                $_SESSION['flash'] = 'New password must be at least 8 characters (or leave blank to keep current).';
                redirect_members($gymId, $mid);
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
        redirect_members($gymId);
    }

    if ($action === 'delete') {
        $mid = (int)($_POST['member_id'] ?? 0);
        if ($mid <= 0) {
            $_SESSION['flash'] = 'Invalid member.';
            redirect_members($gymId);
        }
        $del = $pdo->prepare('DELETE FROM members WHERE id = ? AND gym_id = ?');
        $del->execute([$mid, $gymId]);
        if ($del->rowCount() === 0) {
            $_SESSION['flash'] = 'Member not found.';
        } else {
            $_SESSION['flash'] = 'Member removed.';
        }
        redirect_members($gymId);
    }
} catch (PDOException $e) {
    $sqlState = (string)($e->errorInfo[0] ?? '');
    $mysqlErr = (int)($e->errorInfo[1] ?? 0);
    if ($sqlState === '23000' || $mysqlErr === 1062) {
        $_SESSION['flash'] = 'Email already in use.';
    } else {
        $_SESSION['flash'] = 'Database error.';
    }
    $mid = (int)($_POST['member_id'] ?? 0);
    redirect_members($gymId, ($action === 'update' && $mid > 0) ? $mid : null);
} catch (Throwable $e) {
    $_SESSION['flash'] = 'Operation failed.';
    redirect_members($gymId);
}

$_SESSION['flash'] = 'Unknown action.';
header('Location: members.php');
exit;

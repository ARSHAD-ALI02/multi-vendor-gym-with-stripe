<?php
/**
 * Inserts member with hashed password; amount_paid stays 0 until Stripe checkout completes (webhook).
 */
declare(strict_types=1);

require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/upload_image.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$gymId = (int)($_POST['gym_id'] ?? 0);
$planId = (int)($_POST['plan_id'] ?? 0);
$fullName = trim((string)($_POST['full_name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$cnic = trim((string)($_POST['cnic'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$photoUrl = trim((string)($_POST['photo_url'] ?? ''));

if ($gymId <= 0 || $planId <= 0 || $fullName === '' || $email === '' || $cnic === '' || strlen($password) < 8) {
    $_SESSION['flash'] = 'Invalid submission.';
    header('Location: member_register.php?gym_id=' . $gymId . '&plan_id=' . $planId);
    exit;
}

$cnicNormalized = preg_replace('/\D/', '', $cnic);
if (!preg_match('/^[0-9]{13}$/', $cnicNormalized)) {
    $_SESSION['flash'] = 'Enter a valid CNIC (13 digits).';
    header('Location: member_register.php?gym_id=' . $gymId . '&plan_id=' . $planId);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['flash'] = 'Invalid email.';
    header('Location: member_register.php?gym_id=' . $gymId . '&plan_id=' . $planId);
    exit;
}

try {
    try {
        $up = save_uploaded_image(isset($_FILES['member_photo']) ? $_FILES['member_photo'] : null, 'members');
        if ($up !== null) {
            $photoUrl = $up;
        }
    } catch (RuntimeException $e) {
        $_SESSION['flash'] = $e->getMessage();
        header('Location: member_register.php?gym_id=' . $gymId . '&plan_id=' . $planId);
        exit;
    }
    if ($photoUrl !== '' && preg_match('#^https?://#i', $photoUrl) === 1 && !filter_var($photoUrl, FILTER_VALIDATE_URL)) {
        $_SESSION['flash'] = 'Invalid photo URL.';
        header('Location: member_register.php?gym_id=' . $gymId . '&plan_id=' . $planId);
        exit;
    }

    $pdo = get_pdo();

    $chk = $pdo->prepare("
        SELECT mp.id, mp.price, mp.duration_months
        FROM membership_plans mp
        INNER JOIN gyms g ON g.id = mp.gym_id
        INNER JOIN vendors v ON v.id = g.vendor_id
        WHERE mp.id = ? AND mp.gym_id = ? AND v.approval_status = 'approved' AND g.is_active = 1 AND mp.is_active = 1
        LIMIT 1
    ");
    $chk->execute([$planId, $gymId]);
    $plan = $chk->fetch();
    if (!$plan) {
        $_SESSION['flash'] = 'Plan or gym is not valid.';
        header('Location: index.php');
        exit;
    }

    $start = date('Y-m-d');
    $months = max(1, (int)$plan['duration_months']);
    $end = date('Y-m-d', strtotime($start . ' +' . $months . ' months'));

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $photoVal = $photoUrl === '' ? null : $photoUrl;

    $ins = $pdo->prepare('
        INSERT INTO members (gym_id, membership_plan_id, full_name, email, cnic, phone, photo_url, password_hash, amount_paid, membership_start, membership_end, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'active\')
    ');
    $ins->execute([
        $gymId,
        $planId,
        $fullName,
        $email,
        $cnicNormalized,
        $phone === '' ? null : $phone,
        $photoVal,
        $hash,
        0.00,
        $start,
        $end,
    ]);

    $_SESSION['flash'] = 'Account created. Please sign in as a member.';
    header('Location: login.php');
    exit;
} catch (PDOException $e) {
    if ((int)$e->getCode() === 23000) {
        $_SESSION['flash'] = 'This email is already registered.';
    } elseif (strpos($e->getMessage(), 'photo_url') !== false) {
        $_SESSION['flash'] = 'Ask the host to run database_migration_member_photo.sql for profile photos.';
    } else {
        $_SESSION['flash'] = 'Could not register. Try again.';
    }
    header('Location: member_register.php?gym_id=' . $gymId . '&plan_id=' . $planId);
    exit;
}

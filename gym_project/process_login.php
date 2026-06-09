<?php
/**
 * Authenticates Member, Vendor, or Super Admin based on login_as (prepared statements).
 */
declare(strict_types=1);

require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$loginAs = $_POST['login_as'] ?? '';
$email = trim((string)($_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');

if ($email === '' || $password === '' || !in_array($loginAs, ['member', 'vendor', 'super_admin'], true)) {
    $_SESSION['flash'] = 'Please fill all fields.';
    header('Location: login.php');
    exit;
}

try {
    $pdo = get_pdo();

    if ($loginAs === 'super_admin') {
        $stmt = $pdo->prepare('SELECT id, email, password_hash, full_name FROM super_admins WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        if ($row && password_verify($password, $row['password_hash'])) {
            $_SESSION['role'] = 'super_admin';
            $_SESSION['admin_id'] = (int)$row['id'];
            $_SESSION['display_name'] = $row['full_name'];
            header('Location: admin/dashboard.php');
            exit;
        }
    } elseif ($loginAs === 'vendor') {
        $stmt = $pdo->prepare('SELECT id, email, password_hash, full_name, approval_status FROM vendors WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        if ($row && password_verify($password, $row['password_hash'])) {
            if ($row['approval_status'] !== 'approved') {
                $_SESSION['flash'] = 'Your vendor account is pending approval or was rejected.';
                header('Location: login.php');
                exit;
            }
            $g = $pdo->prepare('SELECT id FROM gyms WHERE vendor_id = ? LIMIT 1');
            $g->execute([(int)$row['id']]);
            $gym = $g->fetch();
            if (!$gym) {
                $_SESSION['flash'] = 'No gym record found for this vendor. Contact support.';
                header('Location: login.php');
                exit;
            }
            $_SESSION['role'] = 'vendor';
            $_SESSION['vendor_id'] = (int)$row['id'];
            $_SESSION['gym_id'] = (int)$gym['id'];
            $_SESSION['display_name'] = $row['full_name'];
            header('Location: vendor/dashboard.php');
            exit;
        }
    } else {
        $stmt = $pdo->prepare('SELECT id, email, password_hash, full_name, gym_id FROM members WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        if ($row && password_verify($password, $row['password_hash'])) {
            $_SESSION['role'] = 'member';
            $_SESSION['member_id'] = (int)$row['id'];
            $_SESSION['gym_id'] = (int)$row['gym_id'];
            $_SESSION['display_name'] = $row['full_name'];
            header('Location: member/dashboard.php');
            exit;
        }
    }
} catch (Throwable $e) {
    // Usually: database missing, wrong DB_NAME, or MySQL not running
    error_log('process_login: ' . $e->getMessage());
    $_SESSION['flash'] = 'Cannot reach the database. Create/import multi_vendor_gym (see database.sql) and check db_connection.php. For broken admin passwords, run fix_super_admin_passwords.sql once.';
    header('Location: login.php');
    exit;
}

$_SESSION['flash'] = 'Invalid email or password for the selected role.';
header('Location: login.php');
exit;

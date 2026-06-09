<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_role('vendor');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: plans.php');
    exit;
}

$gymId = (int)$_SESSION['gym_id'];
$action = $_POST['action'] ?? '';

function redirect_plans_vendor(?int $editId = null): void
{
    $q = 'plans.php';
    if ($editId !== null && $editId > 0) {
        $q .= '?edit=' . $editId;
    }
    header('Location: ' . $q);
    exit;
}

try {
    $pdo = get_pdo();
    if ($action === 'add') {
        $name = trim((string)($_POST['name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $price = (float)($_POST['price'] ?? 0);
        $months = (int)($_POST['duration_months'] ?? 1);
        if ($name === '' || $months < 1) {
            $_SESSION['flash'] = 'Plan name and duration are required.';
            redirect_plans_vendor();
        }
        $pdo->prepare('INSERT INTO membership_plans (gym_id, name, description, price, duration_months, is_active) VALUES (?,?,?,?,?,1)')
            ->execute([$gymId, $name, $desc === '' ? null : $desc, $price, $months]);
        $_SESSION['flash'] = 'Plan created.';
    } elseif ($action === 'update') {
        $pid = (int)($_POST['plan_id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $price = (float)($_POST['price'] ?? 0);
        $months = (int)($_POST['duration_months'] ?? 1);
        $active = isset($_POST['is_active']) && (string)$_POST['is_active'] === '1' ? 1 : 0;
        if ($pid <= 0 || $name === '' || $months < 1) {
            $_SESSION['flash'] = 'Invalid plan data.';
            redirect_plans_vendor($pid > 0 ? $pid : null);
        }
        $chk = $pdo->prepare('SELECT id FROM membership_plans WHERE id = ? AND gym_id = ? LIMIT 1');
        $chk->execute([$pid, $gymId]);
        if (!$chk->fetch()) {
            $_SESSION['flash'] = 'Plan not found.';
            redirect_plans_vendor();
        }
        $pdo->prepare('UPDATE membership_plans SET name = ?, description = ?, price = ?, duration_months = ?, is_active = ? WHERE id = ? AND gym_id = ?')
            ->execute([$name, $desc === '' ? null : $desc, $price, $months, $active, $pid, $gymId]);
        $_SESSION['flash'] = 'Plan updated.';
    } elseif ($action === 'deactivate') {
        $pid = (int)($_POST['plan_id'] ?? 0);
        if ($pid > 0) {
            $pdo->prepare('UPDATE membership_plans SET is_active = 0 WHERE id = ? AND gym_id = ?')->execute([$pid, $gymId]);
            $_SESSION['flash'] = 'Plan deactivated.';
        }
    } elseif ($action === 'delete') {
        $pid = (int)($_POST['plan_id'] ?? 0);
        if ($pid <= 0) {
            redirect_plans_vendor();
        }
        try {
            $pdo->prepare('DELETE FROM membership_plans WHERE id = ? AND gym_id = ?')->execute([$pid, $gymId]);
            $_SESSION['flash'] = 'Plan deleted.';
        } catch (PDOException $e) {
            if ((int)$e->getCode() === 23000 || str_contains($e->getMessage(), 'foreign')) {
                $_SESSION['flash'] = 'Cannot delete: members use this plan. Deactivate it instead.';
            } else {
                $_SESSION['flash'] = 'Delete failed.';
            }
        }
    } else {
        $_SESSION['flash'] = 'Unknown action.';
    }
} catch (Throwable $e) {
    $_SESSION['flash'] = 'Could not update plans.';
}

header('Location: plans.php');
exit;

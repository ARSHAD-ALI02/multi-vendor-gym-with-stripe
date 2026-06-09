<?php
/**
 * Super Admin: CRUD handlers for membership plans (any gym).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_role('super_admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: plans.php');
    exit;
}

$action = $_POST['action'] ?? '';
$gymId = (int)($_POST['gym_id'] ?? 0);

function gym_exists_plan(PDO $pdo, int $gymId): bool
{
    if ($gymId <= 0) {
        return false;
    }
    $s = $pdo->prepare('SELECT 1 FROM gyms WHERE id = ? LIMIT 1');
    $s->execute([$gymId]);

    return (bool)$s->fetchColumn();
}

function redirect_plans(int $gymId, ?int $editId = null): void
{
    if ($gymId <= 0) {
        header('Location: plans.php');
        exit;
    }
    $q = 'plans.php?gym_id=' . $gymId;
    if ($editId !== null) {
        $q .= '&edit=' . $editId;
    }
    header('Location: ' . $q);
    exit;
}

try {
    $pdo = get_pdo();
    if (!gym_exists_plan($pdo, $gymId)) {
        $_SESSION['flash'] = 'Invalid gym.';
        header('Location: plans.php');
        exit;
    }

    if ($action === 'add') {
        $name = trim((string)($_POST['name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $price = (float)($_POST['price'] ?? 0);
        $months = (int)($_POST['duration_months'] ?? 1);
        if ($name === '' || $months < 1) {
            $_SESSION['flash'] = 'Plan name and duration are required.';
            redirect_plans($gymId);
        }
        $pdo->prepare('INSERT INTO membership_plans (gym_id, name, description, price, duration_months, is_active) VALUES (?,?,?,?,?,1)')
            ->execute([$gymId, $name, $desc === '' ? null : $desc, $price, $months]);
        $_SESSION['flash'] = 'Membership plan created.';
        redirect_plans($gymId);
    }

    if ($action === 'update') {
        $pid = (int)($_POST['plan_id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $price = (float)($_POST['price'] ?? 0);
        $months = (int)($_POST['duration_months'] ?? 1);
        $active = isset($_POST['is_active']) && (string)$_POST['is_active'] === '1' ? 1 : 0;
        if ($pid <= 0 || $name === '' || $months < 1) {
            $_SESSION['flash'] = 'Invalid plan data.';
            redirect_plans($gymId, $pid > 0 ? $pid : null);
        }
        $chk = $pdo->prepare('SELECT id FROM membership_plans WHERE id = ? AND gym_id = ? LIMIT 1');
        $chk->execute([$pid, $gymId]);
        if (!$chk->fetch()) {
            $_SESSION['flash'] = 'Plan not found.';
            redirect_plans($gymId);
        }
        $pdo->prepare('UPDATE membership_plans SET name = ?, description = ?, price = ?, duration_months = ?, is_active = ? WHERE id = ? AND gym_id = ?')
            ->execute([$name, $desc === '' ? null : $desc, $price, $months, $active, $pid, $gymId]);
        $_SESSION['flash'] = 'Plan updated.';
        redirect_plans($gymId);
    }

    if ($action === 'deactivate') {
        $pid = (int)($_POST['plan_id'] ?? 0);
        if ($pid <= 0) {
            redirect_plans($gymId);
        }
        $pdo->prepare('UPDATE membership_plans SET is_active = 0 WHERE id = ? AND gym_id = ?')->execute([$pid, $gymId]);
        $_SESSION['flash'] = 'Plan deactivated (hidden from new sign-ups).';
        redirect_plans($gymId);
    }

    if ($action === 'delete') {
        $pid = (int)($_POST['plan_id'] ?? 0);
        if ($pid <= 0) {
            redirect_plans($gymId);
        }
        try {
            $pdo->prepare('DELETE FROM membership_plans WHERE id = ? AND gym_id = ?')->execute([$pid, $gymId]);
            $_SESSION['flash'] = 'Plan deleted.';
        } catch (PDOException $e) {
            if ((int)$e->getCode() === 23000 || str_contains($e->getMessage(), 'foreign')) {
                $_SESSION['flash'] = 'Cannot delete: members are linked to this plan. Deactivate it instead.';
            } else {
                $_SESSION['flash'] = 'Delete failed.';
            }
        }
        redirect_plans($gymId);
    }
} catch (Throwable $e) {
    $_SESSION['flash'] = 'Operation failed.';
    if ($gymId > 0) {
        redirect_plans($gymId);
    }
    header('Location: plans.php');
    exit;
}

$_SESSION['flash'] = 'Unknown action.';
header('Location: plans.php');
exit;

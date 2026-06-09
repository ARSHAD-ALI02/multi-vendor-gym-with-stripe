<?php
/**
 * Super Admin: CRUD handlers for trainers (any gym).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/upload_image.php';

require_role('super_admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: trainers.php');
    exit;
}

$action = $_POST['action'] ?? '';
$gymId = (int)($_POST['gym_id'] ?? 0);

function gym_exists(PDO $pdo, int $gymId): bool
{
    if ($gymId <= 0) {
        return false;
    }
    $s = $pdo->prepare('SELECT 1 FROM gyms WHERE id = ? LIMIT 1');
    $s->execute([$gymId]);

    return (bool)$s->fetchColumn();
}

function redirect_trainers(int $gymId, ?int $editId = null): void
{
    if ($gymId <= 0) {
        header('Location: trainers.php');
        exit;
    }
    $q = 'trainers.php?gym_id=' . $gymId;
    if ($editId !== null) {
        $q .= '&edit=' . $editId;
    }
    header('Location: ' . $q);
    exit;
}

try {
    $pdo = get_pdo();
    if (!gym_exists($pdo, $gymId)) {
        $_SESSION['flash'] = 'Invalid gym.';
        header('Location: trainers.php');
        exit;
    }

    if ($action === 'add') {
        $name = trim((string)($_POST['full_name'] ?? ''));
        $spec = trim((string)($_POST['specialty'] ?? ''));
        $bio = trim((string)($_POST['bio'] ?? ''));
        $photo = trim((string)($_POST['photo_url'] ?? ''));
        if ($name === '') {
            $_SESSION['flash'] = 'Trainer name is required.';
            redirect_trainers($gymId);
        }
        try {
            $up = save_uploaded_image(isset($_FILES['trainer_photo']) ? $_FILES['trainer_photo'] : null, 'trainers');
            if ($up !== null) {
                $photo = $up;
            }
        } catch (RuntimeException $e) {
            $_SESSION['flash'] = $e->getMessage();
            redirect_trainers($gymId);
        }
        if ($photo !== '' && preg_match('#^https?://#i', $photo) === 1 && !filter_var($photo, FILTER_VALIDATE_URL)) {
            $_SESSION['flash'] = 'Invalid photo URL.';
            redirect_trainers($gymId);
        }
        $pdo->prepare('INSERT INTO trainers (gym_id, full_name, specialty, bio, photo_url) VALUES (?,?,?,?,?)')
            ->execute([$gymId, $name, $spec === '' ? null : $spec, $bio === '' ? null : $bio, $photo === '' ? null : $photo]);
        $_SESSION['flash'] = 'Trainer added successfully.';
        redirect_trainers($gymId);
    }

    if ($action === 'update') {
        $tid = (int)($_POST['trainer_id'] ?? 0);
        $name = trim((string)($_POST['full_name'] ?? ''));
        $spec = trim((string)($_POST['specialty'] ?? ''));
        $bio = trim((string)($_POST['bio'] ?? ''));
        $photoUrlInput = trim((string)($_POST['photo_url'] ?? ''));
        if ($tid <= 0 || $name === '') {
            $_SESSION['flash'] = 'Invalid update.';
            redirect_trainers($gymId);
        }
        $chk = $pdo->prepare('SELECT id, photo_url FROM trainers WHERE id = ? AND gym_id = ? LIMIT 1');
        $chk->execute([$tid, $gymId]);
        $existing = $chk->fetch();
        if (!$existing) {
            $_SESSION['flash'] = 'Trainer not found for this gym.';
            redirect_trainers($gymId);
        }
        $photo = (string)($existing['photo_url'] ?? '');
        $up = null;
        try {
            $up = save_uploaded_image(isset($_FILES['trainer_photo']) ? $_FILES['trainer_photo'] : null, 'trainers');
            if ($up !== null) {
                $photo = $up;
            }
        } catch (RuntimeException $e) {
            $_SESSION['flash'] = $e->getMessage();
            redirect_trainers($gymId, $tid);
        }
        if ($up === null && $photoUrlInput !== '') {
            if (preg_match('#^https?://#i', $photoUrlInput) === 1 && !filter_var($photoUrlInput, FILTER_VALIDATE_URL)) {
                $_SESSION['flash'] = 'Invalid photo URL.';
                redirect_trainers($gymId, $tid);
            }
            $photo = $photoUrlInput;
        }
        $pdo->prepare('UPDATE trainers SET full_name = ?, specialty = ?, bio = ?, photo_url = ? WHERE id = ? AND gym_id = ?')
            ->execute([$name, $spec === '' ? null : $spec, $bio === '' ? null : $bio, $photo === '' ? null : $photo, $tid, $gymId]);
        $_SESSION['flash'] = 'Trainer updated.';
        redirect_trainers($gymId);
    }

    if ($action === 'delete') {
        $tid = (int)($_POST['trainer_id'] ?? 0);
        if ($tid <= 0) {
            $_SESSION['flash'] = 'Invalid trainer.';
            redirect_trainers($gymId);
        }
        $pdo->prepare('DELETE FROM trainers WHERE id = ? AND gym_id = ?')->execute([$tid, $gymId]);
        $_SESSION['flash'] = 'Trainer removed.';
        redirect_trainers($gymId);
    }
} catch (Throwable $e) {
    $_SESSION['flash'] = 'Operation failed.';
    if ($gymId > 0) {
        redirect_trainers($gymId);
    }
    header('Location: trainers.php');
    exit;
}

$_SESSION['flash'] = 'Unknown action.';
header('Location: trainers.php');
exit;

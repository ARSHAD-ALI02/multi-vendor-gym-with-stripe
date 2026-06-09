<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/upload_image.php';

require_role('vendor');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: trainers.php');
    exit;
}

$gymId = (int)$_SESSION['gym_id'];
$action = $_POST['action'] ?? '';

function redirect_trainers_vendor(?int $editId = null): void
{
    $q = 'trainers.php';
    if ($editId !== null && $editId > 0) {
        $q .= '?edit=' . $editId;
    }
    header('Location: ' . $q);
    exit;
}

try {
    $pdo = get_pdo();
    if ($action === 'add') {
        $name = trim((string)($_POST['full_name'] ?? ''));
        $spec = trim((string)($_POST['specialty'] ?? ''));
        $bio = trim((string)($_POST['bio'] ?? ''));
        $photo = trim((string)($_POST['photo_url'] ?? ''));
        if ($name === '') {
            $_SESSION['flash'] = 'Name is required.';
            redirect_trainers_vendor();
        }
        try {
            $up = save_uploaded_image(isset($_FILES['trainer_photo']) ? $_FILES['trainer_photo'] : null, 'trainers');
            if ($up !== null) {
                $photo = $up;
            }
        } catch (RuntimeException $e) {
            $_SESSION['flash'] = $e->getMessage();
            redirect_trainers_vendor();
        }
        if ($photo !== '' && preg_match('#^https?://#i', $photo) === 1 && !filter_var($photo, FILTER_VALIDATE_URL)) {
            $_SESSION['flash'] = 'Invalid photo URL.';
            redirect_trainers_vendor();
        }
        $pdo->prepare('INSERT INTO trainers (gym_id, full_name, specialty, bio, photo_url) VALUES (?,?,?,?,?)')
            ->execute([$gymId, $name, $spec === '' ? null : $spec, $bio === '' ? null : $bio, $photo === '' ? null : $photo]);
        $_SESSION['flash'] = 'Trainer added.';
    } elseif ($action === 'update') {
        $tid = (int)($_POST['trainer_id'] ?? 0);
        $name = trim((string)($_POST['full_name'] ?? ''));
        $spec = trim((string)($_POST['specialty'] ?? ''));
        $bio = trim((string)($_POST['bio'] ?? ''));
        $photoUrlInput = trim((string)($_POST['photo_url'] ?? ''));
        if ($tid <= 0 || $name === '') {
            $_SESSION['flash'] = 'Invalid update.';
            redirect_trainers_vendor();
        }
        $chk = $pdo->prepare('SELECT id, photo_url FROM trainers WHERE id = ? AND gym_id = ? LIMIT 1');
        $chk->execute([$tid, $gymId]);
        $existing = $chk->fetch();
        if (!$existing) {
            $_SESSION['flash'] = 'Trainer not found.';
            redirect_trainers_vendor();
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
            redirect_trainers_vendor($tid);
        }
        if ($up === null && $photoUrlInput !== '') {
            if (preg_match('#^https?://#i', $photoUrlInput) === 1 && !filter_var($photoUrlInput, FILTER_VALIDATE_URL)) {
                $_SESSION['flash'] = 'Invalid photo URL.';
                redirect_trainers_vendor($tid);
            }
            $photo = $photoUrlInput;
        }
        $pdo->prepare('UPDATE trainers SET full_name = ?, specialty = ?, bio = ?, photo_url = ? WHERE id = ? AND gym_id = ?')
            ->execute([$name, $spec === '' ? null : $spec, $bio === '' ? null : $bio, $photo === '' ? null : $photo, $tid, $gymId]);
        $_SESSION['flash'] = 'Trainer updated.';
    } elseif ($action === 'delete') {
        $tid = (int)($_POST['trainer_id'] ?? 0);
        $pdo->prepare('DELETE FROM trainers WHERE id = ? AND gym_id = ?')->execute([$tid, $gymId]);
        $_SESSION['flash'] = 'Trainer removed.';
    } else {
        $_SESSION['flash'] = 'Unknown action.';
    }
} catch (Throwable $e) {
    $_SESSION['flash'] = 'Could not update trainers.';
}

header('Location: trainers.php');
exit;

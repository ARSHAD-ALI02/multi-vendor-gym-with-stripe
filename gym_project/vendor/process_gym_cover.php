<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/upload_image.php';

require_role('vendor');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$gymId = (int)$_SESSION['gym_id'];
$url = trim((string)($_POST['image_url'] ?? ''));

try {
    $path = save_uploaded_image(isset($_FILES['gym_image']) ? $_FILES['gym_image'] : null, 'gyms');
    if ($path !== null) {
        $final = $path;
    } elseif ($url !== '') {
        if (preg_match('#^https?://#i', $url) === 1 && !filter_var($url, FILTER_VALIDATE_URL)) {
            $_SESSION['flash'] = 'Invalid image URL.';
            header('Location: dashboard.php');
            exit;
        }
        $final = $url;
    } else {
        $_SESSION['flash'] = 'Choose an image file or enter a URL.';
        header('Location: dashboard.php');
        exit;
    }

    $pdo = get_pdo();
    $stmt = $pdo->prepare('UPDATE gyms SET image_url = ? WHERE id = ?');
    $stmt->execute([$final, $gymId]);
    $_SESSION['flash'] = 'Gym cover image updated.';
} catch (RuntimeException $e) {
    $_SESSION['flash'] = $e->getMessage();
} catch (Throwable $e) {
    $_SESSION['flash'] = 'Could not update image.';
}

header('Location: dashboard.php');
exit;

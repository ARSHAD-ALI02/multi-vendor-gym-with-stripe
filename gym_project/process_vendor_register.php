<?php
/**
 * Creates vendor (pending) + linked gym row in one transaction.
 */
declare(strict_types=1);

require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/upload_image.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: vendor_register.php');
    exit;
}

$fullName = trim((string)($_POST['full_name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$gymName = trim((string)($_POST['gym_name'] ?? ''));
$tagline = trim((string)($_POST['tagline'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$city = trim((string)($_POST['city'] ?? ''));
$address = trim((string)($_POST['address'] ?? ''));
$gymPhone = trim((string)($_POST['gym_phone'] ?? ''));
$numberOfTrainers = (int)($_POST['number_of_trainers'] ?? 0);
$imageUrl = trim((string)($_POST['image_url'] ?? ''));

try {
    $uploaded = save_uploaded_image(isset($_FILES['gym_image']) ? $_FILES['gym_image'] : null, 'gyms');
    if ($uploaded !== null) {
        $imageUrl = $uploaded;
    }
} catch (RuntimeException $e) {
    $_SESSION['flash'] = $e->getMessage();
    header('Location: vendor_register.php');
    exit;
}

if ($fullName === '' || $email === '' || $gymName === '' || strlen($password) < 8) {
    $_SESSION['flash'] = 'Please complete required fields (password min 8 characters).';
    header('Location: vendor_register.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['flash'] = 'Invalid email address.';
    header('Location: vendor_register.php');
    exit;
}

// Allow relative paths; validate only absolute http(s) URLs
if ($imageUrl !== '' && preg_match('#^https?://#i', $imageUrl) === 1 && !filter_var($imageUrl, FILTER_VALIDATE_URL)) {
    $_SESSION['flash'] = 'Image URL is not a valid http(s) link.';
    header('Location: vendor_register.php');
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    $pdo = get_pdo();
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('
        INSERT INTO vendors (email, password_hash, full_name, phone, number_of_trainers, approval_status)
        VALUES (?, ?, ?, ?, ?, \'pending\')
    ');
    $stmt->execute([$email, $hash, $fullName, $phone === '' ? null : $phone, $numberOfTrainers]);
    $vendorId = (int)$pdo->lastInsertId();

    $stmt = $pdo->prepare('
        INSERT INTO gyms (vendor_id, name, tagline, description, address, city, phone, image_url, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
    ');
    $stmt->execute([
        $vendorId,
        $gymName,
        $tagline === '' ? null : $tagline,
        $description === '' ? null : $description,
        $address === '' ? null : $address,
        $city === '' ? null : $city,
        $gymPhone === '' ? null : $gymPhone,
        $imageUrl === '' ? null : $imageUrl,
    ]);

    $pdo->commit();
    $_SESSION['flash'] = 'Application received. You can log in after a Super Admin approves your account.';
    header('Location: login.php');
    exit;
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ((int)$e->getCode() === 23000) {
        $_SESSION['flash'] = 'That email is already registered.';
    } else {
        $_SESSION['flash'] = 'Registration failed. Check database setup.';
    }
    header('Location: vendor_register.php');
    exit;
}

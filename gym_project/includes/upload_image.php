<?php
/**
 * Secure image upload: stores under uploads/{subdir}/ with random name.
 * Returns web-relative path from gym_project root (e.g. uploads/gyms/abc.jpg) or null if no file.
 */
declare(strict_types=1);

/**
 * @param array<string,mixed>|null $file One $_FILES entry
 * @param 'gyms'|'trainers'|'members' $subdir
 */
function save_uploaded_image(?array $file, string $subdir, int $maxBytes = 2097152): ?string
{
    if ($file === null) {
        return null;
    }
    $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($err !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed. Try a smaller image (max 2MB).');
    }
    $size = (int)($file['size'] ?? 0);
    if ($size > $maxBytes) {
        throw new RuntimeException('Image is too large (maximum 2MB).');
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('Invalid upload.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    if (!isset($map[$mime])) {
        throw new RuntimeException('Allowed types: JPG, PNG, WebP, GIF.');
    }
    $ext = $map[$mime];

    if (!in_array($subdir, ['gyms', 'trainers', 'members'], true)) {
        throw new InvalidArgumentException('Invalid upload category.');
    }

    $root = dirname(__DIR__);
    $dir = $root . '/uploads/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Could not create uploads folder.');
    }

    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($tmp, $dest)) {
        throw new RuntimeException('Could not save image.');
    }

    return 'uploads/' . $subdir . '/' . $name;
}

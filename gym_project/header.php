<?php
/**
 * Reusable site header + Bootstrap 5 navbar.
 * Before include: set $page_title, $active_nav ('home'|'about'|'services'|'login'), $link_prefix ('' or '../')
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/images.php';

if (!isset($link_prefix)) {
    $link_prefix = '';
}
if (!isset($page_title)) {
    $page_title = 'Gym Platform';
}
if (!isset($active_nav)) {
    $active_nav = '';
}

function nav_active(string $key, string $active_nav): string
{
    return $key === $active_nav ? ' active' : '';
}

$favicon_href = img_resolve($link_prefix, 'fitness.webp')
    ?? img_resolve($link_prefix, 'favicon.ico')
    ?? img_resolve($link_prefix, 'favicon.png');
if ($favicon_href === null && is_file(__DIR__ . '/fitness.webp')) {
    $favicon_href = $link_prefix . 'fitness.webp';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></title>
    <?php if ($favicon_href !== null): ?>
    <link rel="icon" href="<?php echo htmlspecialchars($favicon_href, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($link_prefix . 'styles.css', ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>

<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <a class="navbar-brand" href="<?php echo htmlspecialchars($link_prefix . 'index.php', ENT_QUOTES, 'UTF-8'); ?>">Multi<span>Vendor</span> Gyms</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1 mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link<?php echo nav_active('home', $active_nav); ?>" href="<?php echo htmlspecialchars($link_prefix . 'index.php', ENT_QUOTES, 'UTF-8'); ?>">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?php echo nav_active('services', $active_nav); ?>" href="<?php echo htmlspecialchars($link_prefix . 'services.php', ENT_QUOTES, 'UTF-8'); ?>">Services</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?php echo nav_active('about', $active_nav); ?>" href="<?php echo htmlspecialchars($link_prefix . 'about_us.php', ENT_QUOTES, 'UTF-8'); ?>">About Us</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?php echo nav_active('login', $active_nav); ?>" href="<?php echo htmlspecialchars($link_prefix . 'login.php', ENT_QUOTES, 'UTF-8'); ?>">Login</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo htmlspecialchars($link_prefix . 'index.php#contact', ENT_QUOTES, 'UTF-8'); ?>">Contact</a>
                </li>
            </ul>
            <div class="d-flex flex-wrap align-items-center gap-2 ms-lg-3">
                <a class="btn-nav-vendor" href="<?php echo htmlspecialchars($link_prefix . 'vendor_register.php', ENT_QUOTES, 'UTF-8'); ?>">
                    <i class="bi bi-building-fill-add" aria-hidden="true"></i> Vendor Sign Up
                </a>
                <a class="btn-join nav-link py-1 d-inline-flex align-items-center gap-1" href="<?php echo htmlspecialchars($link_prefix . 'login.php', ENT_QUOTES, 'UTF-8'); ?>">
                    <i class="bi bi-person-circle" aria-hidden="true"></i> Member Login
                </a>
            </div>
        </div>
    </div>
</nav>

<?php
declare(strict_types=1);
/** @var string $pageTitle */
/** @var string $title */
$pt = htmlspecialchars($pageTitle ?? $title ?? 'Panel', ENT_QUOTES, 'UTF-8');
$pr = isset($panel_root) ? (string)$panel_root : '..';
?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pt; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($pr, ENT_QUOTES, 'UTF-8'); ?>/styles.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($pr, ENT_QUOTES, 'UTF-8'); ?>/panel.css">

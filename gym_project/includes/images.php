<?php
/**
 * Bundled marketing images live in /gym_project/images/
 * Load header.php (or require this file) to use img_href() / img_exists().
 */
declare(strict_types=1);

function img_path_fs(string $basename): string
{
    return dirname(__DIR__) . '/images/' . basename($basename);
}

/** Web path from gym_project root */
function img_href(string $link_prefix, string $basename): string
{
    return $link_prefix . 'images/' . basename($basename);
}

function img_exists(string $basename): bool
{
    return is_file(img_path_fs($basename));
}

/**
 * Prefer /images/, then legacy file in project root.
 */
function img_resolve(string $link_prefix, string $basename): ?string
{
    if (img_exists($basename)) {
        return img_href($link_prefix, $basename);
    }
    $legacy = dirname(__DIR__) . '/' . basename($basename);
    if (is_file($legacy)) {
        return $link_prefix . basename($basename);
    }

    return null;
}

<?php
/**
 * Application paths and URL prefix for navbar/footer links from subfolders.
 * If you deploy under http://localhost/project_gym/gym_project/, leave BASE_PATH empty
 * and use relative links via $link_prefix in each page.
 */

declare(strict_types=1);

/** Filesystem root of the app (gym_project folder) */
define('APP_ROOT', __DIR__);

/**
 * @param string $link_prefix '' from site root PHP files, '../' from admin/ or vendor/
 */
function app_url(string $link_prefix, string $path): string
{
    return $link_prefix . ltrim($path, '/');
}

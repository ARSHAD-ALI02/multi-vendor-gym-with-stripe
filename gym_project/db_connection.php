<?php
/**
 * Secure database connection using PDO + prepared statements.
 * Include this file once per request; use get_pdo() for queries.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/polyfills.php';
require_once __DIR__ . '/includes/app_config.php';

/**
 * Returns a shared PDO instance (singleton).
 *
 * @throws PDOException if connection fails
 */
function get_pdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = app_config();
    $host = app_config_string('db_host', 'localhost');
    $name = app_config_string('db_name', 'multi_vendor_gym');
    $charset = app_config_string('db_charset', 'utf8mb4');
    $user = app_config_string('db_user', 'root');
    $pass = app_config_string('db_pass', '');

    $dsn = 'mysql:host=' . $host . ';dbname=' . $name . ';charset=' . $charset;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, $user, $pass, $options);

    return $pdo;
}

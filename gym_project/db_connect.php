<?php
/**
 * @deprecated Use db_connection.php and get_pdo() for new code.
 * Kept for backward compatibility with older includes.
 */
declare(strict_types=1);

require_once __DIR__ . '/db_connection.php';

// Legacy mysqli-style variable (not used by new modules)
$pdo = get_pdo();

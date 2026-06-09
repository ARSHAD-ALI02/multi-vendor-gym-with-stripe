<?php
/**
 * Loads optional local configuration (config.local.php).
 * Copy config.local.php.example → config.local.php and set your values.
 */
declare(strict_types=1);

/**
 * @return array<string, mixed>
 */
function app_config(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $defaults = [
        'db_host' => 'localhost',
        'db_name' => 'multi_vendor_gym',
        'db_user' => 'root',
        'db_pass' => '',
        'db_charset' => 'utf8mb4',
        'stripe_secret_key' => '',
        'stripe_webhook_secret' => '',
        'app_env' => 'production',
    ];

    $localPath = dirname(__DIR__) . '/config.local.php';
    if (is_file($localPath)) {
        $local = require $localPath;
        if (is_array($local)) {
            $config = array_merge($defaults, $local);

            return $config;
        }
    }

    $config = $defaults;

    return $config;
}

function app_config_string(string $key, string $default = ''): string
{
    $value = app_config()[$key] ?? $default;

    return is_string($value) ? $value : (string)$value;
}

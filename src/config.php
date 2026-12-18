<?php

declare(strict_types=1);

/**
 * Loads environment variables from a .env file into $_ENV and $_SERVER
 * without overwriting already-defined system environment variables.
 */
function loadEnvFile(string $envPath): void
{
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $separatorPos = strpos($trimmed, '=');
        if ($separatorPos === false) {
            continue;
        }

        $key = trim(substr($trimmed, 0, $separatorPos));
        $value = trim(substr($trimmed, $separatorPos + 1));

        if ($key === '') {
            continue;
        }

        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        if (getenv($key) === false && !array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
}

/**
 * Reads an environment variable with a fallback default.
 */
function envValue(string $key, string $default = ''): string
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null) {
        return $default;
    }
    return (string) $value;
}

loadEnvFile(dirname(__DIR__) . '/.env');

return [
    'app' => [
        'name' => envValue('APP_NAME', 'سیستم مدیریت انبار و سفارشات'),
        'env' => envValue('APP_ENV', 'production'),
    ],
    'db' => [
        'host' => envValue('DB_HOST', '127.0.0.1'),
        'port' => (int) envValue('DB_PORT', '3306'),
        'name' => envValue('DB_NAME', 'warehouse_mgr'),
        'user' => envValue('DB_USER', 'root'),
        'pass' => envValue('DB_PASS', ''),
    ],
];

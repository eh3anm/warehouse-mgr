<?php

declare(strict_types=1);

$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/Helpers.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Layout.php';

ensureSession();

/**
 * Creates a connected Database instance or renders a clean setup notice on failure.
 */
function createDatabaseOrDie(array $config): Database
{
    try {
        return new Database($config['db']);
    } catch (Throwable $e) {
        $isLocal = ($config['app']['env'] ?? 'production') === 'local';
        http_response_code(500);
        renderPageHeader('خطای اتصال به پایگاه داده', '');
        echo '<div class="card">';
        echo '<div class="alert alert-danger">';
        echo '<strong>اتصال به پایگاه داده برقرار نشد.</strong><br>';
        echo 'لطفاً فایل <code>.env</code> را بررسی کرده و از اجرای سرویس MySQL و وارد کردن فایل <code>database/database.sql</code> مطمئن شوید.';
        if ($isLocal) {
            echo '<div class="mt-2 small-muted">' . e($e->getMessage()) . '</div>';
        }
        echo '</div>';
        echo '</div>';
        renderPageFooter();
        exit;
    }
}

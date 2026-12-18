<?php

declare(strict_types=1);

/**
 * Starts a PHP session safely if not already started.
 */
function ensureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
        ]);
    }
}

/**
 * Escapes text for safe HTML output.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Encodes structured data for safe embedding inside HTML data-* attributes.
 */
function jsonAttr(mixed $data): string
{
    $encoded = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    return e($encoded === false ? '{}' : $encoded);
}

/**
 * Computes the web base path relative to the repository root so links work both
 * on `php -S localhost:8000` and under Apache subdirectories like `/warehouse-mgr/`.
 */
function basePath(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(dirname($scriptName), '/');

    if (str_ends_with($dir, '/pages')) {
        $dir = substr($dir, 0, -strlen('/pages'));
    }

    return $dir === '' ? '' : $dir;
}

/**
 * Builds an internal URL relative to the application root.
 */
function appUrl(string $path = ''): string
{
    $clean = ltrim($path, '/');
    $base = basePath();
    if ($clean === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $clean;
}

/**
 * Returns or initializes the session CSRF token.
 */
function csrfToken(): string
{
    ensureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Renders a hidden CSRF input field for POST forms.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Verifies the submitted CSRF token against the session token.
 */
function verifyCsrf(): bool
{
    ensureSession();
    $submitted = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    return is_string($submitted) && is_string($expected) && $expected !== '' && hash_equals($expected, $submitted);
}

/**
 * Stores a one-time flash message in session for Post/Redirect/Get.
 */
function setFlash(string $type, string $message): void
{
    ensureSession();
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Retrieves and clears the pending flash message, if any.
 *
 * @return array{type: string, message: string}|null
 */
function getFlash(): ?array
{
    ensureSession();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

/**
 * Redirects to the given relative page path and terminates execution.
 */
function redirectTo(string $path): never
{
    header('Location: ' . appUrl($path));
    exit;
}

/**
 * Formats MySQLi exceptions into clear, user-friendly Persian error messages
 * without leaking internal database credentials or stack details.
 */
function formatDbError(Throwable $e, string $fallback = 'خطا در انجام عملیات پایگاه داده رخ داد.'): string
{
    if ($e instanceof mysqli_sql_exception) {
        $code = (int) $e->getCode();
        return match ($code) {
            1062 => 'رکوردی با این مشخصات یا شناسه از قبل ثبت شده است.',
            1451 => 'این رکورد در بخش‌های دیگر سیستم استفاده شده و قابل حذف نیست.',
            1452 => 'اطلاعات مرجع انتخاب‌شده معتبر نیست یا وجود ندارد.',
            1406 => 'طول یکی از مقادیر واردشده بیش از حد مجاز است.',
            1264 => 'مقدار عددی واردشده خارج از بازه مجاز است.',
            default => $fallback,
        };
    }

    return $fallback;
}

/**
 * Trims a POST string field and ensures it is non-empty.
 */
function postString(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

/**
 * Parses a positive integer (> 0) from POST data, or returns null when invalid.
 */
function postPositiveInt(string $key): ?int
{
    $raw = trim((string) ($_POST[$key] ?? ''));
    if ($raw === '' || !ctype_digit($raw)) {
        return null;
    }
    $val = (int) $raw;
    return $val > 0 ? $val : null;
}

/**
 * Parses a non-negative integer (>= 0) from POST data, or returns null when invalid.
 */
function postNonNegativeInt(string $key): ?int
{
    $raw = trim((string) ($_POST[$key] ?? ''));
    if ($raw === '' || !ctype_digit($raw)) {
        return null;
    }
    return (int) $raw;
}


<?php


// Dynamic base URL
if (!defined('BASE_URL')) {
    $documentRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));

    define('BASE_URL', substr($projectRoot, strlen($documentRoot)));
}

// Memulai session
if (session_status() === PHP_SESSION_NONE) {

    $isHttps = isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}


// Mengecek apakah user sudah login
function isLoggedIn(): bool
{
    return isset($_SESSION['user'])
        && isset($_SESSION['user']['id'])
        && isset($_SESSION['user']['role']);
}


// Mengambil data user yang sedang login
function currentUser(): ?array
{
    return isLoggedIn()
        ? $_SESSION['user']
        : null;
}


// Melindungi halaman yang membutuhkan login
function requireLogin(): void
{
    if (!isLoggedIn()) {

        if (
            ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
            && !empty($_SERVER['REQUEST_URI'])
            && is_string($_SERVER['REQUEST_URI'])
        ) {
            $_SESSION['_redirect_after_login'] = $_SERVER['REQUEST_URI'];
        }

        setFlash('error', 'Silakan login terlebih dahulu.');

        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}


// Mengecek role user
function requireRole(string $role): void
{
    requireLogin();

    if ($_SESSION['user']['role'] !== $role) {

        http_response_code(403);
        exit('403 - Anda tidak memiliki akses ke halaman ini.');
    }
}


// Khusus halaman admin
function requireAdmin(): void
{
    requireRole('admin');
}


// Membuat CSRF token
function csrfToken(): string
{
    if (empty($_SESSION['_csrf_token'])) {

        $_SESSION['_csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['_csrf_token'];
}


// Memverifikasi CSRF token
function verifyCsrfToken(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['_csrf_token'])
        && hash_equals($_SESSION['_csrf_token'], $token);
}


// Menyimpan flash message
function setFlash(string $key, string $message): void
{
    $_SESSION['_flash'][$key] = $message;
}


// Mengambil flash message
function getFlash(string $key): ?string
{
    $message = $_SESSION['_flash'][$key] ?? null;

    unset($_SESSION['_flash'][$key]);

    return is_string($message) ? $message : null;
}

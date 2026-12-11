
<?php

require_once __DIR__ . '/includes/auth.php';

// Menghapus seluruh data session
$_SESSION = [];

// Menghapus cookie session dari browser
if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Menghancurkan session
session_destroy();

// Kembali ke halaman login
header('Location: ' . BASE_URL . '/login.php');
exit;

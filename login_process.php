
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';


// Login hanya menerima metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);
    exit('Method Not Allowed');
}


// Mengambil input dari form
$identity = isset($_POST['identity'])
    && is_string($_POST['identity'])
        ? trim($_POST['identity'])
        : '';

$password = isset($_POST['password'])
    && is_string($_POST['password'])
        ? $_POST['password']
        : '';

$token = isset($_POST['csrf_token'])
    && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : '';


// Memvalidasi CSRF token
if (!verifyCsrfToken($token)) {

    setFlash('error', 'Sesi form tidak valid. Silakan coba lagi.');

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}


// Validasi input kosong
if ($identity === '' || $password === '') {

    setFlash('error', 'Username/email dan password wajib diisi.');

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}


try {

    // Mencari user berdasarkan username atau email
    $stmt = $pdo->prepare(
        "SELECT id, name, username, email, password, role
         FROM users
         WHERE username = :username
         OR email = :email
         LIMIT 1"
    );

    $stmt->execute([
        'username' => $identity,
        'email' => $identity
    ]);

    $user = $stmt->fetch();


    // Memverifikasi password
    if (
        $user &&
        password_verify($password, $user['password'])
    ) {

        // Membuat session ID baru
        session_regenerate_id(true);

        // Menyimpan informasi user ke session
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role']
        ];

        // Mengganti CSRF token setelah login
        $_SESSION['_csrf_token'] = bin2hex(
            random_bytes(32)
        );


        // Redirect berdasarkan role
        if ($user['role'] === 'admin') {

            header('Location: ' . BASE_URL . '/admin/dashboard.php');
            exit;

        } else {

            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }

    } else {

        setFlash(
            'error',
            'Username/email atau password salah.'
        );

        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }


} catch (PDOException $e) {

    // Catat error di server, jangan tampilkan detail database
    error_log($e->getMessage());

    setFlash(
        'error',
        'Terjadi kesalahan sistem. Silakan coba lagi.'
    );

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}


<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';


// Login hanya menerima metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);
    exit('Method Not Allowed');
}


// Mengambil input dari form
$email = isset($_POST['email'])
    && is_string($_POST['email'])
        ? strtolower(trim($_POST['email']))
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
if ($email === '' || $password === '') {
    setFlash('error', 'Email dan kata sandi wajib diisi.');

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setFlash('error', 'Format email tidak valid.');

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}


try {

    // Mencari user berdasarkan email
    $stmt = $pdo->prepare(
        "SELECT id, name, email, password, role
        FROM users
        WHERE email = :email
        LIMIT 1"
    );

    $stmt->execute([
        'email' => $email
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
            'Email atau kata sandi salah.'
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

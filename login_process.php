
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


        // Redirect ke halaman yang dituju sebelumnya (jika aman dan sesuai role)
        $intendedUrl = $_SESSION['_redirect_after_login'] ?? null;
        unset($_SESSION['_redirect_after_login']);

        $adminPrefix = rtrim(BASE_URL, '/') . '/admin/';

        if (
            is_string($intendedUrl)
            && str_starts_with($intendedUrl, '/')
            && !str_starts_with($intendedUrl, '//')
            && !str_contains($intendedUrl, '\\')
        ) {
            $isAdminUrl = str_starts_with($intendedUrl, $adminPrefix);

            // Admin hanya boleh kembali ke halaman admin,
            // customer hanya ke halaman non-admin
            if (($user['role'] === 'admin') === $isAdminUrl) {
                unset($_SESSION['_intended_booking']);
                header('Location: ' . $intendedUrl);
                exit;
            }
        }

        if ($user['role'] === 'admin') {

            // Admin selalu menuju dashboard
            unset($_SESSION['_intended_booking']);

            header('Location: ' . BASE_URL . '/admin/dashboard.php');
            exit;

        } else {

            // Ambil tujuan booking yang tersimpan
            $intendedBooking = $_SESSION['_intended_booking'] ?? null;

            // Hapus agar tidak digunakan berulang kali
            unset($_SESSION['_intended_booking']);

            $intendedEventId = false;

            // Pastikan data session valid dan belum kedaluwarsa
            if (
                is_array($intendedBooking) &&
                isset(
                    $intendedBooking['event_id'],
                    $intendedBooking['created_at']
                ) &&
                is_numeric($intendedBooking['created_at'])
            ) {

                $age = time() - (int) $intendedBooking['created_at'];

                // Tujuan booking berlaku selama 30 menit
                if ($age >= 0 && $age <= 1800) {

                    $intendedEventId = filter_var(
                        $intendedBooking['event_id'],
                        FILTER_VALIDATE_INT,
                        [
                            'options' => [
                                'min_range' => 1
                            ]
                        ]
                    );
                }
            }

            // Kembalikan customer ke halaman pemesanan
            if ($intendedEventId !== false) {

                header(
                    'Location: ' . BASE_URL
                    . '/booking/create.php?event_id=' . $intendedEventId
                );

                exit;
            }

            // Default jika login biasa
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

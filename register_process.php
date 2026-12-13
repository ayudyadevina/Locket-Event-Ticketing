
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';


// ========================================
// 1. VALIDASI REQUEST METHOD
// ========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}


// Helper untuk menampilkan error
function registerError(string $message): void
{
    setFlash('error', $message);

    header('Location: ' . BASE_URL . '/register.php');
    exit;
}


// ========================================
// 2. VALIDASI CSRF TOKEN
// ========================================

$token = $_POST['csrf_token'] ?? null;

if (!verifyCsrfToken(is_string($token) ? $token : null)) {
    registerError('Permintaan tidak valid. Silakan coba lagi.');
}


// ========================================
// 3. AMBIL INPUT FORM
// ========================================

// Memastikan input berupa string
function getRegisterInput(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? $value : '';
}

$name = trim(getRegisterInput('name'));
$email = strtolower(trim(getRegisterInput('email')));
$whatsapp = trim(getRegisterInput('whatsapp'));
$password = getRegisterInput('password');
$passwordConfirmation = getRegisterInput('password_confirmation');
$terms = getRegisterInput('terms');


// ========================================
// 4. VALIDASI INPUT WAJIB
// ========================================

if (
    $name === '' ||
    $email === '' ||
    $whatsapp === '' ||
    $password === '' ||
    $passwordConfirmation === ''
) {
    registerError('Semua field wajib diisi.');
}


// ========================================
// 5. VALIDASI NAMA
// ========================================

if (mb_strlen($name) > 100) {
    registerError('Nama maksimal 100 karakter.');
}


// ========================================
// 6. VALIDASI EMAIL
// ========================================

if (
    strlen($email) > 100 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    registerError('Format email tidak valid.');
}


// ========================================
// 7. VALIDASI NOMOR WHATSAPP
// ========================================

// Hapus spasi dan tanda hubung
$whatsapp = preg_replace('/[\s-]+/', '', $whatsapp);

// Mendukung format 08, 628, dan +628
if (!preg_match('/\A(?:0|\+?62)8[0-9]{8,11}\z/', $whatsapp)) {
    registerError('Nomor WhatsApp tidak valid.');
}

// Normalisasi nomor menjadi format +62
$whatsapp = preg_replace(
    '/\A(?:0|\+?62)/',
    '+62',
    $whatsapp
);


// ========================================
// 8. VALIDASI PASSWORD
// ========================================

if (mb_strlen($password) < 8) {
    registerError('Kata sandi minimal 8 karakter.');
}

// Batas aman untuk algoritma bcrypt
if (strlen($password) > 72 || strpos($password, "\0") !== false) {
    registerError('Kata sandi terlalu panjang atau tidak valid.');
}

if ($password !== $passwordConfirmation) {
    registerError('Konfirmasi kata sandi tidak sesuai.');
}


// ========================================
// 9. VALIDASI PERSETUJUAN
// ========================================

if ($terms !== '1') {
    registerError(
        'Anda harus menyetujui Syarat & Ketentuan dan Kebijakan Privasi.'
    );
}


// ========================================
// 10. PROSES REGISTRASI
// ========================================

try {

    // Cek apakah email sudah terdaftar
    $check = $pdo->prepare(
        "SELECT id FROM users
         WHERE email = :email
         LIMIT 1"
    );

    $check->execute([
        'email' => $email
    ]);

    if ($check->fetch()) {
        registerError('Email sudah terdaftar.');
    }


    // Hash password sebelum disimpan
    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Simpan akun baru
    $sql = "INSERT INTO users (
                name,
                email,
                whatsapp,
                password,
                role
            )
            VALUES (
                :name,
                :email,
                :whatsapp,
                :password,
                'user'
            )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'whatsapp' => $whatsapp,
        'password' => $hashedPassword
    ]);


    // Registrasi berhasil
    setFlash(
        'success',
        'Registrasi berhasil! Silakan masuk menggunakan email terdaftar.'
    );

    header('Location: ' . BASE_URL . '/login.php');
    exit;


} catch (PDOException $e) {

    error_log($e->getMessage());

    // MySQL duplicate entry
    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        registerError(
            'Email sudah terdaftar atau terjadi konflik akun. Silakan coba lagi.'
        );
    }

    registerError('Registrasi gagal. Silakan coba lagi.');
}

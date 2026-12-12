
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/event_functions.php';
require_once __DIR__ . '/../../config/database.php';

// Hanya admin yang boleh menjalankan proses ini
requireAdmin();

// Hanya menerima POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}


// ==================================================
// 1. VALIDASI CSRF TOKEN
// ==================================================

$token = $_POST['csrf_token'] ?? null;

if (!verifyCsrfToken(
    is_string($token) ? $token : null
)) {
    setFlash('error', 'Permintaan tidak valid. Silakan coba lagi.');

    header('Location: ' . BASE_URL . '/admin/events/index.php');
    exit;
}


// ==================================================
// 2. VALIDASI INPUT & SIMPAN DATA KE DATABASE
// ==================================================

try {

    $data = validateEventInput($pdo, $_POST);

    $sql = "INSERT INTO events (
                category_id,
                name,
                description,
                location,
                start_date,
                end_date,
                status
            )
            VALUES (
                :category_id,
                :name,
                :description,
                :location,
                :start_date,
                :end_date,
                :status
            )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute($data);

    setFlash('success', 'Event berhasil ditambahkan!');

} catch (InvalidArgumentException $e) {

    setFlash('error', $e->getMessage());

} catch (PDOException $e) {

    error_log($e->getMessage());

    setFlash('error', 'Gagal menyimpan event.');
}

header('Location: ' . BASE_URL . '/admin/events/index.php');
exit;

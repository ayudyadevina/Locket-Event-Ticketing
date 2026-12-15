<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/booking_functions.php';

// Hanya customer yang sudah login
requireRole('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method Not Allowed');
}

// Alamat tujuan kalau ada yang gagal
$eventId = validateTicketId($_POST['event_id'] ?? null);

$backUrl = $eventId > 0
    ? BASE_URL . '/booking/create.php?event_id=' . $eventId
    : BASE_URL . '/index.php';

// Cek CSRF token
$token = $_POST['csrf_token'] ?? '';

if (!is_string($token) || !verifyCsrfToken($token)) {
    setFlash('error', 'Sesi form tidak valid. Silakan coba lagi.');
    header('Location: ' . $backUrl, true, 303);
    exit;
}

try {

    $data = validateBookingInput($_POST);
    $user = currentUser();

    $result = createBooking(
        $pdo,
        (int) $user['id'],
        $data['event_id'],
        $data['items']
    );

    setFlash(
        'success',
        'Pemesanan berhasil dibuat. Kode: '
        . $result['booking_code']
    );

    header(
        'Location: ' . BASE_URL
        . '/booking/confirmation.php?id=' . $result['id'],
        true,
        303
    );
    exit;

} catch (InvalidArgumentException $e) {

    // Kesalahan dari customer (tiket habis, jumlah salah, dll)
    setFlash('error', $e->getMessage());

} catch (Throwable $e) {

    // Masalah sistem: catat di log, jangan tampilkan detailnya
    error_log($e->getMessage());

    setFlash(
        'error',
        'Terjadi kesalahan sistem. Silakan coba lagi.'
    );
}

header('Location: ' . $backUrl, true, 303);
exit;
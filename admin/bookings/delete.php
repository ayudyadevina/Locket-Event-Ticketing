
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method Not Allowed');
}

// Pertahankan filter
$returnQuery = [];

$returnQ = is_string($_POST['return_q'] ?? null)
    ? trim($_POST['return_q'])
    : '';

$returnStatus = is_string($_POST['return_status'] ?? null)
    ? trim($_POST['return_status'])
    : '';

$returnEventId = filter_var(
    $_POST['return_event_id'] ?? 0,
    FILTER_VALIDATE_INT
);

if ($returnQ !== '') {
    $returnQuery['q'] = mb_substr($returnQ, 0, 150);
}

if (in_array($returnStatus, ['Pending', 'Paid', 'Cancelled'], true)) {
    $returnQuery['status'] = $returnStatus;
}

if ($returnEventId !== false && $returnEventId > 0) {
    $returnQuery['event_id'] = $returnEventId;
}

$redirectUrl = BASE_URL . '/admin/bookings/index.php';

if (!empty($returnQuery)) {
    $redirectUrl .= '?' . http_build_query($returnQuery);
}

// CSRF validation
$token = $_POST['csrf_token'] ?? '';

if (!is_string($token) || !verifyCsrfToken($token)) {
    setFlash('error', 'Sesi form tidak valid.');
    header('Location: ' . $redirectUrl, true, 303);
    exit;
}

// Validasi ID
$bookingId = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($bookingId === false) {
    setFlash('error', 'ID pemesanan tidak valid.');
    header('Location: ' . $redirectUrl, true, 303);
    exit;
}

try {

    $pdo->beginTransaction();

    // Kunci dan periksa booking
    $stmt = $pdo->prepare(
        "SELECT booking_code, status
         FROM bookings
         WHERE id = :id
         LIMIT 1
         FOR UPDATE"
    );

    $stmt->execute(['id' => $bookingId]);

    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        throw new InvalidArgumentException(
            'Pemesanan tidak ditemukan.'
        );
    }

    if ($booking['status'] !== 'Cancelled') {
        throw new InvalidArgumentException(
            'Hanya pemesanan berstatus Dibatalkan yang dapat dihapus agar riwayat transaksi dan kuota tetap terjaga.'
        );
    }

    // Hapus booking
    $delete = $pdo->prepare(
        "DELETE FROM bookings
         WHERE id = :id"
    );

    $delete->execute(['id' => $bookingId]);

    $pdo->commit();

    setFlash(
        'success',
        'Pemesanan ' . $booking['booking_code']
        . ' berhasil dihapus.'
    );

} catch (InvalidArgumentException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    setFlash('error', $e->getMessage());

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    setFlash(
        'error',
        'Gagal menghapus pemesanan. Periksa relasi database.'
    );
}

header('Location: ' . $redirectUrl, true, 303);
exit;


<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/booking_functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method Not Allowed');
}

// Pertahankan filter halaman
$returnQuery = [];

$returnQ = is_string($_POST['return_q'] ?? null)
    ? trim($_POST['return_q'])
    : '';

$returnStatus = is_string($_POST['return_status'] ?? null)
    ? trim($_POST['return_status'])
    : '';

$returnEventId = validateTicketId(
    $_POST['return_event_id'] ?? null
);

if ($returnQ !== '') {
    $returnQuery['q'] = mb_substr($returnQ, 0, 150);
}

if (in_array($returnStatus, ['Pending', 'Paid', 'Cancelled'], true)) {
    $returnQuery['status'] = $returnStatus;
}

if ($returnEventId > 0) {
    $returnQuery['event_id'] = $returnEventId;
}

$redirectUrl = BASE_URL . '/admin/bookings/index.php';

if (!empty($returnQuery)) {
    $redirectUrl .= '?' . http_build_query($returnQuery);
}

// CSRF
$token = $_POST['csrf_token'] ?? '';

if (!is_string($token) || !verifyCsrfToken($token)) {
    setFlash('error', 'Sesi form tidak valid.');
    header('Location: ' . $redirectUrl, true, 303);
    exit;
}

$bookingId = validateTicketId($_POST['id'] ?? null);

$newStatus = is_string($_POST['status'] ?? null)
    ? trim($_POST['status'])
    : '';

if ($bookingId === 0) {
    setFlash('error', 'ID pemesanan tidak valid.');
    header('Location: ' . $redirectUrl, true, 303);
    exit;
}

try {

    updateBookingStatus(
        $pdo,
        $bookingId,
        $newStatus
    );

    $message = $newStatus === 'Paid'
        ? 'Pembayaran pemesanan berhasil dikonfirmasi.'
        : 'Pemesanan berhasil dibatalkan dan kuota tiket telah dikembalikan.';

    setFlash('success', $message);

} catch (InvalidArgumentException $e) {

    setFlash('error', $e->getMessage());

} catch (Throwable $e) {

    error_log($e->getMessage());

    setFlash(
        'error',
        'Gagal memperbarui status pemesanan.'
    );
}

header('Location: ' . $redirectUrl, true, 303);
exit;

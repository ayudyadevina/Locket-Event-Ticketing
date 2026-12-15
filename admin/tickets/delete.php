<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/ticket_functions.php';

requireAdmin();

$redirect = BASE_URL . '/admin/tickets/index.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method Not Allowed');
}

$eventId = validateTicketId($_POST['event_id'] ?? null);
$ticketId = validateTicketId($_POST['id'] ?? null);
$token = $_POST['csrf_token'] ?? '';

if ($eventId === 0 || $ticketId === 0) {
    setFlash('error', 'Data tiket tidak valid.');
    header('Location: ' . $redirect, true, 303);
    exit;
}

if (!is_string($token) || !verifyCsrfToken($token)) {
    setFlash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
    header('Location: ' . $redirect, true, 303);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "DELETE FROM ticket_types
         WHERE id = :id
           AND event_id = :event_id
           AND NOT EXISTS (
               SELECT 1
               FROM booking_details bd
               WHERE bd.ticket_type_id = ticket_types.id
           )"
    );

    $stmt->execute([
        'id' => $ticketId,
        'event_id' => $eventId,
    ]);

    if ($stmt->rowCount() > 0) {
        setFlash('success', 'Jenis tiket berhasil dihapus.');
    } else {
        setFlash(
            'error',
            'Tiket tidak dapat dihapus karena tidak ditemukan atau sudah memiliki riwayat pemesanan.'
        );
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    setFlash('error', 'Gagal menghapus jenis tiket.');
}

header('Location: ' . $redirect, true, 303);
exit;

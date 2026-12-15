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
    $data = validateTicketInput($_POST);
    $pdo->beginTransaction();

    $ticket = getTicketTypeById($pdo, $ticketId, $eventId, true);

    if (!$ticket) {
        throw new InvalidArgumentException('Jenis tiket tidak ditemukan.');
    }

    $reserved = getReservedTicketQuantity($pdo, $ticketId);

    if ($data['quota'] < $reserved) {
        throw new InvalidArgumentException(
            'Kuota tidak boleh kurang dari ' . $reserved . ' tiket yang sudah dipesan.'
        );
    }

    $stmt = $pdo->prepare(
        "UPDATE ticket_types
         SET name = :name, price = :price, quota = :quota
         WHERE id = :id AND event_id = :event_id"
    );

    $stmt->execute([
        'name' => $data['name'],
        'price' => $data['price'],
        'quota' => $data['quota'],
        'id' => $ticketId,
        'event_id' => $eventId,
    ]);

    $pdo->commit();
    setFlash('success', 'Jenis tiket berhasil diperbarui.');

} catch (InvalidArgumentException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('error', $e->getMessage());

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());

    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        setFlash('error', 'Nama jenis tiket sudah digunakan pada event tersebut.');
    } else {
        setFlash('error', 'Gagal memperbarui jenis tiket.');
    }
}

header('Location: ' . $redirect, true, 303);
exit;

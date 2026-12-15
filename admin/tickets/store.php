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
$token = $_POST['csrf_token'] ?? '';

if ($eventId === 0) {
    setFlash('error', 'Silakan pilih event yang valid.');
    header('Location: ' . $redirect, true, 303);
    exit;
}

if (!is_string($token) || !verifyCsrfToken($token)) {
    setFlash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
    header('Location: ' . $redirect, true, 303);
    exit;
}

try {
    if (!getTicketEvent($pdo, $eventId)) {
        throw new InvalidArgumentException('Event tidak ditemukan.');
    }

    $data = validateTicketInput($_POST);

    $stmt = $pdo->prepare(
        "INSERT INTO ticket_types (event_id, name, price, quota, sold)
         VALUES (:event_id, :name, :price, :quota, 0)"
    );

    $stmt->execute([
        'event_id' => $eventId,
        'name' => $data['name'],
        'price' => $data['price'],
        'quota' => $data['quota'],
    ]);

    setFlash('success', 'Jenis tiket berhasil ditambahkan.');

} catch (InvalidArgumentException $e) {
    setFlash('error', $e->getMessage());

} catch (PDOException $e) {
    error_log($e->getMessage());

    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        setFlash('error', 'Nama jenis tiket sudah digunakan pada event tersebut.');
    } else {
        setFlash('error', 'Gagal menambahkan jenis tiket.');
    }
}

header('Location: ' . $redirect, true, 303);
exit;

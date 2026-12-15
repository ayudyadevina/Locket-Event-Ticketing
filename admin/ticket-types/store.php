
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/ticket_functions.php';


// Validasi admin, POST, CSRF, dan event ID
$eventId = requireTicketAction();


try {

    // Pastikan event tersedia
    if (!getTicketEvent($pdo, $eventId)) {
        setFlash('error', 'Event tidak ditemukan.');
        redirectTicketTypes(0);
    }

    // Validasi input
    $data = validateTicketInput($_POST);

    // Simpan jenis tiket
    $stmt = $pdo->prepare(
        "INSERT INTO ticket_types
        (event_id, name, price, quota, sold)

        VALUES
        (:event_id, :name, :price, :quota, 0)"
    );

    $stmt->execute([
        'event_id' => $eventId,
        'name' => $data['name'],
        'price' => $data['price'],
        'quota' => $data['quota']
    ]);

    setFlash(
        'success',
        'Jenis tiket berhasil ditambahkan.'
    );

} catch (InvalidArgumentException $e) {

    setFlash('error', $e->getMessage());

} catch (PDOException $e) {

    error_log($e->getMessage());

    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        setFlash(
            'error',
            'Nama jenis tiket sudah digunakan pada event ini.'
        );
    } else {
        setFlash(
            'error',
            'Gagal menambahkan jenis tiket.'
        );
    }
}

redirectTicketTypes($eventId);

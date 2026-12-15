
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/ticket_functions.php';


$eventId = requireTicketAction();

$ticketId = validateTicketId(
    $_POST['id'] ?? null
);

if ($ticketId === 0) {
    setFlash('error', 'ID jenis tiket tidak valid.');
    redirectTicketTypes($eventId);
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
        'event_id' => $eventId
    ]);

    if ($stmt->rowCount() > 0) {

        setFlash(
            'success',
            'Jenis tiket berhasil dihapus.'
        );

    } else {

        setFlash(
            'error',
            'Jenis tiket tidak ditemukan atau sudah memiliki booking.'
        );
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    if ((int) ($e->errorInfo[1] ?? 0) === 1451) {

        setFlash(
            'error',
            'Jenis tiket tidak dapat dihapus karena memiliki riwayat booking.'
        );

    } else {

        setFlash(
            'error',
            'Gagal menghapus jenis tiket.'
        );
    }
}

redirectTicketTypes($eventId);

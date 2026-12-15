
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

    // Validasi data baru
    $data = validateTicketInput($_POST);

    // Mulai transaksi
    $pdo->beginTransaction();

    // Pastikan tiket terhubung dengan event tersebut
    // Sekaligus mengunci baris tiket
    $ticket = getTicketTypeById(
        $pdo,
        $ticketId,
        $eventId,
        true
    );

    if (!$ticket) {
        throw new InvalidArgumentException(
            'Jenis tiket tidak ditemukan pada event ini.'
        );
    }

    // Hitung jumlah tiket yang sudah dipesan
    $reserved = getReservedTicketQuantity(
        $pdo,
        $ticketId
    );

    // Kuota baru tidak boleh lebih kecil
    // dari jumlah tiket yang sudah dipesan
    if ($data['quota'] < $reserved) {

        throw new InvalidArgumentException(
            'Kuota tidak boleh kurang dari '
            . $reserved
            . ' tiket yang sudah dipesan.'
        );
    }

    // Update jenis tiket
    $stmt = $pdo->prepare(
        "UPDATE ticket_types

         SET name = :name,
             price = :price,
             quota = :quota

         WHERE id = :id
         AND event_id = :event_id"
    );

    $stmt->execute([
        'name' => $data['name'],
        'price' => $data['price'],
        'quota' => $data['quota'],
        'id' => $ticketId,
        'event_id' => $eventId
    ]);

    // Simpan perubahan
    $pdo->commit();

    setFlash(
        'success',
        'Jenis tiket berhasil diperbarui.'
    );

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
        setFlash(
            'error',
            'Nama jenis tiket sudah digunakan.'
        );
    } else {
        setFlash(
            'error',
            'Gagal memperbarui jenis tiket.'
        );
    }
}

redirectTicketTypes($eventId);

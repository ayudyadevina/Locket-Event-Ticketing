<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/booking_functions.php';

requireRole('user');

$bookingId = validateTicketId($_GET['id'] ?? null);
$user = currentUser();

// Hanya booking milik user yang sedang login
$booking = $bookingId
    ? getUserBooking($pdo, $bookingId, (int) $user['id'])
    : null;

if (!$booking) {
    http_response_code(404);
    exit('Pemesanan tidak ditemukan.');
}

$details = getBookingDetails($pdo, $bookingId);

$success = getFlash('success');

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Pesanan</title>
</head>

<body>

    <h1>Detail Pesanan</h1>

    <?php if ($success): ?>
        <p style="color: green;"><?= h($success) ?></p>
    <?php endif; ?>

    <p>
        Kode pemesanan: <strong><?= h($booking['booking_code']) ?></strong><br>
        Status: <strong><?= h($booking['status']) ?></strong><br>
        Tanggal pesan: <?= h($booking['booking_date']) ?>
    </p>

    <h3><?= h($booking['event_name']) ?></h3>

    <p>
        <?= h($booking['start_date']) ?>
        s/d
        <?= h($booking['end_date']) ?>
        <br>
        <?= h($booking['location']) ?>
    </p>

    <table border="1" cellpadding="10">

        <thead>
            <tr>
                <th>Jenis Tiket</th>
                <th>Jumlah</th>
                <th>Harga</th>
                <th>Subtotal</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($details as $detail): ?>

                <tr>
                    <td><?= h($detail['ticket_name']) ?></td>
                    <td><?= (int) $detail['quantity'] ?></td>
                    <td>
                        Rp<?= number_format((float) $detail['price'], 2, ',', '.') ?>
                    </td>
                    <td>
                        Rp<?= number_format((float) $detail['subtotal'], 2, ',', '.') ?>
                    </td>
                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

    <h3>
        Total Bayar:
        Rp<?= number_format((float) $booking['total_amount'], 2, ',', '.') ?>
    </h3>

    <?php if ($booking['status'] === 'Pending'): ?>
        <p>
            Pemesanan menunggu verifikasi admin.
            Simpan kode pemesananmu.
        </p>
    <?php endif; ?>

    <a href="<?= BASE_URL ?>/index.php">Kembali ke beranda</a>

</body>
</html>
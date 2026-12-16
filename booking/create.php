<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/booking_functions.php';

// Ambil dan validasi event terlebih dahulu
$eventId = validateTicketId($_GET['event_id'] ?? null);

$event = $eventId
    ? getBookableEvent($pdo, $eventId)
    : null;

if (!$event) {
    http_response_code(404);
    exit('Event tidak ditemukan atau tidak tersedia.');
}

// Jika pengunjung belum login, simpan tujuan pemesanan
if (!isLoggedIn()) {

    $_SESSION['_intended_booking'] = [
        'event_id' => $eventId,
        'created_at' => time()
    ];

    setFlash(
        'error',
        'Silakan login terlebih dahulu untuk memesan tiket.'
    );

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// Pastikan yang login adalah customer, bukan admin
requireRole('user');

$user = currentUser();
$contact = getUserContact($pdo, (int) $user['id']);
$tickets = getAdminTicketTypesByEventId($pdo, $eventId);

$error = getFlash('error');
$success = getFlash('success');

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesan Tiket</title>
</head>

<body>

    <a href="<?= BASE_URL ?>/index.php">Kembali</a>

    <h1>Pilih Pesananmu</h1>

    <h2><?= h($event['name']) ?></h2>

    <p>
        <?= h($event['start_date']) ?>
        s/d
        <?= h($event['end_date']) ?>
        <br>
        <?= h($event['location']) ?>
    </p>

    <?php if ($error): ?>
        <p style="color: red;"><?= h($error) ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p style="color: green;"><?= h($success) ?></p>
    <?php endif; ?>


    <!-- DATA PEMESAN (hanya ditampilkan) -->

    <h3>Data Pemesan</h3>

    <p>
        Nama: <?= h($contact['name'] ?? '-') ?><br>
        Email: <?= h($contact['email'] ?? '-') ?><br>
        WhatsApp: <?= h($contact['whatsapp'] ?: '-') ?>
    </p>


    <!-- FORM PEMESANAN -->

    <?php if (empty($tickets)): ?>

        <p>Belum ada jenis tiket untuk event ini.</p>

    <?php else: ?>

        <form action="<?= BASE_URL ?>/booking/store.php"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= h(csrfToken()) ?>">

            <input type="hidden"
                   name="event_id"
                   value="<?= (int) $eventId ?>">

            <?php foreach ($tickets as $ticket): ?>

                <?php
                    $remaining = max(0, (int) $ticket['remaining_quota']);
                    $maxQty = min($remaining, BOOKING_MAX_QUANTITY);
                ?>

                <div>

                    <p><?= $remaining > 0 ? 'On Sale' : 'Sold Out' ?></p>

                    <h4><?= h($ticket['name']) ?></h4>

                    <p>
                        Rp<?= number_format(
                            (float) $ticket['price'],
                            2, ',', '.'
                        ) ?>
                    </p>

                    <?php if ($remaining > 0): ?>

                        <p>Sisa kuota: <?= $remaining ?></p>

                        <label>Jumlah</label>
                        <input type="number"
                               name="qty[<?= (int) $ticket['id'] ?>]"
                               value="0"
                               min="0"
                               max="<?= $maxQty ?>"
                               step="1">

                    <?php endif; ?>

                </div>

                <hr>

            <?php endforeach; ?>

            <p>
                Maksimal <?= BOOKING_MAX_QUANTITY ?> tiket
                per pemesanan.
            </p>

            <button type="submit">Beli Sekarang</button>

        </form>

    <?php endif; ?>

</body>
</html>
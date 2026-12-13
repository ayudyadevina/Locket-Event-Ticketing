
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/ticket_functions.php';

requireAdmin();

$eventId = validateTicketId(
    $_GET['event_id'] ?? null
);

$event = $eventId
    ? getTicketEvent($pdo, $eventId)
    : false;

if (!$event) {
    http_response_code(404);
    exit('Event tidak ditemukan.');
}

$tickets = getAdminTicketTypesByEventId(
    $pdo,
    $eventId
);

$error = getFlash('error');
$success = getFlash('success');

function escape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Jenis Tiket</title>
</head>

<body>

    <a href="<?= BASE_URL ?>/admin/events/index.php">
        Kembali ke daftar event
    </a>

    <h1>Kelola Jenis Tiket</h1>

    <h2><?= escape($event['name']) ?></h2>

    <?php if ($error): ?>
        <p style="color: red;">
            <?= escape($error) ?>
        </p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p style="color: green;">
            <?= escape($success) ?>
        </p>
    <?php endif; ?>


    <!-- CREATE TICKET TYPE -->

    <h3>Tambah Jenis Tiket</h3>

    <form action="<?= BASE_URL ?>/admin/ticket-types/store.php"
          method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= escape(csrfToken()) ?>">

        <input type="hidden"
               name="event_id"
               value="<?= escape($eventId) ?>">

        <label>Nama Tiket</label>
        <input type="text"
               name="name"
               maxlength="100"
               required>

        <label>Harga</label>
        <input type="number"
               name="price"
               min="0"
               step="0.01"
               required>

        <label>Kuota</label>
        <input type="number"
               name="quota"
               min="1"
               step="1"
               required>

        <button type="submit">Tambah</button>

    </form>

    <hr>


    <!-- READ TICKET TYPES -->

    <h3>Daftar Jenis Tiket</h3>

    <?php if (empty($tickets)): ?>

        <p>Belum ada jenis tiket.</p>

    <?php else: ?>

        <?php foreach ($tickets as $ticket): ?>

            <h4><?= escape($ticket['name']) ?></h4>

            <p>
                Harga: Rp<?= number_format(
                    (float) $ticket['price'],
                    2, ',', '.'
                ) ?>
            </p>

            <p>
                Total kuota:
                <?= escape($ticket['quota']) ?>
            </p>

            <p>
                Sudah dipesan:
                <?= escape($ticket['reserved']) ?>
            </p>

            <p>
                Sisa kuota:
                <?= escape($ticket['remaining_quota']) ?>
            </p>


            <!-- UPDATE TICKET TYPE -->

            <form action="<?= BASE_URL ?>/admin/ticket-types/update.php"
                  method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= escape(csrfToken()) ?>">

                <input type="hidden"
                       name="event_id"
                       value="<?= escape($eventId) ?>">

                <input type="hidden"
                       name="id"
                       value="<?= escape($ticket['id']) ?>">

                <label>Nama</label>
                <input type="text"
                       name="name"
                       value="<?= escape($ticket['name']) ?>"
                       maxlength="100"
                       required>

                <label>Harga</label>
                <input type="number"
                       name="price"
                       value="<?= escape($ticket['price']) ?>"
                       min="0"
                       step="0.01"
                       required>

                <label>Kuota</label>
                <input type="number"
                       name="quota"
                       value="<?= escape($ticket['quota']) ?>"
                       min="1"
                       step="1"
                       required>

                <button type="submit">
                    Simpan Perubahan
                </button>

            </form>


            <!-- DELETE TICKET TYPE -->

            <form action="<?= BASE_URL ?>/admin/ticket-types/delete.php"
                  method="POST"
                  onsubmit="return confirm('Hapus jenis tiket ini?')">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= escape(csrfToken()) ?>">

                <input type="hidden"
                       name="event_id"
                       value="<?= escape($eventId) ?>">

                <input type="hidden"
                       name="id"
                       value="<?= escape($ticket['id']) ?>">

                <button type="submit">Hapus</button>

            </form>

            <hr>

        <?php endforeach; ?>

    <?php endif; ?>

</body>
</html>

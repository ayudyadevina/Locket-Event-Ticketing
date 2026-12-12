
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/event_functions.php';

// Hanya admin yang boleh menjalankan proses ini
requireAdmin();

// Validasi ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('ID event tidak valid.');
}

// Ambil data event
$event = getEventById($pdo, $id);

// Jika event tidak ditemukan
if (!$event) {
    http_response_code(404);
    exit('Event tidak ditemukan.');
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Event</title>
</head>
<body>

    <h1>Detail Event</h1>

    <p>
        <strong>Nama Event:</strong>
        <?= htmlspecialchars($event['name']) ?>
    </p>

    <p>
        <strong>Kategori:</strong>
        <?= htmlspecialchars($event['category_name']) ?>
    </p>

    <p>
        <strong>Deskripsi:</strong>
        <?= nl2br(htmlspecialchars($event['description'] ?? '')) ?>
    </p>

    <p>
        <strong>Lokasi:</strong>
        <?= htmlspecialchars($event['location']) ?>
    </p>

    <p>
        <strong>Tanggal Mulai:</strong>
        <?= htmlspecialchars($event['start_date']) ?>
    </p>

    <p>
        <strong>Tanggal Selesai:</strong>
        <?= htmlspecialchars($event['end_date']) ?>
    </p>

    <p>
        <strong>Status:</strong>
        <?= htmlspecialchars($event['status']) ?>
    </p>

    <a href="index.php">Kembali ke daftar event</a>

</body>
</html>

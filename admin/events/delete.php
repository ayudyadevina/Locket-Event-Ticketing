
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

// Hanya admin yang boleh menjalankan proses ini
requireAdmin();

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// Validasi CSRF token
$token = $_POST['csrf_token'] ?? null;

if (!verifyCsrfToken(is_string($token) ? $token : null)) {
    setFlash('error', 'Permintaan tidak valid.');
    header('Location: ' . BASE_URL . '/admin/events/index.php');
    exit;
}

// Validasi ID
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    setFlash('error', 'ID event tidak valid.');
    header('Location: ' . BASE_URL . '/admin/events/index.php');
    exit;
}

try {

    // Hapus hanya jika event tidak memiliki booking
    $sql = "DELETE FROM events
            WHERE id = :id
            AND NOT EXISTS (
                SELECT 1
                FROM bookings
                WHERE bookings.event_id = events.id
            )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'id' => $id
    ]);

    // Periksa apakah ada data yang berhasil dihapus
    if ($stmt->rowCount() > 0) {

        setFlash('success', 'Event berhasil dihapus!');

    } else {

        setFlash(
            'error',
            'Event tidak ditemukan atau sudah memiliki pemesanan. '
            . 'Event yang memiliki pemesanan tidak boleh dihapus.'
        );
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    // Error foreign key constraint
    if ((int) ($e->errorInfo[1] ?? 0) === 1451) {

        setFlash(
            'error',
            'Event tidak dapat dihapus karena masih memiliki data terkait. Silakan nonaktifkan event sebagai gantinya.'
        );

    } else {

        setFlash('error', 'Gagal menghapus event.');
    }
}

header('Location: ' . BASE_URL . '/admin/events/index.php');
exit;

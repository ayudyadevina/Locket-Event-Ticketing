
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/event_functions.php';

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

// Validasi ID event
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    setFlash('error', 'ID event tidak valid.');
    header('Location: ' . BASE_URL . '/admin/events/index.php');
    exit;
}

try {

    // Pastikan event tersedia
    $event = getEventById($pdo, $id);

    if (!$event) {
        throw new InvalidArgumentException(
            'Event tidak ditemukan.'
        );
    }

    // Validasi seluruh input
    $data = validateEventInput($pdo, $_POST);

    // Tambahkan ID ke data parameter
    $data['id'] = $id;

    // Query UPDATE
    $sql = "UPDATE events SET
                category_id = :category_id,
                name = :name,
                description = :description,
                location = :location,
                start_date = :start_date,
                end_date = :end_date,
                status = :status
            WHERE id = :id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute($data);

    setFlash('success', 'Event berhasil diperbarui!');

} catch (InvalidArgumentException $e) {

    setFlash('error', $e->getMessage());

} catch (PDOException $e) {

    error_log($e->getMessage());

    setFlash('error', 'Gagal memperbarui event.');

}

// Kembali ke daftar event
header('Location: ' . BASE_URL . '/admin/events/index.php');
exit;


<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/event_functions.php';
require_once __DIR__ . '/../../includes/event_poster.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

$token = $_POST['csrf_token'] ?? null;

if (!verifyCsrfToken(is_string($token) ? $token : null)) {
    setFlash('error', 'Permintaan tidak valid.');

    header('Location: ' . BASE_URL . '/admin/events/index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    setFlash('error', 'ID event tidak valid.');

    header('Location: ' . BASE_URL . '/admin/events/index.php');
    exit;
}

$newPoster = null;

try {

    // Pastikan event tersedia.
    $event = getEventById($pdo, $id);

    if (!$event) {
        throw new InvalidArgumentException(
            'Event tidak ditemukan.'
        );
    }

    // Simpan informasi poster lama.
    $oldPoster = $event['poster'] ?? null;

    // Validasi informasi event.
    $data = validateEventInput($pdo, $_POST);

    // Upload poster baru jika dipilih.
    $newPoster = uploadEventPoster($_FILES['poster'] ?? []);

    // Jika tidak upload poster baru, gunakan poster lama.
    $data['poster'] = $newPoster ?? $oldPoster;

    $data['id'] = $id;

    $sql = "UPDATE events SET
                category_id = :category_id,
                name = :name,
                description = :description,
                poster = :poster,
                location = :location,
                start_date = :start_date,
                end_date = :end_date,
                status = :status
            WHERE id = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($data);

    // Hapus poster lama hanya setelah database berhasil diperbarui.
    if ($newPoster !== null) {
        deleteEventPoster($oldPoster);
    }

    setFlash('success', 'Event berhasil diperbarui!');

} catch (InvalidArgumentException $e) {

    deleteEventPoster($newPoster);

    setFlash('error', $e->getMessage());

} catch (Throwable $e) {

    deleteEventPoster($newPoster);

    error_log($e->getMessage());

    setFlash('error', 'Gagal memperbarui event.');

}

header('Location: ' . BASE_URL . '/admin/events/index.php');
exit;

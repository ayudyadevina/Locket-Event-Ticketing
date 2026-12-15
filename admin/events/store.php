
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
    setFlash('error', 'Permintaan tidak valid. Silakan coba lagi.');
    header('Location: ' . BASE_URL . '/admin/events/index.php');
    exit;
}

$newPoster = null;

try {

    // Validasi informasi event.
    $data = validateEventInput($pdo, $_POST);

    // Upload poster jika dipilih.
    $newPoster = uploadEventPoster($_FILES['poster'] ?? []);

    $data['poster'] = $newPoster;

    $sql = "INSERT INTO events (
                category_id,
                name,
                description,
                poster,
                location,
                start_date,
                end_date,
                status
            )
            VALUES (
                :category_id,
                :name,
                :description,
                :poster,
                :location,
                :start_date,
                :end_date,
                :status
            )";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($data);

    setFlash('success', 'Event berhasil ditambahkan!');

} catch (InvalidArgumentException $e) {

    deleteEventPoster($newPoster);

    setFlash('error', $e->getMessage());

} catch (Throwable $e) {

    deleteEventPoster($newPoster);

    error_log($e->getMessage());

    setFlash('error', 'Gagal menyimpan event. Periksa kembali data dan poster.');

}

header('Location: ' . BASE_URL . '/admin/events/index.php');
exit;

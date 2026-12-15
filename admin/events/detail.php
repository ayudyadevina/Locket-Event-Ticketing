<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/event_functions.php';

requireAdmin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('ID event tidak valid.');
}

$event = getEventById($pdo, $id);

if (!$event) {
    http_response_code(404);
    exit('Event tidak ditemukan.');
}

$layout = 'admin';
$activePage = 'events';
$pageTitle = 'Detail Event | LOCKET';
$extraStyles = ['assets/css/admin-event.css'];
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

try {
    $start = new DateTimeImmutable($event['start_date']);
    $end = new DateTimeImmutable($event['end_date']);
    $dateRange = $start->format('d M Y H:i') . ' – ' . $end->format('d M Y H:i') . ' WIB';
} catch (Throwable $e) {
    $dateRange = 'Jadwal tidak tersedia';
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="event-page">
    <div class="event-page-heading">
        <div>
            <span class="event-eyebrow">MANAJEMEN KONTEN</span>
            <h1>Detail Event</h1>
            <p>Informasi lengkap event yang tersimpan di database.</p>
        </div>
        <a href="<?= $escape(rtrim(BASE_URL, '/') . '/admin/events/index.php') ?>" class="btn btn-outline-dark">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>

    <section class="event-list-section">
        <div class="event-modal-content bg-white p-4 p-md-5">
            <div class="mb-4">
                <span class="event-modal-eyebrow">INFORMASI EVENT</span>
                <h2 class="h3 fw-bold mb-2"><?= $escape($event['name']) ?></h2>
                <span class="event-category"><?= $escape($event['category_name']) ?></span>
            </div>

            <div class="event-detail-list">
                <div class="event-detail-item">
                    <span class="event-detail-label">Status publikasi</span>
                    <div class="event-detail-value"><?= $escape(ucfirst($event['status'])) ?></div>
                </div>
                <div class="event-detail-item">
                    <span class="event-detail-label">Lokasi</span>
                    <div class="event-detail-value"><?= $escape($event['location']) ?></div>
                </div>
                <div class="event-detail-item full">
                    <span class="event-detail-label">Tanggal &amp; waktu</span>
                    <div class="event-detail-value"><?= $escape($dateRange) ?></div>
                </div>
                <div class="event-detail-item full">
                    <span class="event-detail-label">Deskripsi</span>
                    <div class="event-detail-value"><?= nl2br($escape($event['description'] ?? 'Belum ada deskripsi.')) ?></div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="<?= $escape(rtrim(BASE_URL, '/') . '/admin/events/index.php') ?>" class="btn btn-outline-secondary">Kembali ke daftar</a>
                <a href="<?= $escape(rtrim(BASE_URL, '/') . '/admin/events/create.php?id=' . (int) $event['id']) ?>" class="btn btn-locket">
                    <i class="bi bi-pencil-square me-1"></i>Edit Event
                </a>
            </div>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

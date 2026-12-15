<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/event_functions.php';

requireAdmin();

$layout = 'admin';
$activePage = 'events';
$pageTitle = 'Kelola Event | LOCKET';
$adminSearchPlaceholder = 'Cari Event';
$extraStyles = ['assets/css/admin-event.css'];
$extraScripts = ['assets/js/admin-event.js'];

$keyword = isset($_GET['q']) && is_string($_GET['q'])
    ? trim($_GET['q'])
    : '';

$events = [];
$categories = [];
$loadError = null;

try {
    $events = getAllEvents($pdo);
    $categories = getAllEventCategories($pdo);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $loadError = 'Data event gagal dimuat. Periksa koneksi database dan coba lagi.';
}

$success = getFlash('success');
$error = getFlash('error');
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$formatDateRange = static function (array $event): string {
    try {
        $start = new DateTimeImmutable($event['start_date']);
        $end = new DateTimeImmutable($event['end_date']);

        if ($start->format('Y-m-d') === $end->format('Y-m-d')) {
            return $start->format('d M Y') . ' · ' . $start->format('H:i') . '–' . $end->format('H:i') . ' WIB';
        }

        return $start->format('d M Y H:i') . ' – ' . $end->format('d M Y H:i') . ' WIB';
    } catch (Throwable $e) {
        return 'Jadwal tidak tersedia';
    }
};

$getStatus = static function (array $event): array {
    $status = strtolower((string) ($event['status'] ?? ''));

    if ($status === 'draft') {
        return ['label' => 'Draft', 'class' => 'draft'];
    }

    if ($status === 'cancelled') {
        return ['label' => 'Dibatalkan', 'class' => 'cancelled'];
    }

    try {
        $now = new DateTimeImmutable();
        $start = new DateTimeImmutable($event['start_date']);
        $end = new DateTimeImmutable($event['end_date']);

        if ($now < $start) {
            return ['label' => 'Mendatang', 'class' => 'upcoming'];
        }

        if ($now <= $end) {
            return ['label' => 'Berlangsung', 'class' => 'ongoing'];
        }

        return ['label' => 'Selesai', 'class' => 'completed'];
    } catch (Throwable $e) {
        return ['label' => 'Dipublikasikan', 'class' => 'upcoming'];
    }
};

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="event-page">
    <div class="event-page-heading">
        <div>
            <span class="event-eyebrow">MANAJEMEN KONTEN</span>
            <h1>Event</h1>
            <p>Kelola seluruh event yang tersimpan di LOCKET.</p>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= $escape($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i>
            <?= $escape($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <?php if ($loadError): ?>
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i><?= $escape($loadError) ?>
        </div>
    <?php endif; ?>

    <section class="event-list-section" aria-labelledby="eventListTitle">
        <div class="event-list-heading">
            <div>
                <h2 id="eventListTitle">Daftar Event</h2>
                <p>Atur informasi, jadwal, dan status event LOCKET.</p>
            </div>

            <a href="<?= $escape(rtrim(BASE_URL, '/') . '/admin/events/create.php') ?>" class="btn btn-locket event-add-button">
                <i class="bi bi-plus-lg me-2"></i>Tambah Event
            </a>
        </div>

        <div class="event-toolbar">
            <div class="event-content-search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input
                    type="search"
                    class="form-control"
                    id="eventSearch"
                    placeholder="Cari nama event, kategori, atau lokasi..."
                    value="<?= $escape($keyword) ?>"
                    aria-label="Cari event"
                    maxlength="150"
                >
                <button type="button" id="clearEventSearch" class="event-search-clear" aria-label="Hapus pencarian">
                    <i class="bi bi-x-circle"></i>
                </button>
            </div>

            <div class="event-category-filter">
                <label class="visually-hidden" for="categoryFilter">Filter kategori</label>
                <select class="form-select" id="categoryFilter">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"><?= $escape($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="event-table-wrap">
            <div class="table-responsive">
                <table class="table event-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Nama Event</th>
                            <th scope="col">Tanggal &amp; Lokasi</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="eventTableBody">
                        <?php if (!$loadError && empty($events)): ?>
                            <tr id="eventEmptyRow">
                                <td colspan="4" class="event-empty">
                                    <i class="bi bi-calendar-x" aria-hidden="true"></i>
                                    <?= $keyword !== '' ? 'Tidak ada event yang sesuai dengan pencarian.' : 'Belum ada event di database.' ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($events as $event): ?>
                                <?php
                                    $statusInfo = $getStatus($event);
                                    $searchText = strtolower(
                                        $event['name'] . ' ' .
                                        $event['category_name'] . ' ' .
                                        $event['location']
                                    );
                                ?>
                                <tr
                                    class="event-row"
                                    data-search="<?= $escape($searchText) ?>"
                                    data-category="<?= (int) $event['category_id'] ?>"
                                >
                                    <td>
                                        <span class="event-name"><?= $escape($event['name']) ?></span>
                                        <span class="event-category"><?= $escape($event['category_name']) ?></span>
                                    </td>
                                    <td>
                                        <div class="event-date-location">
                                            <span><i class="bi bi-calendar3" aria-hidden="true"></i><?= $escape($formatDateRange($event)) ?></span>
                                            <span><i class="bi bi-geo-alt" aria-hidden="true"></i><?= $escape($event['location']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="event-status <?= $escape($statusInfo['class']) ?>"><?= $escape($statusInfo['label']) ?></span>
                                    </td>
                                    <td>
                                        <div class="event-actions">
                                            <a
                                                href="<?= $escape(rtrim(BASE_URL, '/') . '/admin/events/detail.php?id=' . (int) $event['id']) ?>"
                                                class="event-action-button view"
                                                aria-label="Lihat detail <?= $escape($event['name']) ?>"
                                                title="Lihat detail"
                                            ><i class="bi bi-eye"></i></a>
                                            <a
                                                href="<?= $escape(rtrim(BASE_URL, '/') . '/admin/events/create.php?id=' . (int) $event['id']) ?>"
                                                class="event-action-button edit"
                                                aria-label="Edit <?= $escape($event['name']) ?>"
                                                title="Edit event"
                                            ><i class="bi bi-pencil-square"></i></a>
                                            <form action="<?= $escape(rtrim(BASE_URL, '/') . '/admin/events/delete.php') ?>" method="POST" class="event-delete-form" data-event-name="<?= $escape($event['name']) ?>">
                                                <input type="hidden" name="csrf_token" value="<?= $escape(csrfToken()) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
                                                <button
                                                    type="submit"
                                                    class="event-action-button delete"
                                                    aria-label="Hapus <?= $escape($event['name']) ?>"
                                                    title="Hapus event"
                                                ><i class="bi bi-trash3"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="eventEmptyRow" hidden>
                                <td colspan="4" class="event-empty">
                                    <i class="bi bi-calendar-x" aria-hidden="true"></i>
                                    Tidak ada event yang sesuai dengan pencarianmu.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="event-list-footer">
            <span id="eventCount">Menampilkan <?= count($events) ?> data</span>
            <span class="event-demo-note"><i class="bi bi-database-check me-1"></i>Data tersimpan di database</span>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

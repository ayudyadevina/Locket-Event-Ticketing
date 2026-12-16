
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/event_functions.php';
require_once __DIR__ . '/../../includes/event_poster.php';

requireAdmin();

$event = null;
$isEditing = false;

if (array_key_exists('id', $_GET)) {
    $eventId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if (!$eventId || $eventId < 1) {
        http_response_code(400);
        exit('ID event tidak valid.');
    }

    $event = getEventById($pdo, $eventId);

    if (!$event) {
        http_response_code(404);
        exit('Event tidak ditemukan.');
    }

    $isEditing = true;
}

$layout = 'admin';
$activePage = 'events';
$pageTitle = ($isEditing ? 'Edit Event' : 'Tambah Event') . ' | LOCKET';
$baseUrl = rtrim(BASE_URL, '/');

$extraScripts = [
    'assets/js/event-form-validation.js',
    'assets/js/event-poster-preview.js'
];

$categories = [];
$alertError = null;

try {
    $categories = getAllEventCategories($pdo);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $alertError = 'Gagal memuat kategori event dari database.';
}

$escape = static fn ($value): string =>
    htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$toDateTimeLocal = static function ($value): string {
    if (!$value) return '';

    try {
        return (new DateTimeImmutable($value))->format('Y-m-d\TH:i');
    } catch (Throwable $e) {
        return '';
    }
};

$currentPosterUrl = eventPosterPublicUrl(
    $event['poster'] ?? null
);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

    <div class="lk-admin-header mb-0">
        <h1><?= $isEditing ? 'Edit Event' : 'Tambah Event' ?></h1>

        <p>
            <?= $isEditing
                ? 'Perbarui informasi event yang sudah tersimpan.'
                : 'Lengkapi formulir berikut untuk mempublikasikan event baru di LOCKET.'
            ?>
        </p>
    </div>

    <a href="<?= $baseUrl ?>/admin/events/index.php"
       class="btn btn-outline-dark">
        <i class="bi bi-arrow-left me-1"></i>
        Kembali ke Daftar Event
    </a>

</div>

<?php require __DIR__ . '/../../includes/alert.php'; ?>

<?php if ($alertError): ?>
    <div class="alert alert-danger" role="alert">
        <?= $escape($alertError) ?>
    </div>
<?php endif; ?>

<div class="lk-admin-card">

    <form
        action="<?= $isEditing ? 'update.php' : 'store.php' ?>"
        method="POST"
        enctype="multipart/form-data"
        id="eventForm"
        data-lk-validate="event"
        data-event-form
        novalidate
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= $escape(csrfToken()) ?>"
        >

        <?php if ($isEditing): ?>
            <input
                type="hidden"
                name="id"
                value="<?= (int) $event['id'] ?>"
            >
        <?php endif; ?>

        <div class="row g-3">

            <div class="col-12">

                <label for="eventName" class="form-label fw-semibold">
                    Nama Event <span class="text-danger">*</span>
                </label>

                <input
                    type="text"
                    class="form-control"
                    id="eventName"
                    name="name"
                    maxlength="150"
                    placeholder="Contoh: Soundwave Festival 2027"
                    value="<?= $escape($event['name'] ?? '') ?>"
                    required
                >

                <div class="invalid-feedback">
                    Nama event wajib diisi (maksimal 150 karakter).
                </div>

            </div>

            <div class="col-md-6">

                <label for="eventCategory" class="form-label fw-semibold">
                    Kategori <span class="text-danger">*</span>
                </label>

                <select
                    class="form-select"
                    id="eventCategory"
                    name="category_id"
                    required
                >

                    <option value="">Pilih kategori</option>

                    <?php foreach ($categories as $category): ?>

                        <option
                            value="<?= (int) $category['id'] ?>"
                            <?= (int) ($event['category_id'] ?? 0) === (int) $category['id']
                                ? 'selected'
                                : ''
                            ?>
                        >
                            <?= $escape($category['name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <div class="invalid-feedback">
                    Silakan pilih kategori event.
                </div>

            </div>

            <div class="col-md-6">

                <label for="eventLocation" class="form-label fw-semibold">
                    Lokasi <span class="text-danger">*</span>
                </label>

                <input
                    type="text"
                    class="form-control"
                    id="eventLocation"
                    name="location"
                    maxlength="150"
                    placeholder="Contoh: Surabaya"
                    value="<?= $escape($event['location'] ?? '') ?>"
                    required
                >

                <div class="invalid-feedback">
                    Lokasi event wajib diisi.
                </div>

            </div>

            <div class="col-md-6">

                <label for="eventStart" class="form-label fw-semibold">
                    Tanggal &amp; Waktu Mulai
                    <span class="text-danger">*</span>
                </label>

                <input
                    type="datetime-local"
                    class="form-control"
                    id="eventStart"
                    name="start_date"
                    value="<?= $escape($toDateTimeLocal($event['start_date'] ?? null)) ?>"
                    required
                >

                <div class="invalid-feedback">
                    Tanggal dan waktu mulai wajib diisi.
                </div>

            </div>

            <div class="col-md-6">

                <label for="eventEnd" class="form-label fw-semibold">
                    Tanggal &amp; Waktu Selesai
                    <span class="text-danger">*</span>
                </label>

                <input
                    type="datetime-local"
                    class="form-control"
                    id="eventEnd"
                    name="end_date"
                    value="<?= $escape($toDateTimeLocal($event['end_date'] ?? null)) ?>"
                    required
                >

                <div class="invalid-feedback">
                    Tanggal selesai wajib diisi dan harus setelah tanggal mulai.
                </div>

            </div>

            <div class="col-md-6">

                <label for="eventStatus" class="form-label fw-semibold">
                    Status Publikasi <span class="text-danger">*</span>
                </label>

                <select
                    class="form-select"
                    id="eventStatus"
                    name="status"
                    required
                >

                    <option value="published"
                        <?= ($event['status'] ?? 'published') === 'published'
                            ? 'selected'
                            : ''
                        ?>>
                        Dipublikasikan
                    </option>

                    <option value="draft"
                        <?= ($event['status'] ?? '') === 'draft'
                            ? 'selected'
                            : ''
                        ?>>
                        Draft
                    </option>

                    <option value="cancelled"
                        <?= ($event['status'] ?? '') === 'cancelled'
                            ? 'selected'
                            : ''
                        ?>>
                        Dibatalkan
                    </option>

                </select>

            </div>

            <!-- POSTER EVENT -->

            <div class="col-12">

                <label for="eventPoster" class="form-label fw-semibold">
                    Poster Event
                </label>

                <input
                    type="file"
                    class="form-control"
                    id="eventPoster"
                    name="poster"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    data-poster-input
                >

                <small class="text-muted d-block mt-2">
                    Format JPG, PNG, atau WEBP. Maksimal 5 MB.
                </small>

                <?php if ($isEditing): ?>
                    <small class="text-muted d-block">
                        Kosongkan jika tidak ingin mengganti poster lama.
                    </small>
                <?php endif; ?>

                <div
                    class="mt-3"
                    id="posterPreviewContainer"
                    data-poster-preview-container
                    <?= $currentPosterUrl === '' ? 'hidden' : '' ?>
                >

                    <p class="fw-semibold mb-2">
                        Preview Poster
                    </p>

                    <img
                        src="<?= $escape($currentPosterUrl) ?>"
                        alt="Preview poster event"
                        id="posterPreviewImage"
                        data-poster-preview-image
                        style="
                            display:block;
                            max-width:260px;
                            max-height:360px;
                            width:auto;
                            height:auto;
                            object-fit:contain;
                            border:1px solid #ddd;
                            border-radius:10px;
                            padding:5px;
                        "
                    >

                </div>

            </div>

            <div class="col-12">

                <label for="eventDescription" class="form-label fw-semibold">
                    Deskripsi Event
                </label>

                <textarea
                    class="form-control"
                    id="eventDescription"
                    name="description"
                    rows="4"
                    placeholder="Tuliskan informasi lengkap mengenai acara..."
                    maxlength="65535"
                ><?= $escape($event['description'] ?? '') ?></textarea>

            </div>

        </div>

        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4 pt-3 border-top">

            <a
                href="<?= $baseUrl ?>/admin/events/index.php"
                class="btn btn-outline-secondary px-4"
            >
                Batal
            </a>

            <button type="submit" class="btn btn-locket px-4">

                <i class="bi bi-check2-circle me-1"></i>

                <?= $isEditing ? 'Simpan Perubahan' : 'Simpan Event' ?>

            </button>

        </div>

    </form>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

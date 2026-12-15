<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/event_functions.php';

// Hanya admin yang boleh mengakses halaman tambah event (NFR-06)
requireAdmin();

$layout = 'admin';
$activePage = 'events';
$pageTitle = 'Tambah Event | LOCKET';
$baseUrl = rtrim(BASE_URL, '/');

$categories = [];
$alertError = null;

try {
    $categories = getAllEventCategories($pdo);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $alertError = 'Gagal memuat kategori event dari database.';
}

$extraScripts = is_array($extraScripts ?? null)
    ? $extraScripts
    : [];

$extraScripts[] = 'assets/js/event-form-validation.js';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="lk-admin-header mb-0">
        <h1>Tambah Event</h1>
        <p>Lengkapi formulir berikut untuk mempublikasikan event baru di LOCKET.</p>
    </div>
    <a href="<?= $baseUrl ?>/admin/events/index.php" class="btn btn-outline-dark">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Event
    </a>
</div>

<?php require __DIR__ . '/../../includes/alert.php'; ?>

<div class="lk-admin-card">
    <!-- Form sesuai kontrak Catatan FE-BE: action store.php, method POST -->
    <form
        action="store.php"
        method="POST"
        id="createEventForm"
        data-lk-validate="event"
        novalidate
        data-event-form
    >
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
        >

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
                    required
                >
                <div class="invalid-feedback">Nama event wajib diisi (maksimal 150 karakter).</div>
            </div>

            <div class="col-md-6">
                <label for="eventCategory" class="form-label fw-semibold">
                    Kategori <span class="text-danger">*</span>
                </label>
                <select class="form-select" id="eventCategory" name="category_id" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>">
                            <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback">Silakan pilih kategori event.</div>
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
                    required
                >
                <div class="invalid-feedback">Lokasi event wajib diisi (maksimal 150 karakter).</div>
            </div>

            <div class="col-md-6">
                <label for="eventStart" class="form-label fw-semibold">
                    Tanggal &amp; Waktu Mulai <span class="text-danger">*</span>
                </label>
                <input
                    type="datetime-local"
                    class="form-control"
                    id="eventStart"
                    name="start_date"
                    required
                >
                <div class="invalid-feedback">Tanggal dan waktu mulai wajib diisi.</div>
            </div>

            <div class="col-md-6">
                <label for="eventEnd" class="form-label fw-semibold">
                    Tanggal &amp; Waktu Selesai <span class="text-danger">*</span>
                </label>
                <input
                    type="datetime-local"
                    class="form-control"
                    id="eventEnd"
                    name="end_date"
                    required
                >
                <div class="invalid-feedback">Tanggal selesai wajib diisi dan harus setelah tanggal mulai.</div>
            </div>

            <div class="col-md-6">
                <label for="eventStatus" class="form-label fw-semibold">
                    Status Publikasi <span class="text-danger">*</span>
                </label>
                <select class="form-select" id="eventStatus" name="status" required>
                    <option value="published" selected>Dipublikasikan</option>
                    <option value="draft">Draft</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
                <div class="invalid-feedback">Status event wajib dipilih.</div>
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
                ></textarea>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4 pt-3 border-top">
            <a href="<?= $baseUrl ?>/admin/events/index.php" class="btn btn-outline-secondary px-4">Batal</a>
            <button type="submit" class="btn btn-locket px-4">
                <i class="bi bi-check2-circle me-1"></i>Simpan Event
            </button>
        </div>
    </form>
</div>

$extraScripts = is_array($extraScripts ?? null)
    ? $extraScripts
    : [];

$extraScripts[] = 'assets/js/event-form-validation.js';

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

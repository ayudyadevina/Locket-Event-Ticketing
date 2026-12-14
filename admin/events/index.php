<?php

require_once __DIR__ . '/../../includes/auth.php';

// Halaman pengelolaan event hanya untuk admin.
requireAdmin();

$layout = 'admin';
$activePage = 'events';
$pageTitle = 'Kelola Event | LOCKET';
$adminSearchPlaceholder = 'Cari Event';
$extraStyles = ['assets/css/admin-events.css'];

$initialKeyword = isset($_GET['q']) && is_string($_GET['q'])
    ? trim($_GET['q'])
    : '';

$success = getFlash('success');
$error = getFlash('error');

require_once __DIR__ . '/../../includes/header.php';

?>

<div class="event-page">

    <div class="event-page-heading">
        <div>
            <span class="event-eyebrow">MANAJEMEN KONTEN</span>
            <h1>Event</h1>
            <p>Kelola seluruh event yang tersedia di LOCKET.</p>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i>
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <div id="eventFeedback" class="mb-3" aria-live="polite"></div>

    <section class="event-list-section" aria-labelledby="eventListTitle">

        <div class="event-list-heading">
            <div>
                <h2 id="eventListTitle">Daftar Event</h2>
                <p>Atur informasi, jadwal, dan status event LOCKET.</p>
            </div>

            <button
                type="button"
                class="btn btn-locket event-add-button"
                id="addEventButton"
                data-bs-toggle="modal"
                data-bs-target="#eventModal"
            >
                <i class="bi bi-plus-lg me-2"></i>Tambah Event
            </button>
        </div>

        <div class="event-toolbar">
            <div class="event-content-search">
                <i class="bi bi-search"></i>
                <input
                    type="search"
                    class="form-control"
                    id="eventSearch"
                    placeholder="Cari nama event..."
                    value="<?= htmlspecialchars($initialKeyword, ENT_QUOTES, 'UTF-8') ?>"
                    aria-label="Cari nama event"
                >
                <button type="button" id="clearEventSearch" class="event-search-clear" aria-label="Hapus pencarian">
                    <i class="bi bi-x-circle"></i>
                </button>
            </div>

            <div class="event-category-filter">
                <label class="visually-hidden" for="categoryFilter">Filter kategori</label>
                <select class="form-select" id="categoryFilter">
                    <option value="">Semua Kategori</option>
                    <option value="Musik">Musik</option>
                    <option value="Seminar">Seminar</option>
                    <option value="Olahraga">Olahraga</option>
                    <option value="Pameran">Pameran</option>
                    <option value="Kuliner">Kuliner</option>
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
                        <tr>
                            <td colspan="4" class="event-loading">Memuat daftar event...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="event-list-footer">
            <span id="eventCount">Menampilkan 0 data</span>
            <span class="event-demo-note"><i class="bi bi-info-circle me-1"></i>Data demonstrasi (belum tersimpan ke database)</span>
        </div>

    </section>
</div>

<!-- Modal tambah dan edit event -->
<div class="modal fade" id="eventModal" tabindex="-1" aria-labelledby="eventModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content event-modal-content">
            <form id="eventForm" novalidate>
                <div class="modal-header">
                    <div>
                        <span class="event-modal-eyebrow">FORMULIR EVENT</span>
                        <h2 class="modal-title" id="eventModalTitle">Tambah Event</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="eventId">

                    <div class="row g-3">
                        <div class="col-12">
                            <label for="eventName" class="form-label">Nama Event <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="eventName" maxlength="150" placeholder="Contoh: Konser Musik Senja" required>
                            <div class="invalid-feedback">Nama event wajib diisi.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="eventCategory" class="form-label">Kategori <span class="text-danger">*</span></label>
                            <select class="form-select" id="eventCategory" required>
                                <option value="">Pilih kategori</option>
                                <option value="Musik">Musik</option>
                                <option value="Seminar">Seminar</option>
                                <option value="Olahraga">Olahraga</option>
                                <option value="Pameran">Pameran</option>
                                <option value="Kuliner">Kuliner</option>
                            </select>
                            <div class="invalid-feedback">Silakan pilih kategori event.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="eventLocation" class="form-label">Lokasi <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="eventLocation" maxlength="150" placeholder="Contoh: Surabaya" required>
                            <div class="invalid-feedback">Lokasi event wajib diisi.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="eventStart" class="form-label">Tanggal &amp; Waktu Mulai <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="eventStart" required>
                            <div class="invalid-feedback">Tanggal mulai wajib diisi.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="eventEnd" class="form-label">Tanggal &amp; Waktu Selesai <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="eventEnd" required>
                            <div class="invalid-feedback" id="eventEndFeedback">Tanggal selesai wajib diisi dan harus setelah tanggal mulai.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="eventStatus" class="form-label">Status Publikasi</label>
                            <select class="form-select" id="eventStatus" required>
                                <option value="published">Dipublikasikan</option>
                                <option value="draft">Draft</option>
                                <option value="cancelled">Dibatalkan</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="eventDescription" class="form-label">Deskripsi Event</label>
                            <textarea class="form-control" id="eventDescription" rows="4" placeholder="Tuliskan informasi singkat mengenai event..."></textarea>
                        </div>
                    </div>

                    <p class="event-form-required"><span class="text-danger">*</span> Wajib diisi.</p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light event-cancel-button" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-locket" id="saveEventButton">
                        <i class="bi bi-check2 me-1"></i>Simpan Event
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal detail event -->
<div class="modal fade" id="detailEventModal" tabindex="-1" aria-labelledby="detailEventTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content event-modal-content">
            <div class="modal-header">
                <div>
                    <span class="event-modal-eyebrow">INFORMASI EVENT</span>
                    <h2 class="modal-title" id="detailEventTitle">Detail Event</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="detailEventBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light event-cancel-button" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal konfirmasi hapus -->
<div class="modal fade" id="deleteEventModal" tabindex="-1" aria-labelledby="deleteEventTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content event-modal-content">
            <div class="modal-body text-center p-4">
                <div class="delete-event-icon"><i class="bi bi-trash3"></i></div>
                <h2 class="delete-event-title" id="deleteEventTitle">Hapus Event?</h2>
                <p class="delete-event-message">Kamu yakin ingin menghapus <strong id="deleteEventName">event ini</strong> dari daftar demonstrasi?</p>
                <div class="d-flex gap-2 mt-4">
                    <button type="button" class="btn btn-light flex-fill event-cancel-button" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger flex-fill" id="confirmDeleteEvent">Ya, Hapus</button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = ['assets/js/admin-events.js'];
require_once __DIR__ . '/../../includes/footer.php';
?>

<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/booking_functions.php';

// Ambil dan validasi event terlebih dahulu
$eventId = validateTicketId($_GET['event_id'] ?? null);

$event = $eventId
    ? getBookableEvent($pdo, $eventId)
    : null;

if (!$event) {
    http_response_code(404);
    exit('Event tidak ditemukan atau tidak tersedia.');
}

// Jika pengunjung belum login, simpan tujuan pemesanan
if (!isLoggedIn()) {

    $_SESSION['_intended_booking'] = [
        'event_id' => $eventId,
        'created_at' => time()
    ];

    setFlash(
        'error',
        'Silakan login terlebih dahulu untuk memesan tiket.'
    );

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// Pastikan yang login adalah customer, bukan admin
requireRole('user');

$user = currentUser();
$contact = getUserContact($pdo, (int) $user['id']);
$tickets = getAdminTicketTypesByEventId($pdo, $eventId);

$error = getFlash('error');
$success = getFlash('success');

$layout = 'public';
$pageTitle = 'Pesan Tiket | LOCKET';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4 py-lg-5" style="max-width: 820px;">
    <a href="<?= h(BASE_URL . '/event-detail.php?id=' . (int) $eventId) ?>" class="btn btn-sm btn-outline-secondary mb-3">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Detail Event
    </a>

    <h1 class="h3 fw-bold mb-3">Pilih Pesananmu</h1>

    <div class="card border mb-4">
        <div class="card-body">
            <h2 class="h5 fw-bold mb-2"><?= h($event['name']) ?></h2>
            <div class="text-muted small">
                <div><i class="bi bi-calendar-event me-2"></i><?= h($event['start_date']) ?> s/d <?= h($event['end_date']) ?></div>
                <div><i class="bi bi-geo-alt me-2"></i><?= h($event['location']) ?></div>
            </div>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success" role="alert"><?= h($success) ?></div>
    <?php endif; ?>

    <!-- DATA PEMESAN (hanya ditampilkan) -->
    <div class="card border mb-4">
        <div class="card-header bg-light fw-semibold">Data Pemesan</div>
        <div class="card-body">
            <div class="row g-2 small">
                <div class="col-md-4"><span class="text-muted d-block">Nama</span><strong><?= h($contact['name'] ?? '-') ?></strong></div>
                <div class="col-md-4"><span class="text-muted d-block">Email</span><strong><?= h($contact['email'] ?? '-') ?></strong></div>
                <div class="col-md-4"><span class="text-muted d-block">WhatsApp</span><strong><?= h($contact['whatsapp'] ?: '-') ?></strong></div>
            </div>
        </div>
    </div>

    <!-- FORM PEMESANAN -->
    <?php if (empty($tickets)): ?>
        <div class="alert alert-info">Belum ada jenis tiket untuk event ini.</div>
    <?php else: ?>
        <form action="<?= h(BASE_URL . '/booking/store.php') ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="event_id" value="<?= (int) $eventId ?>">

            <div class="vstack gap-3 mb-3">
                <?php foreach ($tickets as $ticket): ?>
                    <?php
                        $remaining = max(0, (int) $ticket['remaining_quota']);
                        $maxQty = min($remaining, BOOKING_MAX_QUANTITY);
                    ?>
                    <div class="card border">
                        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div>
                                <span class="badge <?= $remaining > 0 ? 'text-bg-success' : 'text-bg-secondary' ?> mb-2">
                                    <?= $remaining > 0 ? 'On Sale' : 'Sold Out' ?>
                                </span>
                                <h3 class="h5 fw-bold mb-1"><?= h($ticket['name']) ?></h3>
                                <div class="fw-semibold text-primary">
                                    Rp<?= number_format((float) $ticket['price'], 2, ',', '.') ?>
                                </div>
                                <?php if ($remaining > 0): ?>
                                    <div class="small text-muted mt-1">Sisa kuota: <?= $remaining ?></div>
                                <?php endif; ?>
                            </div>

                            <?php if ($remaining > 0): ?>
                                <div style="width: 130px;">
                                    <label for="qty_<?= (int) $ticket['id'] ?>" class="form-label small mb-1">Jumlah</label>
                                    <input
                                        type="number"
                                        id="qty_<?= (int) $ticket['id'] ?>"
                                        class="form-control"
                                        name="qty[<?= (int) $ticket['id'] ?>]"
                                        value="0"
                                        min="0"
                                        max="<?= $maxQty ?>"
                                        step="1"
                                    >
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="small text-muted">Maksimal <?= BOOKING_MAX_QUANTITY ?> tiket per pemesanan.</span>
                <button type="submit" class="btn btn-locket px-4">Beli Sekarang</button>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
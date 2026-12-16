<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/booking_functions.php';

requireRole('user');

$bookingId = validateTicketId($_GET['id'] ?? null);
$user = currentUser();

// Hanya booking milik user yang sedang login
$booking = $bookingId
    ? getUserBooking($pdo, $bookingId, (int) $user['id'])
    : null;

if (!$booking) {
    http_response_code(404);
    exit('Pemesanan tidak ditemukan.');
}

$details = getBookingDetails($pdo, $bookingId);

$success = getFlash('success');

$layout = 'public';
$pageTitle = 'Detail Pesanan | LOCKET';
require_once __DIR__ . '/../includes/header.php';

$statusBadgeClass = match ($booking['status']) {
    'Paid' => 'text-bg-success',
    'Cancelled' => 'text-bg-danger',
    default => 'text-bg-warning',
};
?>

<div class="container py-4 py-lg-5" style="max-width: 820px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 fw-bold mb-0">Detail Pesanan</h1>
        <a href="<?= h(BASE_URL . '/user/dashboard.php') ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Pesanan Saya
        </a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success" role="alert"><?= h($success) ?></div>
    <?php endif; ?>

    <div class="card border mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <div class="small text-muted">Kode Pemesanan</div>
                    <div class="h5 fw-bold text-primary mb-0"><?= h($booking['booking_code']) ?></div>
                </div>
                <span class="badge <?= h($statusBadgeClass) ?>"><?= h($booking['status']) ?></span>
            </div>
            <div class="small text-muted mb-3">Tanggal pesan: <?= h($booking['booking_date']) ?></div>

            <h2 class="h5 fw-bold mb-1"><?= h($booking['event_name']) ?></h2>
            <div class="small text-muted">
                <div><i class="bi bi-calendar-event me-2"></i><?= h($booking['start_date']) ?> s/d <?= h($booking['end_date']) ?></div>
                <div><i class="bi bi-geo-alt me-2"></i><?= h($booking['location']) ?></div>
            </div>
        </div>
    </div>

    <div class="card border mb-4">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Jenis Tiket</th>
                        <th class="text-center">Jumlah</th>
                        <th class="text-end">Harga</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($details as $detail): ?>
                        <tr>
                            <td class="fw-semibold"><?= h($detail['ticket_name']) ?></td>
                            <td class="text-center"><?= (int) $detail['quantity'] ?></td>
                            <td class="text-end">Rp<?= number_format((float) $detail['price'], 2, ',', '.') ?></td>
                            <td class="text-end fw-semibold">Rp<?= number_format((float) $detail['subtotal'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <th colspan="3" class="text-end">Total Bayar</th>
                        <th class="text-end text-primary fs-6">
                            Rp<?= number_format((float) $booking['total_amount'], 2, ',', '.') ?>
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <?php if ($booking['status'] === 'Pending'): ?>
        <div class="alert alert-warning mb-4">
            <i class="bi bi-clock-history me-2"></i>
            Pemesanan menunggu verifikasi admin. Simpan kode pemesananmu.
        </div>
    <?php endif; ?>

    <div class="d-flex gap-2">
        <a href="<?= h(BASE_URL . '/index.php') ?>" class="btn btn-locket">Kembali ke Beranda</a>
        <a href="<?= h(BASE_URL . '/user/dashboard.php') ?>" class="btn btn-outline-primary">Lihat Semua Pesanan</a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
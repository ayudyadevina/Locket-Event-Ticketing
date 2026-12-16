<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/booking_functions.php';

requireRole('user');

$user = currentUser();
$statusFilter = isset($_GET['status']) && is_string($_GET['status'])
    ? trim($_GET['status'])
    : '';

if (!in_array($statusFilter, ['', 'Pending', 'Paid', 'Cancelled'], true)) {
    $statusFilter = '';
}

$bookings = [];
$dbError = null;

try {
    $bookings = getUserBookings($pdo, (int) $user['id'], $statusFilter);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $dbError = 'Gagal mengambil riwayat pemesanan.';
}

$layout = 'public';
$pageTitle = 'Pesanan Saya | LOCKET';

function userBookingBadge(string $status): array
{
    return match ($status) {
        'Paid' => ['Terkonfirmasi', 'text-bg-success'],
        'Cancelled' => ['Dibatalkan', 'text-bg-danger'],
        default => ['Menunggu Verifikasi', 'text-bg-warning'],
    };
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Pesanan Saya</h1>
            <p class="text-muted mb-0">Pantau status pemesanan tiket event Anda.</p>
        </div>

        <form method="GET" action="<?= h(BASE_URL . '/user/dashboard.php') ?>" class="d-flex gap-2">
            <select name="status" class="form-select" onchange="this.form.submit()" aria-label="Filter status">
                <option value="">Semua Status</option>
                <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                <option value="Paid" <?= $statusFilter === 'Paid' ? 'selected' : '' ?>>Terkonfirmasi</option>
                <option value="Cancelled" <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
        </form>
    </div>

    <?php if ($dbError): ?>
        <div class="alert alert-danger" role="alert"><?= h($dbError) ?></div>
    <?php endif; ?>

    <?php if (empty($bookings)): ?>
        <div class="border rounded p-5 text-center bg-light">
            <i class="bi bi-ticket-perforated fs-1 text-muted d-block mb-2"></i>
            <h2 class="h5 fw-bold">Belum ada pemesanan</h2>
            <p class="text-muted mb-3">Jelajahi event seru dan pesan tiket pertamamu sekarang.</p>
            <a href="<?= h(BASE_URL . '/index.php') ?>" class="btn btn-locket">Jelajahi Event</a>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($bookings as $booking): ?>
                <?php [$statusLabel, $badgeClass] = userBookingBadge($booking['status']); ?>
                <div class="col-12">
                    <div class="card border">
                        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="fw-bold text-primary"><?= h($booking['booking_code']) ?></span>
                                    <span class="badge <?= h($badgeClass) ?>"><?= h($statusLabel) ?></span>
                                </div>
                                <h2 class="h5 fw-bold mb-1"><?= h($booking['event_name']) ?></h2>
                                <div class="small text-muted">
                                    <i class="bi bi-calendar-event me-1"></i><?= h($booking['start_date']) ?>
                                    <span class="mx-2">|</span>
                                    <i class="bi bi-geo-alt me-1"></i><?= h($booking['location']) ?>
                                    <span class="mx-2">|</span>
                                    <?= (int) $booking['total_tickets'] ?> tiket
                                </div>
                            </div>

                            <div class="text-md-end">
                                <div class="small text-muted">Total Bayar</div>
                                <div class="h5 fw-bold mb-2">
                                    Rp<?= number_format((float) $booking['total_amount'], 2, ',', '.') ?>
                                </div>
                                <a
                                    href="<?= h(BASE_URL . '/booking/confirmation.php?id=' . (int) $booking['id']) ?>"
                                    class="btn btn-sm btn-outline-primary"
                                >
                                    Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

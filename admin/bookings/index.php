<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/booking_functions.php';

requireAdmin();

$layout = 'admin';
$activePage = 'bookings';
$pageTitle = 'Kelola Pemesanan | LOCKET';
$adminSearchPlaceholder = 'Cari kode, nama, atau event...';

$keyword = isset($_GET['q']) && is_string($_GET['q'])
    ? trim($_GET['q'])
    : '';

if (mb_strlen($keyword) > 150) {
    $keyword = mb_substr($keyword, 0, 150);
}

$statusFilter = isset($_GET['status']) && is_string($_GET['status'])
    ? trim($_GET['status'])
    : '';

if (!in_array($statusFilter, ['', 'Pending', 'Paid', 'Cancelled'], true)) {
    $statusFilter = '';
}

$detailId = validateTicketId($_GET['detail_id'] ?? null);

$bookings = [];
$selectedBooking = null;
$selectedDetails = [];
$dbError = null;

try {
    $bookings = getAdminBookings($pdo, $keyword, $statusFilter);

    if ($detailId > 0) {
        $selectedBooking = getAdminBookingById($pdo, $detailId);
        if ($selectedBooking) {
            $selectedDetails = getBookingDetails($pdo, $detailId);
        }
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    $dbError = 'Gagal mengambil data pemesanan.';
}

$success = getFlash('success');
$error = getFlash('error');

function bookingStatusBadge(string $status): array
{
    return match ($status) {
        'Paid' => ['Terkonfirmasi', 'text-bg-success'],
        'Cancelled' => ['Dibatalkan', 'text-bg-danger'],
        default => ['Menunggu', 'text-bg-warning'],
    };
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Kelola Pemesanan</h1>
            <p class="text-muted mb-0">Verifikasi pembayaran dan pantau seluruh pemesanan tiket.</p>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= h($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <?php if ($error || $dbError): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i><?= h($error ?: $dbError) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <?php if ($selectedBooking): ?>
        <?php [$detailLabel, $detailBadge] = bookingStatusBadge($selectedBooking['status']); ?>
        <div class="card border-dark mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <div>
                    <strong>Detail Pemesanan: <?= h($selectedBooking['booking_code']) ?></strong>
                    <span class="badge <?= h($detailBadge) ?> ms-2"><?= h($detailLabel) ?></span>
                </div>
                <a href="<?= h(BASE_URL . '/admin/bookings/index.php') ?>" class="btn btn-sm btn-outline-secondary">
                    Tutup Detail
                </a>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="small text-muted">Pelanggan</div>
                        <div class="fw-semibold"><?= h($selectedBooking['customer_name']) ?></div>
                        <div class="small"><?= h($selectedBooking['customer_email']) ?></div>
                        <div class="small">WhatsApp: <?= h($selectedBooking['customer_whatsapp'] ?: '-') ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Event</div>
                        <div class="fw-semibold"><?= h($selectedBooking['event_name']) ?></div>
                        <div class="small"><?= h($selectedBooking['location']) ?></div>
                        <div class="small">Tanggal pesan: <?= h($selectedBooking['booking_date']) ?></div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Jenis Tiket</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-end">Harga</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($selectedDetails as $detail): ?>
                                <tr>
                                    <td><?= h($detail['ticket_name']) ?></td>
                                    <td class="text-center"><?= (int) $detail['quantity'] ?></td>
                                    <td class="text-end">Rp<?= number_format((float) $detail['price'], 2, ',', '.') ?></td>
                                    <td class="text-end">Rp<?= number_format((float) $detail['subtotal'], 2, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Total Bayar</th>
                                <th class="text-end">Rp<?= number_format((float) $selectedBooking['total_amount'], 2, ',', '.') ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filter & Search -->
    <form method="GET" action="<?= h(BASE_URL . '/admin/bookings/index.php') ?>" class="row g-2 align-items-center mb-3">
        <div class="col-md-5">
            <input
                type="search"
                name="q"
                class="form-control"
                placeholder="Cari kode booking, nama, email, atau event..."
                value="<?= h($keyword) ?>"
                maxlength="150"
            >
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Menunggu (Pending)</option>
                <option value="Paid" <?= $statusFilter === 'Paid' ? 'selected' : '' ?>>Terkonfirmasi (Paid)</option>
                <option value="Cancelled" <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>>Dibatalkan (Cancelled)</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-locket">Filter</button>
            <?php if ($keyword !== '' || $statusFilter !== ''): ?>
                <a href="<?= h(BASE_URL . '/admin/bookings/index.php') ?>" class="btn btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Tabel Pemesanan -->
    <div class="card border-dark">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kode Booking</th>
                        <th>Pelanggan</th>
                        <th>Event</th>
                        <th class="text-center">Tiket</th>
                        <th class="text-end">Total</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bookings)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Tidak ada data pemesanan yang sesuai.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $booking): ?>
                            <?php [$statusLabel, $badgeClass] = bookingStatusBadge($booking['status']); ?>
                            <tr>
                                <td>
                                    <span class="fw-semibold"><?= h($booking['booking_code']) ?></span>
                                    <div class="small text-muted"><?= h($booking['booking_date']) ?></div>
                                </td>
                                <td>
                                    <div><?= h($booking['customer_name']) ?></div>
                                    <div class="small text-muted"><?= h($booking['customer_email']) ?></div>
                                </td>
                                <td><?= h($booking['event_name']) ?></td>
                                <td class="text-center"><?= (int) $booking['total_tickets'] ?></td>
                                <td class="text-end">Rp<?= number_format((float) $booking['total_amount'], 2, ',', '.') ?></td>
                                <td>
                                    <span class="badge <?= h($badgeClass) ?>"><?= h($statusLabel) ?></span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a
                                            href="<?= h(BASE_URL . '/admin/bookings/index.php?detail_id=' . (int) $booking['id']) ?>"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Lihat detail"
                                        >
                                            <i class="bi bi-eye"></i>
                                        </a>

                                        <?php if ($booking['status'] === 'Pending'): ?>
                                            <form
                                                method="POST"
                                                action="<?= h(BASE_URL . '/admin/bookings/update-status.php') ?>"
                                                onsubmit="return confirm('Konfirmasi pembayaran untuk <?= h($booking['booking_code']) ?>?');"
                                            >
                                                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $booking['id'] ?>">
                                                <input type="hidden" name="status" value="Paid">
                                                <button type="submit" class="btn btn-sm btn-success" title="Konfirmasi bayar">
                                                    <i class="bi bi-check2"></i> Konfirmasi
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($booking['status'] !== 'Cancelled'): ?>
                                            <form
                                                method="POST"
                                                action="<?= h(BASE_URL . '/admin/bookings/update-status.php') ?>"
                                                onsubmit="return confirm('Batalkan pemesanan <?= h($booking['booking_code']) ?>? Kuota tiket akan dikembalikan.');"
                                            >
                                                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $booking['id'] ?>">
                                                <input type="hidden" name="status" value="Cancelled">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Batalkan pemesanan">
                                                    <i class="bi bi-x-lg"></i> Batalkan
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

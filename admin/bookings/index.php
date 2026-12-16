<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/booking_functions.php';

requireAdmin();

$layout = 'admin';
$activePage = 'bookings';
$pageTitle = 'Kelola Pemesanan | LOCKET';
$extraStyles = ['assets/css/admin-bookings.css'];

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

$eventFilter = validateTicketId($_GET['event_id'] ?? null);
$detailId = validateTicketId($_GET['detail_id'] ?? null);

$bookings = [];
$events = [];
$selectedBooking = null;
$selectedDetails = [];

$stats = [
    'total' => 0,
    'paid' => 0,
    'pending' => 0,
    'cancelled' => 0
];

$dbError = null;

try {

    // Ambil daftar event untuk filter
    $eventStmt = $pdo->query(
        "SELECT id, name
         FROM events
         ORDER BY start_date DESC"
    );

    $events = $eventStmt->fetchAll();

    // Statistik semua pemesanan
    $statsStmt = $pdo->query(
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(status = 'Paid'), 0) AS paid,
            COALESCE(SUM(status = 'Pending'), 0) AS pending,
            COALESCE(SUM(status = 'Cancelled'), 0) AS cancelled
         FROM bookings"
    );

    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

    // Daftar booking dengan filter
    $bookings = getAdminBookings(
        $pdo,
        $keyword,
        $statusFilter,
        $eventFilter
    );

    // Detail booking
    if ($detailId > 0) {

        $selectedBooking = getAdminBookingById(
            $pdo,
            $detailId
        );

        if ($selectedBooking) {
            $selectedDetails = getBookingDetails(
                $pdo,
                $detailId
            );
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
        'Paid' => ['Terkonfirmasi', 'booking-status-paid'],
        'Cancelled' => ['Dibatalkan', 'booking-status-cancelled'],
        default => ['Menunggu', 'booking-status-pending']
    };
}

function bookingRupiah($amount): string
{
    return 'Rp ' . number_format(
        (float) $amount,
        0,
        ',',
        '.'
    );
}

require_once __DIR__ . '/../../includes/header.php';

?>

<div class="booking-management-page" id="booking-management-page">

    <!-- PAGE HEADER -->
    <div class="booking-page-header">

        <div>
            <h1>Kelola Pemesanan</h1>

            <p>
                Pantau, verifikasi, dan kelola seluruh
                pemesanan tiket LOCKET.
            </p>
        </div>

        <div class="booking-header-icon">
            <i class="bi bi-receipt-cutoff"></i>
        </div>

    </div>


    <!-- ALERT -->
    <?php if ($success): ?>

        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= h($success) ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>
        </div>

    <?php endif; ?>


    <?php if ($error || $dbError): ?>

        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-circle-fill me-2"></i>
            <?= h($error ?: $dbError) ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>
        </div>

    <?php endif; ?>


    <!-- STATISTICS -->
    <div class="booking-stats-grid">

        <div class="booking-stat-card">

            <div class="booking-stat-icon icon-total">
                <i class="bi bi-receipt"></i>
            </div>

            <div>
                <p>Total Pemesanan</p>
                <h3><?= number_format((int) $stats['total']) ?></h3>
            </div>

        </div>


        <div class="booking-stat-card">

            <div class="booking-stat-icon icon-paid">
                <i class="bi bi-check-circle"></i>
            </div>

            <div>
                <p>Terkonfirmasi</p>
                <h3><?= number_format((int) $stats['paid']) ?></h3>
            </div>

        </div>


        <div class="booking-stat-card">

            <div class="booking-stat-icon icon-pending">
                <i class="bi bi-clock-history"></i>
            </div>

            <div>
                <p>Menunggu</p>
                <h3><?= number_format((int) $stats['pending']) ?></h3>
            </div>

        </div>


        <div class="booking-stat-card">

            <div class="booking-stat-icon icon-cancelled">
                <i class="bi bi-x-circle"></i>
            </div>

            <div>
                <p>Dibatalkan</p>
                <h3><?= number_format((int) $stats['cancelled']) ?></h3>
            </div>

        </div>

    </div>


    <!-- DETAIL BOOKING -->
    <?php if ($selectedBooking): ?>

        <?php
        [$detailLabel, $detailBadge] =
            bookingStatusBadge($selectedBooking['status']);
        ?>

        <div class="booking-detail-card">

            <div class="booking-detail-header">

                <div>
                    <span class="booking-section-label">
                        DETAIL PEMESANAN
                    </span>

                    <h4>
                        <?= h($selectedBooking['booking_code']) ?>
                    </h4>

                    <span class="booking-status <?= h($detailBadge) ?>">
                        <?= h($detailLabel) ?>
                    </span>
                </div>

                <a
                    href="<?= h(BASE_URL . '/admin/bookings/index.php') ?>"
                    class="btn btn-outline-secondary btn-sm"
                >
                    <i class="bi bi-x-lg me-1"></i>
                    Tutup
                </a>

            </div>


            <div class="booking-detail-info">

                <div>
                    <span>Pelanggan</span>

                    <strong>
                        <?= h($selectedBooking['customer_name']) ?>
                    </strong>

                    <small>
                        <?= h($selectedBooking['customer_email']) ?>
                    </small>

                    <small>
                        WhatsApp:
                        <?= h($selectedBooking['customer_whatsapp'] ?: '-') ?>
                    </small>
                </div>


                <div>
                    <span>Event</span>

                    <strong>
                        <?= h($selectedBooking['event_name']) ?>
                    </strong>

                    <small>
                        <?= h($selectedBooking['location']) ?>
                    </small>

                    <small>
                        <?= h($selectedBooking['start_date']) ?>
                    </small>
                </div>

            </div>


            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>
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

                                <td>
                                    <?= h($detail['ticket_name']) ?>
                                </td>

                                <td class="text-center">
                                    <?= (int) $detail['quantity'] ?>
                                </td>

                                <td class="text-end">
                                    <?= bookingRupiah($detail['price']) ?>
                                </td>

                                <td class="text-end">
                                    <?= bookingRupiah($detail['subtotal']) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">
                                Total Pembayaran
                            </th>

                            <th class="text-end">
                                <?= bookingRupiah($selectedBooking['total_amount']) ?>
                            </th>
                        </tr>
                    </tfoot>

                </table>

            </div>

        </div>

    <?php endif; ?>


    <!-- FILTER -->
    <div class="booking-list-header">

        <div>
            <h3>Daftar Pemesanan</h3>

            <p>
                Kelola seluruh transaksi pemesanan tiket.
            </p>
        </div>

    </div>


    <form
        method="GET"
        action="<?= h(BASE_URL . '/admin/bookings/index.php') ?>"
        class="booking-filter-form"
    >

        <div class="booking-search-box">

            <i class="bi bi-search"></i>

            <input
                type="search"
                name="q"
                placeholder="Cari kode booking, pelanggan, atau event..."
                value="<?= h($keyword) ?>"
                maxlength="150"
            >

        </div>


        <select name="event_id" class="form-select">

            <option value="0">Semua Event</option>

            <?php foreach ($events as $event): ?>

                <option
                    value="<?= (int) $event['id'] ?>"
                    <?= $eventFilter === (int) $event['id'] ? 'selected' : '' ?>
                >
                    <?= h($event['name']) ?>
                </option>

            <?php endforeach; ?>

        </select>


        <select name="status" class="form-select">

            <option value="">Semua Status</option>

            <option
                value="Pending"
                <?= $statusFilter === 'Pending' ? 'selected' : '' ?>
            >
                Menunggu
            </option>

            <option
                value="Paid"
                <?= $statusFilter === 'Paid' ? 'selected' : '' ?>
            >
                Terkonfirmasi
            </option>

            <option
                value="Cancelled"
                <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>
            >
                Dibatalkan
            </option>

        </select>


        <button type="submit" class="btn btn-locket">
            <i class="bi bi-funnel me-1"></i>
            Filter
        </button>


        <?php if ($keyword !== '' || $statusFilter !== '' || $eventFilter > 0): ?>

            <a
                href="<?= h(BASE_URL . '/admin/bookings/index.php') ?>"
                class="btn btn-outline-secondary"
            >
                Reset
            </a>

        <?php endif; ?>

    </form>


    <!-- TABLE -->
    <div class="booking-table-card">

        <div class="table-responsive">

            <table class="table booking-table align-middle">

                <thead>

                    <tr>
                        <th>Kode Booking</th>
                        <th>Pelanggan</th>
                        <th>Event</th>
                        <th class="text-center">Tiket</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>

                </thead>


                <tbody>

                    <?php if (empty($bookings)): ?>

                        <tr>
                            <td colspan="7">

                                <div class="booking-empty-state">

                                    <i class="bi bi-inbox"></i>

                                    <h5>Belum Ada Pemesanan</h5>

                                    <p>
                                        Tidak ada data pemesanan
                                        yang sesuai dengan pencarian.
                                    </p>

                                </div>

                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($bookings as $booking): ?>

                            <?php
                            [$statusLabel, $badgeClass] =
                                bookingStatusBadge($booking['status']);
                            ?>

                            <tr>

                                <!-- BOOKING CODE -->
                                <td>

                                    <strong class="booking-code">
                                        <?= h($booking['booking_code']) ?>
                                    </strong>

                                    <small class="booking-date">
                                        <?= h($booking['booking_date']) ?>
                                    </small>

                                </td>


                                <!-- CUSTOMER -->
                                <td>

                                    <strong>
                                        <?= h($booking['customer_name']) ?>
                                    </strong>

                                    <small class="booking-date">
                                        <?= h($booking['customer_email']) ?>
                                    </small>

                                </td>


                                <!-- EVENT -->
                                <td>
                                    <?= h($booking['event_name']) ?>
                                </td>


                                <!-- QUANTITY -->
                                <td class="text-center">
                                    <?= (int) $booking['total_tickets'] ?>
                                </td>


                                <!-- TOTAL -->
                                <td>
                                    <strong>
                                        <?= bookingRupiah($booking['total_amount']) ?>
                                    </strong>
                                </td>


                                <!-- STATUS -->
                                <td>

                                    <span class="booking-status <?= h($badgeClass) ?>">
                                        <?= h($statusLabel) ?>
                                    </span>

                                </td>


                                <!-- ACTIONS -->
                                <td>

                                    <div class="booking-actions">

                                        <!-- VIEW -->
                                        <a
                                            href="<?= h(
                                                BASE_URL
                                                . '/admin/bookings/index.php?detail_id='
                                                . (int) $booking['id']
                                            ) ?>"
                                            class="booking-action-btn action-view"
                                            title="Lihat detail"
                                        >
                                            <i class="bi bi-eye"></i>
                                        </a>


                                        <!-- CONFIRM PAYMENT -->
                                        <?php if ($booking['status'] === 'Pending'): ?>

                                            <form
                                                method="POST"
                                                action="<?= h(BASE_URL . '/admin/bookings/update-status.php') ?>"
                                                onsubmit="return confirm('Konfirmasi pembayaran pemesanan ini?')"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= h(csrfToken()) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int) $booking['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="status"
                                                    value="Paid"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="return_q"
                                                    value="<?= h($keyword) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="return_status"
                                                    value="<?= h($statusFilter) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="return_event_id"
                                                    value="<?= (int) $eventFilter ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="booking-action-btn action-confirm"
                                                    title="Konfirmasi pembayaran"
                                                >
                                                    <i class="bi bi-check-lg"></i>
                                                </button>

                                            </form>

                                        <?php endif; ?>


                                        <!-- CANCEL -->
                                        <?php if ($booking['status'] !== 'Cancelled'): ?>

                                            <form
                                                method="POST"
                                                action="<?= h(BASE_URL . '/admin/bookings/update-status.php') ?>"
                                                onsubmit="return confirm('Batalkan pemesanan ini? Kuota tiket akan dikembalikan.')"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= h(csrfToken()) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int) $booking['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="status"
                                                    value="Cancelled"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="return_q"
                                                    value="<?= h($keyword) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="return_status"
                                                    value="<?= h($statusFilter) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="return_event_id"
                                                    value="<?= (int) $eventFilter ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="booking-action-btn action-cancel"
                                                    title="Batalkan pemesanan"
                                                >
                                                    <i class="bi bi-x-lg"></i>
                                                </button>

                                            </form>

                                        <?php endif; ?>


                                        <!-- DELETE -->
                                        <?php if ($booking['status'] === 'Cancelled'): ?>

                                            <form
                                                method="POST"
                                                action="<?= h(BASE_URL . '/admin/bookings/delete.php') ?>"
                                                onsubmit="return confirm('Hapus pemesanan <?= h($booking['booking_code']) ?> secara permanen? Data transaksi ini tidak dapat dikembalikan.')"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= h(csrfToken()) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int) $booking['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="return_q"
                                                    value="<?= h($keyword) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="return_status"
                                                    value="<?= h($statusFilter) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="return_event_id"
                                                    value="<?= (int) $eventFilter ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="booking-action-btn action-delete"
                                                    title="Hapus pemesanan"
                                                >
                                                    <i class="bi bi-trash"></i>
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


        <div class="booking-table-footer">

            Menampilkan
            <strong><?= count($bookings) ?></strong>
            pemesanan.

        </div>

    </div>

</div>


<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/dashboard_functions.php';
require_once __DIR__ . '/../includes/event_functions.php';
require_once __DIR__ . '/../includes/booking_functions.php';

requireAdmin();

$layout = 'admin';
$activePage = 'reports';
$pageTitle = 'Laporan Penjualan | LOCKET';
$adminSearchPlaceholder = 'Cari event...';

$keyword = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
if (mb_strlen($keyword) > 150) {
    $keyword = mb_substr($keyword, 0, 150);
}

$parseFilterDate = static function ($value): ?string {
    if (!is_string($value) || trim($value) === '') {
        return null;
    }
    $date = DateTime::createFromFormat('!Y-m-d', trim($value));
    return ($date && $date->format('Y-m-d') === trim($value)) ? trim($value) : null;
};

$startDate = $parseFilterDate($_GET['start_date'] ?? null);
$endDate = $parseFilterDate($_GET['end_date'] ?? null);

if ($startDate !== null && $endDate !== null && $startDate > $endDate) {
    [$startDate, $endDate] = [$endDate, $startDate];
}

$selectedEventId = validateTicketId($_GET['event_id'] ?? null);

$eventReports = [];
$selectedEvent = null;
$ticketBreakdown = [];
$dbError = null;

try {
    $eventReports = getEventSalesReport($pdo, $keyword, $startDate, $endDate);

    if ($selectedEventId > 0) {
        $selectedEvent = getEventById($pdo, $selectedEventId);
        if ($selectedEvent) {
            $ticketBreakdown = getEventTicketTypeReport($pdo, $selectedEventId, $startDate, $endDate);
        }
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    $dbError = 'Gagal memuat laporan penjualan.';
}

$totalRevenue = 0.0;
$totalTicketsSold = 0;
$totalPaidBookings = 0;

foreach ($eventReports as $row) {
    $totalRevenue += (float) $row['revenue'];
    $totalTicketsSold += (int) $row['tickets_sold'];
    $totalPaidBookings += (int) $row['paid_bookings'];
}

$baseFilterParams = array_filter([
    'q' => $keyword !== '' ? $keyword : null,
    'start_date' => $startDate,
    'end_date' => $endDate,
], static fn($v): bool => $v !== null);

$closeDetailUrl = BASE_URL . '/admin/reports.php'
    . (!empty($baseFilterParams) ? '?' . http_build_query($baseFilterParams) : '');

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Laporan Penjualan</h1>
            <p class="text-muted mb-0">Ringkasan tiket terjual dan pendapatan dari transaksi terkonfirmasi (Paid).</p>
        </div>
    </div>

    <?php if ($dbError): ?>
        <div class="alert alert-danger" role="alert"><?= h($dbError) ?></div>
    <?php endif; ?>

    <!-- Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-dark h-100">
                <div class="card-body">
                    <div class="small text-muted">Total Pendapatan (Paid)</div>
                    <div class="h4 fw-bold mb-0">Rp<?= number_format($totalRevenue, 2, ',', '.') ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-dark h-100">
                <div class="card-body">
                    <div class="small text-muted">Total Tiket Terjual</div>
                    <div class="h4 fw-bold mb-0"><?= number_format($totalTicketsSold, 0, ',', '.') ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-dark h-100">
                <div class="card-body">
                    <div class="small text-muted">Transaksi Terkonfirmasi</div>
                    <div class="h4 fw-bold mb-0"><?= number_format($totalPaidBookings, 0, ',', '.') ?></div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($selectedEvent): ?>
        <div class="card border-dark mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <div>
                    <strong>Rincian Tiket: <?= h($selectedEvent['name']) ?></strong>
                    <span class="badge text-bg-primary ms-2"><?= h($selectedEvent['category_name']) ?></span>
                </div>
                <a href="<?= h($closeDetailUrl) ?>" class="btn btn-sm btn-outline-secondary">
                    Tutup Rincian
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Jenis Tiket</th>
                            <th class="text-end">Harga</th>
                            <th class="text-center">Kuota</th>
                            <th class="text-center">Terjual (Paid)</th>
                            <th class="text-center">Pending</th>
                            <th class="text-center">Sisa</th>
                            <th class="text-end">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ticketBreakdown)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">Belum ada jenis tiket untuk event ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ticketBreakdown as $item): ?>
                                <?php
                                    $remaining = max(0, (int) $item['quota'] - (int) $item['paid_qty'] - (int) $item['pending_qty']);
                                ?>
                                <tr>
                                    <td class="fw-semibold"><?= h($item['name']) ?></td>
                                    <td class="text-end">Rp<?= number_format((float) $item['price'], 2, ',', '.') ?></td>
                                    <td class="text-center"><?= (int) $item['quota'] ?></td>
                                    <td class="text-center text-success fw-semibold"><?= (int) $item['paid_qty'] ?></td>
                                    <td class="text-center text-warning"><?= (int) $item['pending_qty'] ?></td>
                                    <td class="text-center"><?= $remaining ?></td>
                                    <td class="text-end fw-semibold">Rp<?= number_format((float) $item['revenue'], 2, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filter -->
    <form method="GET" action="<?= h(BASE_URL . '/admin/reports.php') ?>" class="row g-2 align-items-end mb-3">
        <div class="col-md-4">
            <label for="reportKeyword" class="form-label small mb-1">Cari Event</label>
            <input
                type="search"
                id="reportKeyword"
                name="q"
                class="form-control"
                placeholder="Nama event, kategori, lokasi..."
                value="<?= h($keyword) ?>"
                maxlength="150"
            >
        </div>
        <div class="col-md-3">
            <label for="reportStart" class="form-label small mb-1">Dari Tanggal Pesan</label>
            <input type="date" id="reportStart" name="start_date" class="form-control" value="<?= h($startDate ?? '') ?>">
        </div>
        <div class="col-md-3">
            <label for="reportEnd" class="form-label small mb-1">Sampai Tanggal Pesan</label>
            <input type="date" id="reportEnd" name="end_date" class="form-control" value="<?= h($endDate ?? '') ?>">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-locket">Terapkan</button>
            <?php if ($keyword !== '' || $startDate !== null || $endDate !== null): ?>
                <a href="<?= h(BASE_URL . '/admin/reports.php') ?>" class="btn btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Tabel Laporan Per Event -->
    <div class="card border-dark">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Event</th>
                        <th>Kategori</th>
                        <th class="text-center">Order Paid</th>
                        <th class="text-center">Order Pending</th>
                        <th class="text-center">Tiket Terjual</th>
                        <th class="text-end">Pendapatan</th>
                        <th class="text-end">Rincian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($eventReports)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada data penjualan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($eventReports as $row): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= h($row['name']) ?></div>
                                    <div class="small text-muted"><?= h($row['start_date']) ?></div>
                                </td>
                                <td><?= h($row['category_name']) ?></td>
                                <td class="text-center"><?= (int) $row['paid_bookings'] ?></td>
                                <td class="text-center"><?= (int) $row['pending_bookings'] ?></td>
                                <td class="text-center fw-semibold"><?= (int) $row['tickets_sold'] ?></td>
                                <td class="text-end fw-semibold">Rp<?= number_format((float) $row['revenue'], 2, ',', '.') ?></td>
                                <td class="text-end">
                                    <?php
                                        $detailUrl = BASE_URL . '/admin/reports.php?' . http_build_query(
                                            array_merge($baseFilterParams, ['event_id' => (int) $row['id']])
                                        );
                                    ?>
                                    <a
                                        href="<?= h($detailUrl) ?>"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        Detail Tiket
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

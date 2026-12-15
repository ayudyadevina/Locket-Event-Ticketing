<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/dashboard_functions.php';

// Proteksi halaman dashboard admin.
requireAdmin();

// Konfigurasi layout dan aset halaman.
$layout = 'admin';
$activePage = 'dashboard';
$pageTitle = 'Dashboard Admin | LOCKET';

$baseUrl = rtrim(BASE_URL, '/');
$admin = currentUser() ?: [];

// CSS khusus dashboard dimuat melalui shared header.
$extraStyles = ['assets/css/dashboard.css'];

// Search pada topbar diarahkan ke halaman pengelolaan event.
$adminSearchPlaceholder = 'Cari Event';
$adminSearchAction = $baseUrl . '/admin/events/index.php';

/*
|--------------------------------------------------------------------------
| DATA DASHBOARD (KONTRAK INTEGRASI BACKEND)
|--------------------------------------------------------------------------
| Backend dapat mengisi variabel berikut sebelum bagian tampilan:
| - $dashboardStats: total_events, total_ticket_types, total_bookings,
|   tickets_sold, total_revenue.
| - $featuredEvent: id, name, start_date, location.
| - $recentEvents: id, name, start_date, end_date, status, poster.
| - $weeklyChart: Sen, Sel, Rab, Kam, Jum, Sab, Min.
| - $recentBookings: booking_code, customer_name, total_amount, status.
|
| Nilai default menjaga halaman tetap tampil ketika data belum tersedia.
| Tidak ada query database di file UI ini agar tidak menduplikasi pekerjaan BE.
*/

$selectedRange = (string) ($_GET['range'] ?? '7');
if (!in_array($selectedRange, ['7', '30'], true)) {
    $selectedRange = '7';
}

try {
    $dashboardData = getAdminDashboardData($pdo, (int) $selectedRange);
    $dashboardStats = $dashboardData['stats'];
    $featuredEvent = $dashboardData['featuredEvent'];
    $recentEvents = $dashboardData['recentEvents'];
    $weeklyChart = $dashboardData['weeklyChart'];
    $recentBookings = $dashboardData['recentBookings'];
} catch (PDOException $e) {
    error_log($e->getMessage());
}

$defaultStats = [
    'total_events' => 0,
    'total_ticket_types' => 0,
    'total_bookings' => 0,
    'tickets_sold' => 0,
    'total_revenue' => 0,
];

$dashboardStats = is_array($dashboardStats ?? null)
    ? array_merge($defaultStats, $dashboardStats)
    : $defaultStats;

$featuredEvent = is_array($featuredEvent ?? null) ? $featuredEvent : null;
$recentEvents = is_array($recentEvents ?? null) ? array_slice($recentEvents, 0, 3) : [];
$recentBookings = is_array($recentBookings ?? null) ? array_slice($recentBookings, 0, 5) : [];

// Grafik selalu memiliki tepat 7 atau 30 titik tanggal, termasuk hari tanpa penjualan.
$weeklyChart = is_array($weeklyChart ?? null) ? $weeklyChart : [];

if (count($weeklyChart) !== (int) $selectedRange) {
    $today = new DateTimeImmutable('today');
    $startDate = $today->modify('-' . ((int) $selectedRange - 1) . ' days');
    $weeklyChart = [];

    for ($index = 0; $index < (int) $selectedRange; $index++) {
        $date = $startDate->modify('+' . $index . ' days');
        $weeklyChart[] = [
            'date' => $date->format('Y-m-d'),
            'label' => $date->format('d/m'),
            'quantity' => 0,
        ];
    }
}

$chartQuantities = array_map(
    static fn ($point): int => max(0, (int) ($point['quantity'] ?? 0)),
    $weeklyChart
);
$chartMaxValue = max(1, ...$chartQuantities);
$chartAxisMax = max(4, (int) (ceil($chartMaxValue / 4) * 4));
$chartAxisSteps = range($chartAxisMax, 0, (int) ($chartAxisMax / 4));
$hasChartData = max($chartQuantities) > 0;

$formatCurrency = static function ($value): string {
    return 'Rp' . number_format((float) $value, 2, ',', '.');
};

$formatDateShort = static function ($value): string {
    if (empty($value)) {
        return '-';
    }

    $timestamp = strtotime((string) $value);
    if ($timestamp === false) {
        return '-';
    }

    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    return date('d', $timestamp) . ' ' . $months[(int) date('n', $timestamp)]
        . ' ' . date('Y', $timestamp);
};

$getEventStatus = static function (array $event): array {
    $status = strtolower((string) ($event['status'] ?? ''));

    if ($status === 'draft') {
        return ['Draft', 'draft'];
    }

    if ($status === 'cancelled' || $status === 'canceled') {
        return ['Dibatalkan', 'cancelled'];
    }

    $start = strtotime((string) ($event['start_date'] ?? ''));
    $end = strtotime((string) ($event['end_date'] ?? ''));
    $now = time();

    if ($start !== false && $now < $start) {
        return ['Mendatang', 'upcoming'];
    }

    if ($end !== false && $now <= $end) {
        return ['Berlangsung', 'ongoing'];
    }

    return ['Selesai', 'finished'];
};

$getBookingStatus = static function ($status): array {
    return match (strtolower(trim((string) $status))) {
        'paid' => ['Terkonfirmasi', 'paid'],
        'cancelled', 'canceled' => ['Dibatalkan', 'cancelled'],
        default => ['Menunggu', 'pending'],
    };
};

require_once __DIR__ . '/../includes/header.php';

?>

<div class="dashboard-page">

    <!-- Judul halaman -->
    <section class="dashboard-welcome">
        <div>
            <h1 class="dashboard-title">Dashboard</h1>
            <p class="dashboard-description">
                Pantau aktivitas dan penjualan event Anda.
            </p>
        </div>
    </section>

    <!-- Banner event yang akan datang -->
    <section class="dashboard-featured-banner">
        <span class="dashboard-featured-label">Event yang akan datang</span>

        <?php if ($featuredEvent): ?>
            <h2 class="dashboard-featured-title">
                <?= locketEscape($featuredEvent['name'] ?? 'Nama Event') ?>
            </h2>
            <p class="dashboard-featured-meta">
                <?= locketEscape($formatDateShort($featuredEvent['start_date'] ?? null)) ?>
                <span aria-hidden="true">|</span>
                <?= locketEscape($featuredEvent['location'] ?? '-') ?>
            </p>
            <a
                class="dashboard-featured-link"
                href="<?= locketEscape(
                    !empty($featuredEvent['id'])
                        ? $baseUrl . '/admin/reports.php?event_id=' . (int) $featuredEvent['id']
                        : $baseUrl . '/admin/events/index.php'
                ) ?>"
            >
                Lihat statistik event
                <i class="bi bi-arrow-right"></i>
            </a>
        <?php else: ?>
            <h2 class="dashboard-featured-title">Belum Ada Event</h2>
            <p class="dashboard-featured-meta">
                Tambahkan event pertama Anda untuk mulai menjual tiket.
            </p>
            <a class="dashboard-featured-link" href="<?= locketEscape($baseUrl . '/admin/events/create.php') ?>">
                Tambah Event
                <i class="bi bi-arrow-right"></i>
            </a>
        <?php endif; ?>
    </section>

    <!-- Statistik utama -->
    <section class="dashboard-stat-grid" aria-label="Statistik dashboard">
        <?php
        $statCards = [
            ['label' => 'Total Pendapatan', 'key' => 'total_revenue', 'currency' => true],
            ['label' => 'Total Event', 'key' => 'total_events'],
            ['label' => 'Tiket Terjual', 'key' => 'tickets_sold'],
            ['label' => 'Jenis Tiket', 'key' => 'total_ticket_types'],
            ['label' => 'Total Pemesanan', 'key' => 'total_bookings'],
        ];
        ?>

        <?php foreach ($statCards as $card): ?>
            <?php
            $value = $dashboardStats[$card['key']] ?? 0;
            $displayValue = !empty($card['currency'])
                ? $formatCurrency($value)
                : number_format((int) $value, 0, ',', '.');
            ?>
            <article class="dashboard-stat-card">
                <p class="dashboard-stat-label"><?= locketEscape($card['label']) ?></p>
                <h2 class="dashboard-stat-value"><?= locketEscape($displayValue) ?></h2>
            </article>
        <?php endforeach; ?>
    </section>

    <!-- Grafik penjualan tiket -->
    <section class="dashboard-panel dashboard-chart-panel">
        <div class="dashboard-section-heading dashboard-chart-heading">
            <h2 class="dashboard-section-title">Grafik Penjualan Tiket</h2>

            <form method="GET" action="<?= locketEscape($baseUrl . '/admin/dashboard.php') ?>">
                <label class="visually-hidden" for="dashboardRange">Rentang grafik</label>
                <select
                    class="dashboard-range-select"
                    id="dashboardRange"
                    name="range"
                    onchange="this.form.submit()"
                >
                    <option value="7" <?= $selectedRange === '7' ? 'selected' : '' ?>>7 Hari Terakhir</option>
                    <option value="30" <?= $selectedRange === '30' ? 'selected' : '' ?>>30 Hari Terakhir</option>
                </select>
            </form>
        </div>

        <div
            class="dashboard-chart <?= $selectedRange === '30' ? 'dashboard-chart--30-days' : 'dashboard-chart--7-days' ?>"
            role="img"
            aria-label="Grafik jumlah tiket terjual selama <?= (int) $selectedRange ?> hari terakhir"
        >
            <div class="dashboard-chart-y-axis" aria-hidden="true">
                <?php foreach ($chartAxisSteps as $tick): ?>
                    <span><?= number_format($tick, 0, ',', '.') ?></span>
                <?php endforeach; ?>
            </div>

            <div class="dashboard-chart-plot">
                <div class="dashboard-chart-gridlines" aria-hidden="true">
                    <span></span><span></span><span></span><span></span><span></span>
                </div>

                <?php if (!$hasChartData): ?>
                    <div class="dashboard-chart-empty">
                        Belum ada tiket terjual pada periode ini.
                    </div>
                <?php endif; ?>

                <div
                    class="dashboard-chart-bars"
                    style="--dashboard-chart-count: <?= count($weeklyChart) ?>;"
                >
                    <?php foreach ($weeklyChart as $index => $point): ?>
                        <?php
                        $quantity = max(0, (int) ($point['quantity'] ?? 0));
                        $date = (string) ($point['date'] ?? '');
                        $label = (string) ($point['label'] ?? '');
                        $barHeight = $quantity > 0
                            ? max(3, (int) round(($quantity / $chartAxisMax) * 100))
                            : 0;
                        $showLabel = $selectedRange === '7'
                            || $index === 0
                            || (($index + 1) % 5 === 0)
                            || $index === (count($weeklyChart) - 1);
                        ?>
                        <div class="dashboard-chart-column">
                            <span class="dashboard-chart-value"><?= $quantity > 0 ? $quantity : '' ?></span>
                            <div class="dashboard-chart-bar-area">
                                <div
                                    class="dashboard-chart-bar"
                                    style="height: <?= $barHeight ?>%;"
                                    title="<?= locketEscape($date . ': ' . $quantity . ' tiket') ?>"
                                ></div>
                            </div>
                            <span class="dashboard-chart-day"><?= $showLabel ? locketEscape($label) : '' ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Event terbaru -->
    <section class="dashboard-section">
        <div class="dashboard-section-heading">
            <h2 class="dashboard-section-title">Event Terbaru</h2>
            <a class="dashboard-see-all" href="<?= locketEscape($baseUrl . '/admin/events/index.php') ?>">
                Lihat Semua <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="dashboard-event-list">
            <?php if (!empty($recentEvents)): ?>
                <?php foreach ($recentEvents as $event): ?>
                    <?php [$eventStatusLabel, $eventStatusClass] = $getEventStatus($event); ?>
                    <article class="dashboard-event-item">
                        <div class="dashboard-event-info">
                            <?php if (!empty($event['poster'])): ?>
                                <img
                                    class="dashboard-event-poster"
                                    src="<?= locketEscape($baseUrl . '/' . ltrim((string) $event['poster'], '/')) ?>"
                                    alt="Poster <?= locketEscape($event['name'] ?? 'event') ?>"
                                    loading="lazy"
                                >
                            <?php else: ?>
                                <span class="dashboard-event-poster dashboard-event-poster--placeholder">
                                    <i class="bi bi-calendar-event"></i>
                                </span>
                            <?php endif; ?>

                            <div class="dashboard-event-copy">
                                <h3><?= locketEscape($event['name'] ?? 'Nama Event') ?></h3>
                                <p><?= locketEscape($formatDateShort($event['start_date'] ?? null)) ?></p>
                            </div>
                        </div>

                        <span class="dashboard-event-status dashboard-event-status--<?= locketEscape($eventStatusClass) ?>">
                            <?= locketEscape($eventStatusLabel) ?>
                        </span>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="dashboard-empty-state">
                    <i class="bi bi-calendar-event"></i>
                    <span>Belum ada event untuk ditampilkan.</span>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Pemesanan terbaru -->
    <section class="dashboard-section dashboard-bookings-section">
        <div class="dashboard-section-heading">
            <h2 class="dashboard-section-title">Pemesanan Terbaru</h2>
            <a class="dashboard-see-all" href="<?= locketEscape($baseUrl . '/admin/bookings/index.php') ?>">
                Lihat Semua <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="dashboard-booking-table-wrap">
            <?php if (!empty($recentBookings)): ?>
                <table class="dashboard-booking-table">
                    <thead>
                        <tr>
                            <th scope="col">Kode</th>
                            <th scope="col">Pelanggan</th>
                            <th scope="col">Total</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentBookings as $booking): ?>
                            <?php [$statusLabel, $statusClass] = $getBookingStatus($booking['status'] ?? 'Pending'); ?>
                            <tr>
                                <td>
                                    <span class="dashboard-booking-code">
                                        <?= locketEscape($booking['booking_code'] ?? '-') ?>
                                    </span>
                                </td>
                                <td><?= locketEscape($booking['customer_name'] ?? 'Pengunjung') ?></td>
                                <td><?= locketEscape($formatCurrency($booking['total_amount'] ?? 0)) ?></td>
                                <td>
                                    <span class="dashboard-booking-status dashboard-booking-status--<?= locketEscape($statusClass) ?>">
                                        <?= locketEscape($statusLabel) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="dashboard-empty-state">
                    <i class="bi bi-receipt"></i>
                    <span>Belum ada pemesanan untuk ditampilkan.</span>
                </div>
            <?php endif; ?>
        </div>
    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

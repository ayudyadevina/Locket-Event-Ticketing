
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireAdmin();

$layout = 'admin';
$activePage = 'reports';
$pageTitle = 'Laporan Penjualan | LOCKET';

$extraStyles = ['assets/css/admin-reports.css'];


// ==================================================
// HELPER
// ==================================================

function reportEscape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function reportRupiah($amount): string
{
    return 'Rp' . number_format(
        (float) $amount,
        2,
        ',',
        '.'
    );
}

function reportValidDate($value): bool
{
    if (!is_string($value)) {
        return false;
    }

    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $value
    );

    $errors = DateTimeImmutable::getLastErrors();

    return $date !== false
        && $date->format('Y-m-d') === $value
        && (
            $errors === false
            || (
                $errors['warning_count'] === 0
                && $errors['error_count'] === 0
            )
        );
}


// ==================================================
// FILTER TANGGAL
// ==================================================

$today = new DateTimeImmutable('today');

$defaultStart = $today
    ->modify('first day of this month')
    ->format('Y-m-d');

$defaultEnd = $today->format('Y-m-d');

$startDate = $_GET['start_date'] ?? $defaultStart;
$endDate = $_GET['end_date'] ?? $defaultEnd;

if (!reportValidDate($startDate)) {
    $startDate = $defaultStart;
}

if (!reportValidDate($endDate)) {
    $endDate = $defaultEnd;
}

$filterError = null;

if ($startDate > $endDate) {
    $filterError = 'Tanggal mulai tidak boleh melebihi tanggal akhir.';

    $startDate = $defaultStart;
    $endDate = $defaultEnd;
}


// ==================================================
// FILTER EVENT
// ==================================================

$eventFilter = filter_var(
    $_GET['event_id'] ?? 0,
    FILTER_VALIDATE_INT
);

if ($eventFilter === false || $eventFilter < 0) {
    $eventFilter = 0;
}


// ==================================================
// DATA
// ==================================================

$events = [];

$summary = [
    'total_tickets_sold' => 0,
    'total_revenue' => 0
];

$dailySales = [];
$eventSales = [];
$bookingHistory = [];

$dbError = null;


try {

    // ----------------------------------------------
    // 1. DAFTAR EVENT
    // ----------------------------------------------

    $eventStmt = $pdo->query(
        "SELECT id, name
         FROM events
         ORDER BY name ASC"
    );

    $events = $eventStmt->fetchAll(PDO::FETCH_ASSOC);


    // Pastikan event filter benar-benar tersedia
    if ($eventFilter > 0) {

        $validEventIds = array_map(
            'intval',
            array_column($events, 'id')
        );

        if (!in_array($eventFilter, $validEventIds, true)) {
            $eventFilter = 0;
        }
    }


    // ----------------------------------------------
    // 2. KONDISI FILTER
    // ----------------------------------------------

    $endExclusive = (new DateTimeImmutable($endDate))
        ->modify('+1 day')
        ->format('Y-m-d');

    $where = "
        b.status = 'Paid'
        AND b.booking_date >= :start_date
        AND b.booking_date < :end_date
    ";

    $params = [
        'start_date' => $startDate . ' 00:00:00',
        'end_date' => $endExclusive . ' 00:00:00'
    ];

    if ($eventFilter > 0) {

        $where .= " AND b.event_id = :event_id";

        $params['event_id'] = $eventFilter;
    }


    // ----------------------------------------------
    // 3. TOTAL TIKET TERJUAL DAN PENDAPATAN
    // ----------------------------------------------

    $summarySql = "
        SELECT
            COALESCE(SUM(report_orders.ticket_quantity), 0)
                AS total_tickets_sold,

            COALESCE(SUM(report_orders.order_total), 0)
                AS total_revenue

        FROM (
            SELECT
                b.id,
                b.total_amount AS order_total,
                SUM(bd.quantity) AS ticket_quantity

            FROM bookings b

            INNER JOIN booking_details bd
                ON bd.booking_id = b.id

            WHERE $where

            GROUP BY b.id, b.total_amount

        ) AS report_orders
    ";

    $summaryStmt = $pdo->prepare($summarySql);

    $summaryStmt->execute($params);

    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);


    // ----------------------------------------------
    // 4. GRAFIK PENJUALAN HARIAN
    // ----------------------------------------------

    $dailySql = "
        SELECT
            DATE(b.booking_date) AS sale_date,
            SUM(bd.quantity) AS tickets_sold

        FROM bookings b

        INNER JOIN booking_details bd
            ON bd.booking_id = b.id

        WHERE $where

        GROUP BY DATE(b.booking_date)

        ORDER BY sale_date ASC
    ";

    $dailyStmt = $pdo->prepare($dailySql);

    $dailyStmt->execute($params);

    $dailySales = $dailyStmt->fetchAll(PDO::FETCH_ASSOC);


    // ----------------------------------------------
    // 5. PENJUALAN BERDASARKAN EVENT
    // ----------------------------------------------

    $eventSql = "
        SELECT
            e.id,
            e.name AS event_name,

            SUM(bd.quantity) AS tickets_sold,

            SUM(bd.subtotal) AS revenue

        FROM bookings b

        INNER JOIN booking_details bd
            ON bd.booking_id = b.id

        INNER JOIN events e
            ON e.id = b.event_id

        WHERE $where

        GROUP BY e.id, e.name

        ORDER BY revenue DESC
    ";

    $eventStmt = $pdo->prepare($eventSql);

    $eventStmt->execute($params);

    $eventSales = $eventStmt->fetchAll(PDO::FETCH_ASSOC);


    // ----------------------------------------------
    // 6. RIWAYAT PEMESANAN
    // ----------------------------------------------

    $historySql = "
        SELECT
            b.id,
            b.booking_code,
            b.booking_date,
            b.total_amount,

            e.name AS event_name,

            SUM(bd.quantity) AS total_tickets

        FROM bookings b

        INNER JOIN booking_details bd
            ON bd.booking_id = b.id

        INNER JOIN events e
            ON e.id = b.event_id

        WHERE $where

        GROUP BY
            b.id,
            b.booking_code,
            b.booking_date,
            b.total_amount,
            e.name

        ORDER BY b.booking_date DESC

        LIMIT 100
    ";

    $historyStmt = $pdo->prepare($historySql);

    $historyStmt->execute($params);

    $bookingHistory = $historyStmt->fetchAll(PDO::FETCH_ASSOC);


} catch (PDOException $e) {

    error_log($e->getMessage());

    $dbError = 'Gagal mengambil laporan penjualan dari database.';

}


// ==================================================
// DATA GRAFIK
// ==================================================

$dailyMap = [];

foreach ($dailySales as $sale) {

    $dailyMap[$sale['sale_date']] = (int) $sale['tickets_sold'];
}

$chartLabels = [];
$chartValues = [];

$periodStart = new DateTimeImmutable($startDate);

$periodEnd = (new DateTimeImmutable($endDate))
    ->modify('+1 day');

$period = new DatePeriod(
    $periodStart,
    new DateInterval('P1D'),
    $periodEnd
);

$weekdayNames = [
    1 => 'Sen',
    2 => 'Sel',
    3 => 'Rab',
    4 => 'Kam',
    5 => 'Jum',
    6 => 'Sab',
    7 => 'Min'
];

$totalDays = (int) $periodStart
    ->diff(new DateTimeImmutable($endDate))
    ->days + 1;

foreach ($period as $date) {

    $dateKey = $date->format('Y-m-d');

    if ($totalDays <= 7) {

        $label = $weekdayNames[
            (int) $date->format('N')
        ];

    } else {

        $label = $date->format('d/m');
    }

    $chartLabels[] = $label;

    $chartValues[] = $dailyMap[$dateKey] ?? 0;
}


$totalTickets = (int) $summary['total_tickets_sold'];

$chartLabelsJson = json_encode(
    $chartLabels,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

$chartValuesJson = json_encode(
    $chartValues,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);


require_once __DIR__ . '/../includes/header.php';

?>


<div class="sales-report-page">


    <!-- PAGE HEADER -->

    <div class="report-page-header">

        <h1>Laporan Penjualan</h1>

        <p>
            Pantau performa penjualan tiket dan pendapatan LOCKET.
        </p>

    </div>


    <!-- ALERT -->

    <?php if ($filterError): ?>

        <div class="alert alert-warning">
            <?= reportEscape($filterError) ?>
        </div>

    <?php endif; ?>


    <?php if ($dbError): ?>

        <div class="alert alert-danger">
            <?= reportEscape($dbError) ?>
        </div>

    <?php endif; ?>


    <!-- FILTER -->

    <section class="report-filter-section">

        <h2>Filter Laporan</h2>

        <form
            method="GET"
            action="<?= reportEscape(BASE_URL . '/admin/reports.php') ?>"
        >

            <div class="report-date-grid">

                <div class="report-form-group">

                    <label for="start_date">
                        Tanggal Mulai
                    </label>

                    <input
                        type="date"
                        id="start_date"
                        name="start_date"
                        class="form-control"
                        value="<?= reportEscape($startDate) ?>"
                        required
                    >

                </div>


                <div class="report-form-group">

                    <label for="end_date">
                        Tanggal Akhir
                    </label>

                    <input
                        type="date"
                        id="end_date"
                        name="end_date"
                        class="form-control"
                        value="<?= reportEscape($endDate) ?>"
                        required
                    >

                </div>

            </div>


            <div class="report-form-group report-event-filter">

                <select
                    name="event_id"
                    class="form-select"
                    aria-label="Pilih event"
                >

                    <option value="0">
                        Semua Event
                    </option>

                    <?php foreach ($events as $event): ?>

                        <option
                            value="<?= (int) $event['id'] ?>"
                            <?= $eventFilter === (int) $event['id'] ? 'selected' : '' ?>
                        >
                            <?= reportEscape($event['name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <button
                type="submit"
                class="btn report-filter-button"
            >
                <i class="bi bi-funnel me-2"></i>
                Terapkan Filter
            </button>

        </form>

    </section>


    <!-- SUMMARY CARDS -->

    <section class="report-summary-grid">


        <div class="report-summary-card">

            <p>Total Pendapatan</p>

            <h3>
                <?= reportRupiah($summary['total_revenue']) ?>
            </h3>

        </div>


        <div class="report-summary-card">

            <p>Tiket Terjual</p>

            <h3>
                <?= number_format($totalTickets, 0, ',', '.') ?>
            </h3>

        </div>


    </section>


    <!-- SALES CHART -->

    <section class="report-panel">

        <div class="report-panel-header">

            <h2>Grafik Penjualan Tiket</h2>

            <span>
                Berdasarkan tanggal pemesanan
            </span>

        </div>


        <div class="report-chart-wrapper">

            <canvas id="salesChart"></canvas>

        </div>

        <?php if ($totalTickets === 0): ?>

            <p class="report-chart-empty">
                Belum ada penjualan terkonfirmasi pada periode ini.
            </p>

        <?php endif; ?>

    </section>


    <!-- SALES BY EVENT -->

    <section class="report-panel">

        <div class="report-panel-header">

            <h2>Penjualan Berdasarkan Event</h2>

            <span>
                Total tiket terjual per event
            </span>

        </div>


        <?php if (empty($eventSales)): ?>

            <div class="report-empty-state">

                <i class="bi bi-calendar-x"></i>

                <p>
                    Belum ada penjualan event pada periode ini.
                </p>

            </div>

        <?php else: ?>

            <div class="report-event-list">

                <?php foreach ($eventSales as $sale): ?>

                    <?php

                    $percentage = $totalTickets > 0
                        ? (
                            (int) $sale['tickets_sold']
                            / $totalTickets
                        ) * 100
                        : 0;

                    ?>

                    <div class="report-event-item">

                        <div class="report-event-info">

                            <strong>
                                <?= reportEscape($sale['event_name']) ?>
                            </strong>

                            <span>
                                <?= number_format(
                                    (int) $sale['tickets_sold'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                                tiket
                            </span>

                        </div>


                        <div class="report-progress-row">

                            <div class="report-progress">

                                <div
                                    class="report-progress-bar"
                                    style="width: <?= number_format($percentage, 2, '.', '') ?>%"
                                ></div>

                            </div>

                            <strong>
                                <?= number_format($percentage, 1, ',', '.') ?>%
                            </strong>

                        </div>


                        <div class="report-event-revenue">

                            Pendapatan:
                            <?= reportRupiah($sale['revenue']) ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>


    <!-- BOOKING HISTORY -->

    <section class="report-history-section">

        <div class="report-history-header">

            <div>

                <h2>Riwayat Pemesanan</h2>

                <p>
                    Menampilkan pemesanan yang sudah terkonfirmasi.
                </p>

            </div>

            <span class="report-history-count">

                <?= count($bookingHistory) ?> Data

            </span>

        </div>


        <div class="report-history-card">

            <div class="table-responsive">

                <table class="table report-history-table">

                    <thead>

                        <tr>

                            <th>Kode</th>

                            <th>Event</th>

                            <th>Tiket</th>

                            <th>Total</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if (empty($bookingHistory)): ?>

                            <tr>

                                <td colspan="4">

                                    <div class="report-empty-state">

                                        <i class="bi bi-receipt"></i>

                                        <p>
                                            Belum ada riwayat penjualan.
                                        </p>

                                    </div>

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($bookingHistory as $booking): ?>

                                <tr>

                                    <td>

                                        <strong>
                                            <?= reportEscape($booking['booking_code']) ?>
                                        </strong>

                                        <small>
                                            <?= reportEscape(
                                                date(
                                                    'd/m/Y',
                                                    strtotime($booking['booking_date'])
                                                )
                                            ) ?>
                                        </small>

                                    </td>


                                    <td>
                                        <?= reportEscape($booking['event_name']) ?>
                                    </td>


                                    <td>
                                        <?= (int) $booking['total_tickets'] ?>
                                    </td>


                                    <td>
                                        <?= reportRupiah($booking['total_amount']) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </section>


    <p class="report-footnote">
        * Laporan hanya menghitung transaksi dengan status Paid.
    </p>


</div>


<!-- CHART.JS -->

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const canvas = document.getElementById('salesChart');

    if (!canvas) {
        return;
    }

    if (typeof Chart === 'undefined') {
        canvas.insertAdjacentHTML(
            'afterend',
            '<p class="text-danger">Grafik gagal dimuat. Periksa koneksi internet.</p>'
        );

        return;
    }

    const labels = <?= $chartLabelsJson ?>;

    const values = <?= $chartValuesJson ?>;

    new Chart(canvas, {

        type: 'line',

        data: {

            labels: labels,

            datasets: [{

                label: 'Tiket Terjual',

                data: values,

                borderColor: '#0237B9',

                backgroundColor: 'rgba(2, 55, 185, 0.10)',

                borderWidth: 2.5,

                pointRadius: 3,

                pointHoverRadius: 5,

                pointBackgroundColor: '#0237B9',

                fill: true,

                tension: 0.35

            }]

        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            interaction: {
                intersect: false,
                mode: 'index'
            },

            plugins: {

                legend: {
                    display: false
                },

                tooltip: {

                    callbacks: {

                        label: function (context) {

                            return context.parsed.y
                                + ' tiket terjual';

                        }

                    }

                }

            },

            scales: {

                y: {

                    beginAtZero: true,

                    ticks: {
                        precision: 0,
                        stepSize: 1
                    },

                    grid: {
                        color: '#dedede'
                    }

                },

                x: {

                    grid: {
                        display: false
                    }

                }

            }

        }

    });

});

</script>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>

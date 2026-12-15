
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/event_functions.php';
require_once __DIR__ . '/includes/ticket_functions.php';

$layout = 'public';
$baseUrl = rtrim(BASE_URL, '/');

// CSS khusus halaman detail event.
$extraStyles = is_array($extraStyles ?? null) ? $extraStyles : [];
$extraStyles[] = 'assets/css/event-detail.css';

// Ambil ID event dari URL.
$eventId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$event = null;
$ticketTypes = [];
$pageError = null;

// Ambil data event dan tiket.
if ($eventId === false || $eventId === null) {

    http_response_code(400);
    $pageError = 'ID event tidak valid.';

} else {

    try {

        $event = getPublicEventById($pdo, $eventId);

        if (!$event) {

            http_response_code(404);
            $pageError = 'Event tidak ditemukan atau belum dipublikasikan.';

        } else {

            // Mengambil tiket sekaligus sisa kuotanya.
            $ticketTypes = getAdminTicketTypesByEventId(
                $pdo,
                (int) $eventId
            );

        }

    } catch (Throwable $e) {

        error_log($e->getMessage());

        http_response_code(500);
        $event = null;
        $pageError = 'Terjadi kesalahan saat mengambil data event.';

    }
}

// Judul halaman.
$pageTitle = $event
    ? $event['name'] . ' | LOCKET'
    : 'Detail Event | LOCKET';

// Format tanggal Indonesia.
$formatDate = static function (?string $value): string {

    if (!$value) {
        return '-';
    }

    try {
        $date = new DateTimeImmutable($value);
    } catch (Throwable $e) {
        return '-';
    }

    $days = [
        'Minggu', 'Senin', 'Selasa',
        'Rabu', 'Kamis', 'Jumat', 'Sabtu'
    ];

    $months = [
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    ];

    return $days[(int) $date->format('w')]
        . ', '
        . $date->format('d')
        . ' '
        . $months[(int) $date->format('n')]
        . ' '
        . $date->format('Y');
};

// Format waktu.
$formatTime = static function (?string $value): string {

    if (!$value) {
        return '-';
    }

    try {
        return (new DateTimeImmutable($value))->format('H:i');
    } catch (Throwable $e) {
        return '-';
    }
};

$dateLabel = '-';
$timeLabel = '-';

$eventStatus = $event['event_status'] ?? 'Upcoming';
$eventCompleted = $eventStatus === 'Completed';

$statusMap = [
    'Upcoming' => [
        'label' => 'Akan Datang',
        'class' => 'upcoming'
    ],
    'Ongoing' => [
        'label' => 'Sedang Berlangsung',
        'class' => 'ongoing'
    ],
    'Completed' => [
        'label' => 'Selesai',
        'class' => 'completed'
    ]
];

$statusBadge = $statusMap[$eventStatus] ?? $statusMap['Upcoming'];

// Informasi tanggal dan waktu.
if ($event) {

    $startDate = $event['start_date'] ?? null;
    $endDate = $event['end_date'] ?? null;

    $dateLabel = $formatDate($startDate);

    if (
        $endDate &&
        substr((string) $startDate, 0, 10)
            !== substr((string) $endDate, 0, 10)
    ) {
        $dateLabel .= ' - ' . $formatDate($endDate);
    }

    $timeLabel = $formatTime($startDate);

    if ($endDate) {
        $timeLabel .= ' - ' . $formatTime($endDate);
    }

    $timeLabel .= ' WIB';
}

// URL poster.
$posterUrl = '';

if ($event && !empty($event['poster'])) {

    $poster = trim((string) $event['poster']);

    if (filter_var($poster, FILTER_VALIDATE_URL)) {

        $posterUrl = $poster;

    } elseif (str_starts_with($poster, '/')) {

        $posterUrl = $poster;

    } else {

        $posterUrl = $baseUrl . '/' . ltrim($poster, '/');

    }
}

// Tiket yang masih memiliki kuota.
$availableTickets = array_values(array_filter(
    $ticketTypes,
    static fn(array $ticket): bool =>
        (int) ($ticket['remaining_quota'] ?? 0) > 0
));

if ($eventCompleted) {
    $availableTickets = [];
}

// Harga tiket termurah yang masih tersedia.
$minPrice = null;

if ($availableTickets) {

    $prices = array_map(
        static fn(array $ticket): float =>
            (float) $ticket['price'],
        $availableTickets
    );

    $minPrice = min($prices);
}

$hasAvailableTickets = !empty($availableTickets);

// URL halaman pemesanan dari backend Fay.
$bookingUrl = ($event && $hasAvailableTickets)
    ? $baseUrl . '/booking/create.php?event_id=' . (int) $event['id']
    : '';

// Load shared header.
require_once __DIR__ . '/includes/header.php';

?>

<div class="lk-event-detail-page">

    <div class="lk-detail-container">

        <!-- BREADCRUMB -->
        <nav class="lk-detail-breadcrumb" aria-label="Breadcrumb">

            <a href="<?= locketEscape($baseUrl . '/index.php') ?>">
                Beranda
            </a>

            <i class="bi bi-chevron-right"></i>

            <?php if ($event): ?>

                <a href="<?= locketEscape(
                    $baseUrl . '/index.php?q='
                    . rawurlencode((string) $event['category_name'])
                ) ?>">
                    <?= locketEscape($event['category_name']) ?>
                </a>

                <i class="bi bi-chevron-right"></i>

                <span>
                    <?= locketEscape($event['name']) ?>
                </span>

            <?php else: ?>

                <span>Detail Event</span>

            <?php endif; ?>

        </nav>


        <?php if (!$event): ?>

            <!-- EVENT TIDAK DITEMUKAN -->
            <section class="lk-detail-error">

                <div class="lk-detail-error__icon">
                    <i class="bi bi-calendar-x"></i>
                </div>

                <h1>Event Tidak Tersedia</h1>

                <p>
                    <?= locketEscape(
                        $pageError ?? 'Event tidak dapat ditampilkan.'
                    ) ?>
                </p>

                <a
                    href="<?= locketEscape($baseUrl . '/index.php') ?>"
                    class="lk-detail-button"
                >
                    <i class="bi bi-arrow-left"></i>
                    Kembali ke Beranda
                </a>

            </section>

        <?php else: ?>


            <div class="lk-detail-layout">

                <!-- KOLOM UTAMA -->
                <div class="lk-detail-main">

                    <!-- POSTER EVENT -->
                    <div class="lk-detail-poster">

                        <?php if ($posterUrl !== ''): ?>

                            <img
                                src="<?= locketEscape($posterUrl) ?>"
                                alt="Poster <?= locketEscape($event['name']) ?>"
                            >

                        <?php else: ?>

                            <div class="lk-detail-poster-placeholder">

                                <i class="bi bi-calendar-event"></i>

                                <span>
                                    <?= locketEscape($event['name']) ?>
                                </span>

                                <small>
                                    <?= locketEscape($event['category_name']) ?>
                                </small>

                            </div>

                        <?php endif; ?>

                    </div>


                    <!-- JUDUL EVENT -->
                    <section class="lk-detail-heading">

                        <div class="lk-detail-badges">

                            <span class="lk-detail-status is-<?= locketEscape($statusBadge['class']) ?>">
                                <?= locketEscape($statusBadge['label']) ?>
                            </span>

                            <span class="lk-detail-category">
                                <?= locketEscape($event['category_name']) ?>
                            </span>

                        </div>

                        <h1 class="lk-detail-title">
                            <?= locketEscape($event['name']) ?>
                        </h1>

                        <div class="lk-detail-quick-info">

                            <span>
                                <i class="bi bi-calendar-event"></i>
                                <?= locketEscape($dateLabel) ?>
                            </span>

                            <span>
                                <i class="bi bi-geo-alt"></i>
                                <?= locketEscape($event['location']) ?>
                            </span>

                        </div>

                    </section>


                    <!-- DESKRIPSI -->
                    <section class="lk-detail-section">

                        <div class="lk-detail-section-heading">

                            <span class="lk-detail-section-icon">
                                <i class="bi bi-info-circle"></i>
                            </span>

                            <h2>Deskripsi Event</h2>

                        </div>

                        <div class="lk-detail-description">

                            <?php if (!empty($event['description'])): ?>

                                <?= nl2br(
                                    locketEscape($event['description'])
                                ) ?>

                            <?php else: ?>

                                <span class="text-muted">
                                    Deskripsi event belum tersedia.
                                </span>

                            <?php endif; ?>

                        </div>

                    </section>


                    <!-- DAFTAR TIKET -->
                    <section
                        class="lk-detail-section"
                        id="lk-ticket-list"
                    >

                        <div class="lk-detail-section-heading">

                            <span class="lk-detail-section-icon">
                                <i class="bi bi-ticket-perforated"></i>
                            </span>

                            <div>
                                <h2>Jenis Tiket</h2>
                                <p>
                                    Pilih tiket sesuai kebutuhan Anda.
                                </p>
                            </div>

                        </div>


                        <?php if (empty($ticketTypes)): ?>

                            <div class="lk-ticket-empty">

                                <i class="bi bi-ticket-perforated"></i>

                                <h3>Belum Ada Tiket</h3>

                                <p>
                                    Jenis tiket untuk event ini belum tersedia.
                                </p>

                            </div>

                        <?php else: ?>

                            <div class="lk-ticket-list">

                                <?php foreach ($ticketTypes as $ticket): ?>

                                    <?php

                                    $remaining = max(
                                        0,
                                        (int) ($ticket['remaining_quota'] ?? 0)
                                    );

                                    $canBook = $remaining > 0
                                        && !$eventCompleted;

                                    ?>

                                    <article class="lk-ticket-tier">

                                        <div class="lk-ticket-tier__info">

                                            <div class="lk-ticket-tier__title">

                                                <h3>
                                                    <?= locketEscape($ticket['name']) ?>
                                                </h3>

                                                <?php if ($eventCompleted): ?>

                                                    <span class="lk-ticket-status is-sold">
                                                        Event Selesai
                                                    </span>

                                                <?php elseif ($remaining > 0): ?>

                                                    <span class="lk-ticket-status is-available">
                                                        Tersedia
                                                    </span>

                                                <?php else: ?>

                                                    <span class="lk-ticket-status is-sold">
                                                        Habis
                                                    </span>

                                                <?php endif; ?>

                                            </div>

                                            <p>
                                                Sisa <?= $remaining ?>
                                                dari <?= (int) $ticket['quota'] ?>
                                                tiket
                                            </p>

                                        </div>


                                        <div class="lk-ticket-tier__purchase">

                                            <div class="lk-ticket-price">

                                                <small>Harga Tiket</small>

                                                <strong>
                                                    Rp<?= number_format(
                                                        (float) $ticket['price'],
                                                        0,
                                                        ',',
                                                        '.'
                                                    ) ?>
                                                </strong>

                                            </div>


                                            <?php if ($canBook): ?>

                                                <a
                                                    href="<?= locketEscape($bookingUrl) ?>"
                                                    class="lk-detail-button lk-detail-button--small"
                                                >
                                                    Pilih di Form Pemesanan
                                                    <i class="bi bi-arrow-right"></i>
                                                </a>

                                            <?php else: ?>

                                                <button
                                                    type="button"
                                                    class="lk-detail-button lk-detail-button--small is-disabled"
                                                    disabled
                                                >
                                                    <?= $eventCompleted ? 'Event Selesai' : 'Habis' ?>
                                                </button>

                                            <?php endif; ?>

                                        </div>

                                    </article>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                    </section>

                </div>


                <!-- SIDEBAR -->
                <aside class="lk-detail-sidebar">


                    <!-- INFORMASI EVENT -->
                    <div class="lk-detail-card">

                        <h2 class="lk-detail-card-title">
                            Informasi Event
                        </h2>

                        <div class="lk-detail-info-row">

                            <span class="lk-detail-info-icon">
                                <i class="bi bi-calendar3"></i>
                            </span>

                            <div>
                                <small>Tanggal</small>
                                <strong>
                                    <?= locketEscape($dateLabel) ?>
                                </strong>
                            </div>

                        </div>


                        <div class="lk-detail-info-row">

                            <span class="lk-detail-info-icon">
                                <i class="bi bi-clock"></i>
                            </span>

                            <div>
                                <small>Waktu</small>
                                <strong>
                                    <?= locketEscape($timeLabel) ?>
                                </strong>
                            </div>

                        </div>


                        <div class="lk-detail-info-row">

                            <span class="lk-detail-info-icon">
                                <i class="bi bi-geo-alt"></i>
                            </span>

                            <div>
                                <small>Lokasi</small>
                                <strong>
                                    <?= locketEscape($event['location']) ?>
                                </strong>
                            </div>

                        </div>


                        <div class="lk-detail-divider"></div>

                        <div class="lk-detail-category-info">

                            <small>Kategori Event</small>

                            <strong>
                                <?= locketEscape($event['category_name']) ?>
                            </strong>

                        </div>

                    </div>


                    <!-- HARGA DAN CTA -->
                    <div class="lk-detail-card lk-detail-purchase-card">

                        <span class="lk-detail-purchase-label">
                            Harga Tiket
                        </span>

                        <?php if ($minPrice !== null): ?>

                            <h2>
                                Rp<?= number_format(
                                    $minPrice,
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </h2>

                            <small>Harga mulai dari</small>

                        <?php elseif (!empty($ticketTypes)): ?>

                            <h2>Tiket Habis</h2>

                            <small>Belum ada tiket yang tersedia.</small>

                        <?php else: ?>

                            <h2>Belum Tersedia</h2>

                            <small>Informasi tiket belum tersedia.</small>

                        <?php endif; ?>


                        <?php if ($hasAvailableTickets): ?>

                            <a
                                href="#lk-ticket-list"
                                class="lk-detail-button w-100"
                            >
                                Pilih Tiket
                                <i class="bi bi-arrow-right"></i>
                            </a>

                        <?php else: ?>

                            <button
                                type="button"
                                class="lk-detail-button w-100 is-disabled"
                                disabled
                            >
                                Tiket Tidak Tersedia
                            </button>

                        <?php endif; ?>

                    </div>

                </aside>

            </div>

        <?php endif; ?>

    </div>

</div>


<?php require_once __DIR__ . '/includes/footer.php'; ?>

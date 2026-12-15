<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/event_functions.php';

$pageTitle = 'LOCKET | Temukan Event Seru';
$extraStyles = ['assets/css/landing.css'];

try {
    $keyword = validateSearchKeyword($_GET['q'] ?? '');
} catch (InvalidArgumentException $exception) {
    $keyword = '';
}

$events = getPublicEvents($pdo, $keyword);
$categories = getAllEventCategories($pdo);


// Lima kategori utama sesuai desain LOCKET.
$categoryDefinitions = [
    [
        'label' => 'Music',
        'aliases' => ['music', 'musik'],
        'icon' => 'bi-music-note-beamed'
    ],
    [
        'label' => 'Seminar',
        'aliases' => ['seminar', 'technology', 'teknologi'],
        'icon' => 'bi-mortarboard'
    ],
    [
        'label' => 'Sport',
        'aliases' => ['sport', 'olahraga'],
        'icon' => 'bi-dribbble'
    ],
    [
        'label' => 'Exhibition',
        'aliases' => ['exhibition', 'pameran'],
        'icon' => 'bi-easel2'
    ],
    [
        'label' => 'Culinary',
        'aliases' => ['culinary', 'kuliner'],
        'icon' => 'bi-cup-hot'
    ],
];

$landingCategories = [];

foreach ($categoryDefinitions as $definition) {
    $queryName = $definition['label'];

    foreach ($categories as $category) {
        $databaseName = trim((string) ($category['name'] ?? ''));

        if (in_array(
            mb_strtolower($databaseName),
            $definition['aliases'],
            true
        )) {
            $queryName = $databaseName;
            break;
        }
    }

    $landingCategories[] = [
        'label' => $definition['label'],
        'query' => $queryName,
        'icon' => $definition['icon']
    ];
}

// Ambil harga tiket termurah setiap event dalam satu query.
$priceStatement = $pdo->query(
    'SELECT event_id, MIN(price) AS min_price
     FROM ticket_types
     GROUP BY event_id'
);
$eventPrices = [];
foreach ($priceStatement->fetchAll(PDO::FETCH_ASSOC) as $priceRow) {
    $eventPrices[(int) $priceRow['event_id']] = (float) $priceRow['min_price'];
}

$activeEvents = array_values(array_filter(
    $events,
    static fn(array $event): bool => ($event['event_status'] ?? '') !== 'Completed'
));

// Rekomendasi diurutkan dari event yang paling baru ditambahkan.
$recommendations = $activeEvents;
usort($recommendations, static function (array $a, array $b): int {
    return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
});
$recommendations = array_slice($recommendations, 0, 4);

// getPublicEvents sudah mengurutkan event berdasarkan tanggal terdekat.
$nearestEvents = array_slice($activeEvents, 0, 4);

function locketLandingEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function locketLandingDate(?string $date): string
{
    if (!$date || strtotime($date) === false) {
        return 'Tanggal belum tersedia';
    }

    $months = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];

    $timestamp = strtotime($date);
    return date('d', $timestamp) . ' ' . $months[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);
}

function locketLandingCategoryIcon(string $category): string
{
    $normalized = mb_strtolower(trim($category));

    return match ($normalized) {
        'musik', 'music' => 'bi-music-note-beamed',
        'teknologi', 'technology', 'seminar' => 'bi-cpu',
        'kuliner', 'culinary' => 'bi-cup-hot',
        'olahraga', 'sport' => 'bi-dribbble',
        'pameran', 'exhibition' => 'bi-easel',
        default => 'bi-calendar-event',
    };
}

function locketLandingEventStatus(array $event): array
{
    return match ($event['event_status'] ?? '') {
        'Ongoing' => ['Berlangsung', 'ongoing'],
        'Completed' => ['Selesai', 'completed'],
        default => ['Akan Datang', 'upcoming'],
    };
}

function locketLandingRenderEventCard(array $event, array $eventPrices): void
{
    $eventId = (int) ($event['id'] ?? 0);
    $eventName = (string) ($event['name'] ?? 'Event');
    $category = (string) ($event['category_name'] ?? 'Event');
    $location = (string) ($event['location'] ?? 'Lokasi belum tersedia');
    $date = locketLandingDate($event['start_date'] ?? null);
    $icon = locketLandingCategoryIcon($category);
    [$statusLabel, $statusClass] = locketLandingEventStatus($event);
    $poster = trim((string) ($event['poster'] ?? ''));

    if ($poster !== '' && filter_var($poster, FILTER_VALIDATE_URL)) {
        $posterUrl = $poster;
    } elseif ($poster !== '') {
        $posterUrl = rtrim(BASE_URL, '/') . '/' . ltrim($poster, '/');
    } else {
        $posterUrl = '';
    }

    $price = $eventPrices[$eventId] ?? null;
    ?>
    <div class="col-12 col-sm-6 col-xl-3">
        <a class="lk-event-card" href="<?= BASE_URL ?>/event-detail.php?id=<?= $eventId ?>">
            <div class="lk-event-card__media">
                <?php if ($posterUrl !== ''): ?>
                    <img src="<?= locketLandingEscape($posterUrl) ?>" alt="Poster <?= locketLandingEscape($eventName) ?>" loading="lazy">
                <?php else: ?>
                    <div class="lk-event-card__placeholder" aria-hidden="true">
                        <i class="bi <?= locketLandingEscape($icon) ?>"></i>
                    </div>
                <?php endif; ?>
                <span class="lk-event-card__status is-<?= locketLandingEscape($statusClass) ?>"><?= locketLandingEscape($statusLabel) ?></span>
            </div>
            <div class="lk-event-card__body">
                <span class="lk-event-card__category"><?= locketLandingEscape($category) ?></span>
                <h3 class="lk-event-card__title"><?= locketLandingEscape($eventName) ?></h3>
                <div class="lk-event-card__meta">
                    <i class="bi bi-calendar-event"></i>
                    <span><?= locketLandingEscape($date) ?></span>
                </div>
                <div class="lk-event-card__meta">
                    <i class="bi bi-geo-alt"></i>
                    <span><?= locketLandingEscape($location) ?></span>
                </div>
                <div class="lk-event-card__foot">
                    <span class="lk-event-card__price-label">
                        <?php if ($price !== null): ?>
                            Mulai dari <strong>Rp<?= number_format((float) $price, 0, ',', '.') ?></strong>
                        <?php else: ?>
                            <strong>Tiket segera hadir</strong>
                        <?php endif; ?>
                    </span>
                    <span class="lk-event-card__go" aria-hidden="true"><i class="bi bi-arrow-right"></i></span>
                </div>
            </div>
        </a>
    </div>
    <?php
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="locket-landing">
    <div class="lk-container py-4 py-lg-5">

        <section class="lk-hero" aria-labelledby="heroTitle">
            <div class="row g-0 align-items-stretch">
                <div class="col-lg-7 lk-hero__body">
                    <div class="lk-hero__copy">
                        <p class="lk-hero__eyebrow">YOUR TICKET TO EVERY MOMENT</p>
                        <h1 class="lk-hero__title" id="heroTitle">
                            Temukan Event Seru<br>di <span class="lk-hero__brand">LOCKET</span>
                        </h1>
                        <p class="lk-hero__text">
                            Mulai dari konser, seminar, teknologi, hingga festival kuliner.
                            Temukan pengalaman seru berikutnya dalam satu tempat.
                        </p>
                        <a href="#rekomendasi" class="lk-btn-light">
                            Jelajahi event <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-5 lk-hero__visual">
                    <img src="<?= BASE_URL ?>/assets/images/hero-banner.webp" alt="Ilustrasi festival musik" class="lk-hero__img">
                </div>
            </div>
        </section>

        <?php if ($keyword !== ''): ?>
            <div class="lk-search-result" role="status">
                Hasil pencarian untuk <strong><?= locketLandingEscape($keyword) ?></strong>
                <a href="<?= BASE_URL ?>/index.php">Hapus pencarian</a>
            </div>
        <?php endif; ?>

        <section id="rekomendasi" class="lk-section">
            <div class="lk-section__heading">
                <div>
                    <span class="lk-section__eyebrow">PILIHAN UNTUKMU</span>
                    <h2 class="lk-section-title">Rekomendasi Event</h2>
                </div>
                <a href="#kategori" class="lk-see-all">Jelajahi <i class="bi bi-arrow-right"></i></a>
            </div>

            <?php if ($recommendations): ?>
                <div class="row g-3 g-xl-4">
                    <?php foreach ($recommendations as $event): ?>
                        <?php locketLandingRenderEventCard($event, $eventPrices); ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="lk-empty-state">
                    <i class="bi bi-calendar2-x"></i>
                    <h3>Belum ada event yang tersedia</h3>
                    <p>Event yang dipublikasikan akan muncul di sini.</p>
                </div>
            <?php endif; ?>
        </section>

        
        <section id="kategori" class="lk-section lk-category-section">

            <div class="lk-section__heading">
                <div>
                    <span class="lk-section__eyebrow">
                        TEMUKAN YANG KAMU SUKA
                    </span>
                    <h2 class="lk-section-title">
                        Jelajahi Kategori
                    </h2>
                </div>
            </div>

            
        <section id="kategori" class="lk-section lk-category-section">

            <div class="lk-section__heading">
                <div>
                    <span class="lk-section__eyebrow">
                        TEMUKAN YANG KAMU SUKA
                    </span>
                    <h2 class="lk-section-title">
                        Jelajahi Kategori
                    </h2>
                </div>
            </div>

            <div class="lk-category-list"
                style="display:flex; flex-direction:row; gap:14px; width:100%;">

                <?php foreach ($landingCategories as $category): ?>

                    <a
                        class="lk-category"
                        href="<?= BASE_URL ?>/index.php?q=<?= rawurlencode($category['query']) ?>"
                        style="flex:1 1 0; width:20%; min-width:0;"
                    >
                        <i class="bi <?= locketLandingEscape($category['icon']) ?>"></i>

                        <span>
                            <?= locketLandingEscape($category['label']) ?>
                        </span>
                    </a>

                <?php endforeach; ?>

            </div>

        </section>


        </section>


        <section id="event-terdekat" class="lk-section">
            <div class="lk-section__heading">
                <div>
                    <span class="lk-section__eyebrow">JANGAN SAMPAI TERLEWAT</span>
                    <h2 class="lk-section-title">Event Terdekat</h2>
                </div>
                <a href="#rekomendasi" class="lk-see-all">Lihat event <i class="bi bi-arrow-right"></i></a>
            </div>

            <?php if ($nearestEvents): ?>
                <div class="row g-3 g-xl-4">
                    <?php foreach ($nearestEvents as $event): ?>
                        <?php locketLandingRenderEventCard($event, $eventPrices); ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="lk-empty-state lk-empty-state--compact">
                    <i class="bi bi-calendar-check"></i>
                    <p>Belum ada event mendatang. Coba cek lagi nanti.</p>
                </div>
            <?php endif; ?>
        </section>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

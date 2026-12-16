<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/ticket_functions.php';

requireAdmin();

$layout = 'admin';
$activePage = 'tickets';
$pageTitle = 'Tiket | LOCKET';
$adminSearchPlaceholder = 'Cari Event';
$adminSearchAction = rtrim(BASE_URL, '/') . '/admin/tickets/index.php';
$extraStyles = ['assets/css/admin-tickets.css'];

$baseUrl = rtrim(BASE_URL, '/');

// Pencarian pada navbar mencari nama event, sedangkan pencarian lokal mencari nama tiket.
$eventKeyword = isset($_GET['q']) && is_string($_GET['q'])
    ? trim($_GET['q'])
    : '';
$ticketKeyword = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';

$eventKeyword = mb_substr($eventKeyword, 0, 150);
$ticketKeyword = mb_substr($ticketKeyword, 0, 100);

$eventFilter = validateTicketId($_GET['event_id'] ?? null);
$statusFilter = isset($_GET['status']) && is_string($_GET['status'])
    ? $_GET['status']
    : '';

if (!in_array($statusFilter, ['', 'available', 'soldout'], true)) {
    $statusFilter = '';
}

$page = filter_var(
    $_GET['page'] ?? 1,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$page = $page === false ? 1 : $page;
$perPage = 6;
$offset = ($page - 1) * $perPage;

$events = [];
$tickets = [];
$totalTickets = 0;
$totalPages = 1;
$error = getFlash('error');
$success = getFlash('success');

try {
    // Daftar event untuk dropdown filter dan formulir tambah tiket.
    $eventStmt = $pdo->query(
        "SELECT id, name, status
         FROM events
         ORDER BY start_date DESC, id DESC"
    );
    $events = $eventStmt->fetchAll(PDO::FETCH_ASSOC);

    $conditions = [];
    $params = [];

    if ($eventKeyword !== '') {
        $conditions[] = 'e.name LIKE :event_keyword';
        $params['event_keyword'] = '%' . $eventKeyword . '%';
    }

    if ($ticketKeyword !== '') {
        $conditions[] = 'tt.name LIKE :ticket_keyword';
        $params['ticket_keyword'] = '%' . $ticketKeyword . '%';
    }

    if ($eventFilter > 0) {
        $conditions[] = 'tt.event_id = :event_id';
        $params['event_id'] = $eventFilter;
    }

    if ($statusFilter === 'available') {
        $conditions[] = 'tt.quota > COALESCE(ticket_sales.reserved, 0)';
    } elseif ($statusFilter === 'soldout') {
        $conditions[] = 'tt.quota <= COALESCE(ticket_sales.reserved, 0)';
    }

    $whereSql = $conditions
        ? 'WHERE ' . implode(' AND ', $conditions)
        : '';

    $salesJoin = "
        LEFT JOIN (
            SELECT
                bd.ticket_type_id,
                SUM(
                    CASE
                        WHEN b.status = 'Paid' THEN bd.quantity
                        ELSE 0
                    END
                ) AS sold,
                SUM(
                    CASE
                        WHEN b.status IN ('Pending', 'Paid') THEN bd.quantity
                        ELSE 0
                    END
                ) AS reserved
            FROM booking_details bd
            INNER JOIN bookings b ON b.id = bd.booking_id
            GROUP BY bd.ticket_type_id
        ) ticket_sales ON ticket_sales.ticket_type_id = tt.id
    ";

    // Hitung seluruh hasil agar pagination akurat.
    $countSql = "
        SELECT COUNT(*)
        FROM ticket_types tt
        INNER JOIN events e ON e.id = tt.event_id
        $salesJoin
        $whereSql
    ";

    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalTickets = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalTickets / $perPage));

    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
    }

    $ticketSql = "
        SELECT
            tt.id,
            tt.event_id,
            tt.name AS ticket_name,
            tt.price,
            tt.quota,
            e.name AS event_name,
            e.location AS event_location,
            e.start_date AS event_start_date,
            e.status AS event_status,
            COALESCE(ticket_sales.sold, 0) AS sold,
            COALESCE(ticket_sales.reserved, 0) AS reserved,
            GREATEST(
                tt.quota - COALESCE(ticket_sales.reserved, 0),
                0
            ) AS remaining_quota
        FROM ticket_types tt
        INNER JOIN events e ON e.id = tt.event_id
        $salesJoin
        $whereSql
        ORDER BY e.start_date DESC, tt.id DESC
        LIMIT :limit OFFSET :offset
    ";

    $ticketStmt = $pdo->prepare($ticketSql);

    foreach ($params as $key => $value) {
        $ticketStmt->bindValue(':' . $key, $value);
    }

    $ticketStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $ticketStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $ticketStmt->execute();
    $tickets = $ticketStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Gagal memuat daftar tiket. Silakan muat ulang halaman.';
}

$formatRupiah = static function ($amount): string {
    return 'Rp' . number_format((float) $amount, 2, ',', '.');
};

$buildPageUrl = static function (int $targetPage) use (
    $eventKeyword,
    $ticketKeyword,
    $eventFilter,
    $statusFilter
): string {
    $query = [
        'q' => $eventKeyword,
        'search' => $ticketKeyword,
        'event_id' => $eventFilter ?: '',
        'status' => $statusFilter,
        'page' => $targetPage,
    ];

    $query = array_filter(
        $query,
        static fn($value): bool => $value !== '' && $value !== null
    );

    return '?' . http_build_query($query);
};

require_once __DIR__ . '/../../includes/header.php';

?>

<div class="ticket-page">

    <section class="ticket-page-heading">
        <h1>Tiket</h1>
        <p>Kelola jenis tiket, harga, dan ketersediaan tiket.</p>
    </section>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show ticket-alert" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= locketEscape($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show ticket-alert" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i>
            <?= locketEscape($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <section class="ticket-list-section" aria-labelledby="ticketListTitle">

        <div class="ticket-list-heading">
            <h2 id="ticketListTitle">Daftar Tiket</h2>

            <button
                type="button"
                class="ticket-add-button"
                data-bs-toggle="modal"
                data-bs-target="#addTicketModal"
                <?= empty($events) ? 'disabled' : '' ?>
            >
                <i class="bi bi-plus-lg"></i>
                Tambah Tiket
            </button>
        </div>

        <form class="ticket-toolbar" method="GET" action="<?= locketEscape($baseUrl . '/admin/tickets/index.php') ?>">
            <input type="hidden" name="q" value="<?= locketEscape($eventKeyword) ?>">

            <label class="ticket-search-box">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input
                    type="search"
                    name="search"
                    value="<?= locketEscape($ticketKeyword) ?>"
                    placeholder="Cari jenis tiket..."
                    aria-label="Cari jenis tiket"
                >
            </label>

            <label class="visually-hidden" for="ticketEventFilter">Filter event</label>
            <select class="ticket-filter-select" id="ticketEventFilter" name="event_id">
                <option value="">Semua Event</option>
                <?php foreach ($events as $event): ?>
                    <option
                        value="<?= (int) $event['id'] ?>"
                        <?= $eventFilter === (int) $event['id'] ? 'selected' : '' ?>
                    >
                        <?= locketEscape($event['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label class="visually-hidden" for="ticketStatusFilter">Filter status tiket</label>
            <select class="ticket-filter-select" id="ticketStatusFilter" name="status">
                <option value="">Semua Status</option>
                <option value="available" <?= $statusFilter === 'available' ? 'selected' : '' ?>>Tersedia</option>
                <option value="soldout" <?= $statusFilter === 'soldout' ? 'selected' : '' ?>>Habis</option>
            </select>

            <button class="ticket-filter-submit" type="submit">Terapkan</button>
        </form>

                <div class="ticket-card-list">
            <?php if (empty($tickets)): ?>
                <div class="ticket-empty-state">
                    <i class="bi bi-ticket-perforated"></i>
                    <h3><?= $totalTickets === 0 ? 'Belum ada tiket' : 'Tiket tidak ditemukan' ?></h3>
                    <p>
                        <?= $totalTickets === 0
                            ? 'Tambahkan jenis tiket untuk event yang tersedia.'
                            : 'Coba ubah kata kunci atau filter pencarian.' ?>
                    </p>
                </div>
            <?php else: ?>
                <?php foreach ($tickets as $ticket): ?>
                    <?php
                        $isAvailable = (int) $ticket['remaining_quota'] > 0;
                        $statusLabel = $isAvailable ? 'Tersedia' : 'Habis';
                        $statusClass = $isAvailable ? 'available' : 'soldout';
                    ?>

                    <article class="ticket-card">
                        <div class="ticket-card-heading">
                            <div class="ticket-card-title-group">
                                <h3><?= locketEscape($ticket['ticket_name']) ?></h3>
                                <p><?= locketEscape($ticket['event_name']) ?></p>
                            </div>
                        </div>

                        <div class="ticket-card-bottom">
                            <div class="ticket-metric">
                                <span>Harga</span>
                                <strong><?= locketEscape($formatRupiah($ticket['price'])) ?></strong>
                            </div>

                            <div class="ticket-metric">
                                <span>Kuota</span>
                                <strong><?= number_format((int) $ticket['quota'], 0, ',', '.') ?></strong>
                            </div>

                            <div class="ticket-metric">
                                <span>Terjual</span>
                                <strong><?= number_format((int) $ticket['sold'], 0, ',', '.') ?></strong>
                            </div>

                            <div class="ticket-metric">
                                <span>Status</span>
                                <strong class="ticket-status <?= $statusClass ?>">
                                    <?= $statusLabel ?>
                                </strong>
                            </div>

                            <div class="ticket-card-actions" aria-label="Aksi tiket">
                                <button
                                    type="button"
                                    class="ticket-action view-ticket-button"
                                    title="Lihat detail"
                                    aria-label="Lihat detail <?= locketEscape($ticket['ticket_name']) ?>"
                                    data-ticket='<?= locketEscape(json_encode([
                                        'id' => (int) $ticket['id'],
                                        'event_id' => (int) $ticket['event_id'],
                                        'ticket_name' => $ticket['ticket_name'],
                                        'event_name' => $ticket['event_name'],
                                        'event_location' => $ticket['event_location'],
                                        'price' => $ticket['price'],
                                        'quota' => (int) $ticket['quota'],
                                        'sold' => (int) $ticket['sold'],
                                        'reserved' => (int) $ticket['reserved'],
                                        'remaining' => (int) $ticket['remaining_quota'],
                                        'status' => $statusLabel,
                                    ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG)) ?>'
                                >
                                    <i class="bi bi-eye"></i>
                                </button>

                                <button
                                    type="button"
                                    class="ticket-action edit-ticket-button"
                                    title="Edit tiket"
                                    aria-label="Edit <?= locketEscape($ticket['ticket_name']) ?>"
                                    data-ticket='<?= locketEscape(json_encode([
                                        'id' => (int) $ticket['id'],
                                        'event_id' => (int) $ticket['event_id'],
                                        'ticket_name' => $ticket['ticket_name'],
                                        'event_name' => $ticket['event_name'],
                                        'price' => $ticket['price'],
                                        'quota' => (int) $ticket['quota'],
                                    ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG)) ?>'
                                >
                                    <i class="bi bi-pencil"></i>
                                </button>

                                <button
                                    type="button"
                                    class="ticket-action delete-ticket-button"
                                    title="Hapus tiket"
                                    aria-label="Hapus <?= locketEscape($ticket['ticket_name']) ?>"
                                    data-ticket-id="<?= (int) $ticket['id'] ?>"
                                    data-event-id="<?= (int) $ticket['event_id'] ?>"
                                    data-ticket-name="<?= locketEscape($ticket['ticket_name']) ?>"
                                >
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="ticket-list-footer">
            <span>
                Menampilkan
                <?= $totalTickets > 0 ? ($offset + 1) : 0 ?>-<?= min($offset + count($tickets), $totalTickets) ?>
                dari <?= $totalTickets ?> data
            </span>

            <?php if ($totalPages > 1): ?>
                <nav class="ticket-pagination" aria-label="Navigasi halaman tiket">
                    <?php if ($page > 1): ?>
                        <a href="<?= locketEscape($buildPageUrl($page - 1)) ?>" aria-label="Halaman sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    <?php endif; ?>

                    <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                        <a
                            href="<?= locketEscape($buildPageUrl($pageNumber)) ?>"
                            class="<?= $pageNumber === $page ? 'active' : '' ?>"
                            <?= $pageNumber === $page ? 'aria-current="page"' : '' ?>
                        >
                            <?= $pageNumber ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= locketEscape($buildPageUrl($page + 1)) ?>" aria-label="Halaman berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>

    </section>
</div>

<!-- Modal tambah tiket -->
<div class="modal fade" id="addTicketModal" tabindex="-1" aria-labelledby="addTicketModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ticket-modal-content">
            <form action="<?= locketEscape($baseUrl . '/admin/tickets/store.php') ?>" method="POST">
                <div class="modal-header">
                    <div>
                        <span class="ticket-modal-eyebrow">MANAJEMEN TIKET</span>
                        <h2 class="modal-title" id="addTicketModalTitle">Tambah Tiket</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= locketEscape(csrfToken()) ?>">

                    <div class="mb-3">
                        <label class="form-label" for="addTicketEvent">Event</label>
                        <select class="form-select" id="addTicketEvent" name="event_id" required>
                            <option value="">Pilih event</option>
                            <?php foreach ($events as $event): ?>
                                <option value="<?= (int) $event['id'] ?>">
                                    <?= locketEscape($event['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="addTicketName">Jenis Tiket</label>
                        <input class="form-control" type="text" id="addTicketName" name="name" maxlength="100" placeholder="Contoh: Regular" required>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="addTicketPrice">Harga (Rp)</label>
                            <input class="form-control" type="number" id="addTicketPrice" name="price" min="0" max="9999999999.99" step="0.01" placeholder="100000" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="addTicketQuota">Kuota</label>
                            <input class="form-control" type="number" id="addTicketQuota" name="quota" min="1" step="1" placeholder="150" required>
                        </div>
                    </div>
                    <p class="ticket-form-note">Pastikan kuota sesuai kapasitas event.</p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="ticket-modal-cancel" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="ticket-modal-submit">Simpan Tiket</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal edit tiket -->
<div class="modal fade" id="editTicketModal" tabindex="-1" aria-labelledby="editTicketModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ticket-modal-content">
            <form action="<?= locketEscape($baseUrl . '/admin/tickets/update.php') ?>" method="POST" id="editTicketForm">
                <div class="modal-header">
                    <div>
                        <span class="ticket-modal-eyebrow">MANAJEMEN TIKET</span>
                        <h2 class="modal-title" id="editTicketModalTitle">Edit Tiket</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= locketEscape(csrfToken()) ?>">
                    <input type="hidden" name="id" id="editTicketId">
                    <input type="hidden" name="event_id" id="editTicketEventId">

                    <div class="ticket-event-readonly">
                        <span>Event</span>
                        <strong id="editTicketEventName">-</strong>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="editTicketName">Jenis Tiket</label>
                        <input class="form-control" type="text" id="editTicketName" name="name" maxlength="100" required>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="editTicketPrice">Harga (Rp)</label>
                            <input class="form-control" type="number" id="editTicketPrice" name="price" min="0" max="9999999999.99" step="0.01" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="editTicketQuota">Kuota</label>
                            <input class="form-control" type="number" id="editTicketQuota" name="quota" min="1" step="1" required>
                        </div>
                    </div>
                    <p class="ticket-form-note">Kuota tidak boleh lebih kecil daripada jumlah tiket yang sudah dipesan.</p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="ticket-modal-cancel" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="ticket-modal-submit">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal detail tiket -->
<div class="modal fade" id="viewTicketModal" tabindex="-1" aria-labelledby="viewTicketModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ticket-modal-content">
            <div class="modal-header">
                <div>
                    <span class="ticket-modal-eyebrow">INFORMASI TIKET</span>
                    <h2 class="modal-title" id="viewTicketModalTitle">Detail Tiket</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <h3 class="ticket-detail-name" id="viewTicketName">-</h3>
                <p class="ticket-detail-event" id="viewTicketEvent">-</p>
                <div class="ticket-detail-grid">
                    <div><span>Harga</span><strong id="viewTicketPrice">-</strong></div>
                    <div><span>Kuota</span><strong id="viewTicketQuota">-</strong></div>
                    <div><span>Terjual</span><strong id="viewTicketSold">-</strong></div>
                    <div><span>Sisa kuota</span><strong id="viewTicketRemaining">-</strong></div>
                </div>
                <div class="ticket-detail-status" id="viewTicketStatus">-</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="ticket-modal-cancel" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal konfirmasi hapus -->
<div class="modal fade" id="deleteTicketModal" tabindex="-1" aria-labelledby="deleteTicketModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content ticket-modal-content">
            <form action="<?= locketEscape($baseUrl . '/admin/tickets/delete.php') ?>" method="POST">
                <div class="modal-body ticket-delete-body">
                    <div class="ticket-delete-icon"><i class="bi bi-trash3"></i></div>
                    <h2 id="deleteTicketModalTitle">Hapus Tiket?</h2>
                    <p>Jenis tiket <strong id="deleteTicketName">ini</strong> akan dihapus.</p>
                    <input type="hidden" name="csrf_token" value="<?= locketEscape(csrfToken()) ?>">
                    <input type="hidden" name="id" id="deleteTicketId">
                    <input type="hidden" name="event_id" id="deleteTicketEventId">
                </div>
                <div class="modal-footer">
                    <button type="button" class="ticket-modal-cancel" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="ticket-modal-delete">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraScripts = ['assets/js/admin-tickets.js'];
require_once __DIR__ . '/../../includes/footer.php';
?>

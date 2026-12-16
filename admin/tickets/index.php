<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/booking_functions.php';

requireAdmin();

$layout = 'admin';
$activePage = 'tickets';
$pageTitle = 'Kelola Tiket Event | LOCKET';
$adminSearchPlaceholder = 'Cari event...';

$keyword = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
if (mb_strlen($keyword) > 150) {
    $keyword = mb_substr($keyword, 0, 150);
}

$events = [];
$dbError = null;
$success = getFlash('success');
$error = getFlash('error');

try {
    $sql = "SELECT
                e.id,
                e.name,
                e.start_date,
                e.status,
                c.name AS category_name,
                COUNT(DISTINCT tt.id) AS ticket_type_count,
                COALESCE(SUM(tt.quota), 0) AS total_quota,
                COALESCE(SUM(b_res.reserved), 0) AS total_reserved
            FROM events e
            INNER JOIN event_categories c ON c.id = e.category_id
            LEFT JOIN ticket_types tt ON tt.event_id = e.id
            LEFT JOIN (
                SELECT bd.ticket_type_id, SUM(bd.quantity) AS reserved
                FROM booking_details bd
                INNER JOIN bookings bk ON bk.id = bd.booking_id
                WHERE bk.status IN ('Pending', 'Paid')
                GROUP BY bd.ticket_type_id
            ) b_res ON b_res.ticket_type_id = tt.id";

    $params = [];
    if ($keyword !== '') {
        $sql .= " WHERE (
                      e.name LIKE :kw_name
                      OR c.name LIKE :kw_cat
                      OR e.location LIKE :kw_loc
                  )";
        $search = '%' . $keyword . '%';
        $params['kw_name'] = $search;
        $params['kw_cat'] = $search;
        $params['kw_loc'] = $search;
    }

    $sql .= " GROUP BY e.id, e.name, e.start_date, e.status, c.name
              ORDER BY e.start_date DESC, e.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $events = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $dbError = 'Gagal mengambil ringkasan tiket event.';
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Kelola Tiket</h1>
            <p class="text-muted mb-0">Pilih event untuk menambah, mengubah, atau memantau kuota jenis tiket.</p>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= h($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <?php if ($error || $dbError): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= h($error ?: $dbError) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <form method="GET" action="<?= h(BASE_URL . '/admin/tickets/index.php') ?>" class="row g-2 align-items-center mb-3">
        <div class="col-md-5">
            <input
                type="search"
                name="q"
                class="form-control"
                placeholder="Cari nama event, kategori, atau lokasi..."
                value="<?= h($keyword) ?>"
                maxlength="150"
            >
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-locket">Cari</button>
            <?php if ($keyword !== ''): ?>
                <a href="<?= h(BASE_URL . '/admin/tickets/index.php') ?>" class="btn btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="card border-dark">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Event</th>
                        <th>Kategori</th>
                        <th class="text-center">Jenis Tiket</th>
                        <th class="text-center">Total Kuota</th>
                        <th class="text-center">Dipesan</th>
                        <th class="text-center">Sisa Kuota</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($events)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada event.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($events as $event): ?>
                            <?php
                                $quota = (int) $event['total_quota'];
                                $reserved = (int) $event['total_reserved'];
                                $remaining = max(0, $quota - $reserved);
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= h($event['name']) ?></div>
                                    <div class="small text-muted"><?= h($event['start_date']) ?></div>
                                </td>
                                <td><?= h($event['category_name']) ?></td>
                                <td class="text-center"><?= (int) $event['ticket_type_count'] ?></td>
                                <td class="text-center"><?= number_format($quota, 0, ',', '.') ?></td>
                                <td class="text-center"><?= number_format($reserved, 0, ',', '.') ?></td>
                                <td class="text-center fw-semibold"><?= number_format($remaining, 0, ',', '.') ?></td>
                                <td class="text-end">
                                    <a
                                        href="<?= h(BASE_URL . '/admin/ticket-types/index.php?event_id=' . (int) $event['id']) ?>"
                                        class="btn btn-sm btn-locket"
                                    >
                                        <i class="bi bi-ticket-perforated me-1"></i>Kelola Tiket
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

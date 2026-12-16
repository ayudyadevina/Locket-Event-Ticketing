
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/ticket_functions.php';

requireAdmin();

$baseUrl = rtrim(BASE_URL, '/');

$eventId = validateTicketId($_GET['event_id'] ?? null);


// Jika ID event tidak valid, kembali ke daftar event
if ($eventId === 0) {

    setFlash('error', 'Silakan pilih event terlebih dahulu.');

    header('Location: ' . $baseUrl . '/admin/tickets/index.php');
    exit;
}


// Ambil informasi event
$event = getTicketEvent($pdo, $eventId);

if (!$event) {

    setFlash('error', 'Event tidak ditemukan.');

    header('Location: ' . $baseUrl . '/admin/tickets/index.php');
    exit;
}


// Ambil jenis tiket
$tickets = [];
$error = getFlash('error');
$success = getFlash('success');

try {

    $tickets = getAdminTicketTypesByEventId(
        $pdo,
        $eventId
    );

} catch (Throwable $e) {

    error_log($e->getMessage());

    $error = 'Gagal memuat jenis tiket. Silakan coba lagi.';
}


// Pencarian jenis tiket dari topbar admin
$keyword = isset($_GET['q']) && is_string($_GET['q'])
    ? trim($_GET['q'])
    : '';

$keyword = mb_substr($keyword, 0, 150);

if ($keyword !== '') {

    $tickets = array_values(
        array_filter(
            $tickets,
            static function ($ticket) use ($keyword) {

                return stripos(
                    (string) $ticket['name'],
                    $keyword
                ) !== false;
            }
        )
    );
}


$layout = 'admin';
$activePage = 'tickets';
$pageTitle = 'Jenis Tiket | LOCKET';

$adminSearchPlaceholder = 'Cari jenis tiket...';

$adminSearchAction = $baseUrl
    . '/admin/ticket-types/index.php?event_id='
    . $eventId;


require_once __DIR__ . '/../../includes/header.php';

?>


<!-- PAGE HEADER -->

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">

    <div>

        <span class="small fw-semibold text-primary">
            TICKET MANAGEMENT
        </span>

        <h1 class="h3 fw-bold mt-1 mb-2">
            Kelola Jenis Tiket
        </h1>

        <p class="text-secondary mb-0">
            Atur harga, kuota, dan ketersediaan tiket event.
        </p>

    </div>


    <a
        href="<?= locketEscape($baseUrl . '/admin/tickets/index.php') ?>"
        class="btn btn-outline-secondary"
    >
        <i class="bi bi-arrow-left me-1"></i>
        Kembali ke Daftar Event
    </a>

</div>


<!-- EVENT INFORMATION -->

<div class="card border-0 shadow-sm rounded-4 mb-4">

    <div class="card-body p-4">

        <div class="d-flex align-items-start gap-3">

            <div
                class="rounded-3 bg-primary-subtle text-primary
                       d-flex align-items-center justify-content-center"
                style="width: 48px; height: 48px; flex-shrink: 0;"
            >
                <i class="bi bi-calendar-event fs-4"></i>
            </div>

            <div>

                <div class="small text-secondary mb-1">
                    Event yang sedang dikelola
                </div>

                <h2 class="h5 fw-bold mb-1">
                    <?= locketEscape($event['name']) ?>
                </h2>

                <span class="badge text-bg-light border text-dark">
                    Event ID: <?= (int) $eventId ?>
                </span>

            </div>

        </div>

    </div>

</div>


<!-- ALERT -->

<?php if ($success): ?>

    <div class="alert alert-success alert-dismissible fade show" role="alert">

        <i class="bi bi-check-circle-fill me-2"></i>

        <?= locketEscape($success) ?>

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
            aria-label="Tutup"
        ></button>

    </div>

<?php endif; ?>


<?php if ($error): ?>

    <div class="alert alert-danger alert-dismissible fade show" role="alert">

        <i class="bi bi-exclamation-circle-fill me-2"></i>

        <?= locketEscape($error) ?>

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
            aria-label="Tutup"
        ></button>

    </div>

<?php endif; ?>


<!-- ADD TICKET TYPE -->

<div class="card border-0 shadow-sm rounded-4 mb-4">

    <div class="card-header bg-white border-0 px-4 pt-4">

        <h2 class="h5 fw-bold mb-1">
            <i class="bi bi-plus-circle text-primary me-2"></i>
            Tambah Jenis Tiket
        </h2>

        <p class="small text-secondary mb-0">
            Masukkan informasi tiket baru untuk event ini.
        </p>

    </div>


    <div class="card-body p-4">

        <form
            action="<?= locketEscape($baseUrl . '/admin/ticket-types/store.php') ?>"
            method="POST"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= locketEscape(csrfToken()) ?>"
            >

            <input
                type="hidden"
                name="event_id"
                value="<?= (int) $eventId ?>"
            >


            <div class="row g-3">

                <div class="col-12 col-md-4">

                    <label for="ticketName" class="form-label fw-semibold">
                        Nama Tiket
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="ticketName"
                        name="name"
                        maxlength="100"
                        placeholder="Contoh: Regular, VIP, VVIP"
                        required
                    >

                </div>


                <div class="col-12 col-md-4">

                    <label for="ticketPrice" class="form-label fw-semibold">
                        Harga Tiket (Rp)
                    </label>

                    <input
                        type="number"
                        class="form-control"
                        id="ticketPrice"
                        name="price"
                        min="0"
                        step="0.01"
                        placeholder="Contoh: 150000"
                        required
                    >

                </div>


                <div class="col-12 col-md-4">

                    <label for="ticketQuota" class="form-label fw-semibold">
                        Kuota Tiket
                    </label>

                    <input
                        type="number"
                        class="form-control"
                        id="ticketQuota"
                        name="quota"
                        min="1"
                        step="1"
                        placeholder="Contoh: 100"
                        required
                    >

                </div>

            </div>


            <div class="d-flex justify-content-end mt-4">

                <button type="submit" class="btn btn-primary px-4">

                    <i class="bi bi-plus-lg me-2"></i>
                    Tambahkan Tiket

                </button>

            </div>

        </form>

    </div>

</div>


<!-- TICKET TYPE LIST -->

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">

    <div>

        <h2 class="h5 fw-bold mb-1">
            Daftar Jenis Tiket
        </h2>

        <p class="small text-secondary mb-0">
            <?= count($tickets) ?> jenis tiket ditemukan.
        </p>

    </div>

</div>


<?php if (empty($tickets)): ?>

    <div class="card border-0 shadow-sm rounded-4">

        <div class="card-body text-center py-5">

            <i class="bi bi-ticket-perforated display-4 text-secondary"></i>

            <h3 class="h5 fw-bold mt-3">
                <?= $keyword !== ''
                    ? 'Jenis tiket tidak ditemukan'
                    : 'Belum ada jenis tiket' ?>
            </h3>

            <p class="text-secondary mb-0">
                <?= $keyword !== ''
                    ? 'Coba kata kunci pencarian lainnya.'
                    : 'Tambahkan jenis tiket menggunakan formulir di atas.' ?>
            </p>

        </div>

    </div>


<?php else: ?>


    <div class="row g-3">

        <?php foreach ($tickets as $ticket): ?>

            <?php

                $quota = (int) $ticket['quota'];
                $reserved = (int) $ticket['reserved'];

                $remaining = max(
                    0,
                    (int) $ticket['remaining_quota']
                );

                $percentage = $quota > 0
                    ? min(100, round(($reserved / $quota) * 100))
                    : 0;

                $soldOut = $remaining <= 0;

            ?>


            <div class="col-12">

                <div class="card border-0 shadow-sm rounded-4">

                    <div class="card-body p-4">


                        <!-- TICKET HEADER -->

                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">

                            <div>

                                <h3 class="h5 fw-bold mb-1">
                                    <?= locketEscape($ticket['name']) ?>
                                </h3>

                                <div class="fs-5 fw-bold text-primary">

                                    Rp<?= number_format(
                                        (float) $ticket['price'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?>

                                </div>

                            </div>


                            <?php if ($soldOut): ?>

                                <span class="badge text-bg-danger">
                                    Sold Out
                                </span>

                            <?php else: ?>

                                <span class="badge text-bg-success">
                                    Tersedia
                                </span>

                            <?php endif; ?>

                        </div>


                        <!-- QUOTA INFORMATION -->

                        <div class="row g-3 mb-4">

                            <div class="col-4">

                                <div class="small text-secondary">
                                    Total Kuota
                                </div>

                                <div class="fw-bold fs-5">
                                    <?= $quota ?>
                                </div>

                            </div>


                            <div class="col-4">

                                <div class="small text-secondary">
                                    Dipesan
                                </div>

                                <div class="fw-bold fs-5">
                                    <?= $reserved ?>
                                </div>

                            </div>


                            <div class="col-4">

                                <div class="small text-secondary">
                                    Sisa Kuota
                                </div>

                                <div class="fw-bold fs-5 <?= $soldOut ? 'text-danger' : 'text-success' ?>">
                                    <?= $remaining ?>
                                </div>

                            </div>

                        </div>


                        <div class="progress mb-4" style="height: 8px;">

                            <div
                                class="progress-bar <?= $soldOut ? 'bg-danger' : 'bg-primary' ?>"
                                role="progressbar"
                                style="width: <?= $percentage ?>%;"
                                aria-valuenow="<?= $percentage ?>"
                                aria-valuemin="0"
                                aria-valuemax="100"
                            ></div>

                        </div>


                        <hr>


                        <!-- UPDATE TICKET TYPE -->

                        <h4 class="h6 fw-bold mb-3">
                            <i class="bi bi-pencil-square me-2"></i>
                            Edit Jenis Tiket
                        </h4>


                        <form
                            action="<?= locketEscape($baseUrl . '/admin/ticket-types/update.php') ?>"
                            method="POST"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= locketEscape(csrfToken()) ?>"
                            >

                            <input
                                type="hidden"
                                name="event_id"
                                value="<?= (int) $eventId ?>"
                            >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int) $ticket['id'] ?>"
                            >


                            <div class="row g-3 align-items-end">

                                <div class="col-12 col-md-4">

                                    <label class="form-label small fw-semibold">
                                        Nama Tiket
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="name"
                                        value="<?= locketEscape($ticket['name']) ?>"
                                        maxlength="100"
                                        required
                                    >

                                </div>


                                <div class="col-6 col-md-3">

                                    <label class="form-label small fw-semibold">
                                        Harga (Rp)
                                    </label>

                                    <input
                                        type="number"
                                        class="form-control"
                                        name="price"
                                        value="<?= locketEscape($ticket['price']) ?>"
                                        min="0"
                                        step="0.01"
                                        required
                                    >

                                </div>


                                <div class="col-6 col-md-2">

                                    <label class="form-label small fw-semibold">
                                        Kuota
                                    </label>

                                    <input
                                        type="number"
                                        class="form-control"
                                        name="quota"
                                        value="<?= $quota ?>"
                                        min="<?= max(1, $reserved) ?>"
                                        step="1"
                                        required
                                    >

                                </div>


                                <div class="col-12 col-md-3">

                                    <button
                                        type="submit"
                                        class="btn btn-primary w-100"
                                    >

                                        <i class="bi bi-save me-1"></i>
                                        Simpan Perubahan

                                    </button>

                                </div>

                            </div>

                        </form>


                        <!-- DELETE TICKET TYPE -->

                        <div class="d-flex justify-content-end mt-3">

                            <form
                                action="<?= locketEscape($baseUrl . '/admin/ticket-types/delete.php') ?>"
                                method="POST"
                                onsubmit="return confirm('Yakin ingin menghapus jenis tiket ini?')"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= locketEscape(csrfToken()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="event_id"
                                    value="<?= (int) $eventId ?>"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $ticket['id'] ?>"
                                >

                                <button
                                    type="submit"
                                    class="btn btn-sm btn-outline-danger"
                                >

                                    <i class="bi bi-trash me-1"></i>
                                    Hapus Jenis Tiket

                                </button>

                            </form>

                        </div>


                    </div>

                </div>

            </div>


        <?php endforeach; ?>

    </div>


<?php endif; ?>


<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/ticket_functions.php';

requireAdmin();

$eventId = validateTicketId(
    $_GET['event_id'] ?? null
);

$event = $eventId
    ? getTicketEvent($pdo, $eventId)
    : false;

if (!$event) {
    http_response_code(404);
    exit('Event tidak ditemukan.');
}

$tickets = getAdminTicketTypesByEventId(
    $pdo,
    $eventId
);

$error = getFlash('error');
$success = getFlash('success');

function escape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Jenis Tiket</title>
</head>

<body>

    <a href="<?= BASE_URL ?>/admin/events/index.php">
        Kembali ke daftar event
    </a>

    <h1>Kelola Jenis Tiket</h1>

    <h2><?= escape($event['name']) ?></h2>

    <?php if ($error): ?>
        <p style="color: red;">
            <?= escape($error) ?>
        </p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p style="color: green;">
            <?= escape($success) ?>
        </p>
    <?php endif; ?>


    <!-- CREATE TICKET TYPE -->

    <h3>Tambah Jenis Tiket</h3>

    <form action="<?= BASE_URL ?>/admin/ticket-types/store.php"
          method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= escape(csrfToken()) ?>">

        <input type="hidden"
               name="event_id"
               value="<?= escape($eventId) ?>">

        <label>Nama Tiket</label>
        <input type="text"
               name="name"
               maxlength="100"
               required>

        <label>Harga</label>
        <input type="number"
               name="price"
               min="0"
               step="0.01"
               required>

        <label>Kuota</label>
        <input type="number"
               name="quota"
               min="1"
               step="1"
               required>

        <button type="submit">Tambah</button>

    </form>

    <hr>


    <!-- READ TICKET TYPES -->

    <h3>Daftar Jenis Tiket</h3>

    <?php if (empty($tickets)): ?>

        <p>Belum ada jenis tiket.</p>

    <?php else: ?>

        <?php foreach ($tickets as $ticket): ?>

            <h4><?= escape($ticket['name']) ?></h4>

            <p>
                Harga: Rp<?= number_format(
                    (float) $ticket['price'],
                    2, ',', '.'
                ) ?>
            </p>

            <p>
                Total kuota:
                <?= escape($ticket['quota']) ?>
            </p>

            <p>
                Sudah dipesan:
                <?= escape($ticket['reserved']) ?>
            </p>

            <p>
                Sisa kuota:
                <?= escape($ticket['remaining_quota']) ?>
            </p>


            <!-- UPDATE TICKET TYPE -->

            <form action="<?= BASE_URL ?>/admin/ticket-types/update.php"
                  method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= escape(csrfToken()) ?>">

                <input type="hidden"
                       name="event_id"
                       value="<?= escape($eventId) ?>">

                <input type="hidden"
                       name="id"
                       value="<?= escape($ticket['id']) ?>">

                <label>Nama</label>
                <input type="text"
                       name="name"
                       value="<?= escape($ticket['name']) ?>"
                       maxlength="100"
                       required>

                <label>Harga</label>
                <input type="number"
                       name="price"
                       value="<?= escape($ticket['price']) ?>"
                       min="0"
                       step="0.01"
                       required>

                <label>Kuota</label>
                <input type="number"
                       name="quota"
                       value="<?= escape($ticket['quota']) ?>"
                       min="1"
                       step="1"
                       required>

                <button type="submit">
                    Simpan Perubahan
                </button>

            </form>


            <!-- DELETE TICKET TYPE -->

            <form action="<?= BASE_URL ?>/admin/ticket-types/delete.php"
                  method="POST"
                  onsubmit="return confirm('Hapus jenis tiket ini?')">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= escape(csrfToken()) ?>">

                <input type="hidden"
                       name="event_id"
                       value="<?= escape($eventId) ?>">

                <input type="hidden"
                       name="id"
                       value="<?= escape($ticket['id']) ?>">

                <button type="submit">Hapus</button>

            </form>

            <hr>

        <?php endforeach; ?>

    <?php endif; ?>

</body>
</html>

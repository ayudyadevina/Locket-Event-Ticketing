<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/booking_functions.php';

// Ambil dan validasi event.
$eventId = validateTicketId($_GET['event_id'] ?? null);
$event = $eventId ? getBookableEvent($pdo, $eventId) : null;

if (!$event) {
    http_response_code(404);
    exit('Event tidak ditemukan atau tidak tersedia.');
}

// Jika belum login, simpan tujuan booking lalu arahkan ke login.
if (!isLoggedIn()) {
    $_SESSION['_intended_booking'] = [
        'event_id' => $eventId,
        'created_at' => time()
    ];

    setFlash('error', 'Silakan login terlebih dahulu untuk memesan tiket.');
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// Halaman pemesanan hanya untuk customer.
requireRole('user');

$user = currentUser();
$contact = getUserContact($pdo, (int) $user['id']);
$tickets = getAdminTicketTypesByEventId($pdo, $eventId);

$error = getFlash('error');
$success = getFlash('success');

// Siapkan data tiket. Tiket pertama yang masih tersedia otomatis dipilih 1.
$ticketRows = [];
$hasDefaultSelection = false;
$initialSubtotal = 0;

foreach ($tickets as $ticket) {
    $remaining = max(0, (int) ($ticket['remaining_quota'] ?? 0));
    $maxQty = min($remaining, BOOKING_MAX_QUANTITY);

    $initialQty = 0;
    if (!$hasDefaultSelection && $maxQty > 0) {
        $initialQty = 1;
        $hasDefaultSelection = true;
    }

    $initialSubtotal += $initialQty * (float) $ticket['price'];

    $ticketRows[] = [
        'ticket' => $ticket,
        'remaining' => $remaining,
        'maxQty' => $maxQty,
        'initialQty' => $initialQty
    ];
}

$pageTitle = 'Pilih Pesanan | LOCKET';
$layout = 'public';
$footerVariant = 'minimal';
$extraStyles = ['assets/css/booking.css'];

require_once __DIR__ . '/../includes/header.php';

?>

<div class="booking-page">

    <!-- Progress pemesanan -->
    <nav class="booking-progress" aria-label="Tahapan pemesanan">
        <div class="booking-progress-inner">
            <div class="booking-progress-step is-active">
                <span class="step-number">1</span>
                <span class="step-label">Pilih Kategori</span>
            </div>
            <span class="step-arrow" aria-hidden="true">›</span>

            <div class="booking-progress-step">
                <span class="step-number">2</span>
                <span class="step-label">Detail Pesanan</span>
            </div>
            <span class="step-arrow" aria-hidden="true">›</span>

            <div class="booking-progress-step">
                <span class="step-number">3</span>
                <span class="step-label">Metode Pembayaran</span>
            </div>
            <span class="step-arrow" aria-hidden="true">›</span>

            <div class="booking-progress-step">
                <span class="step-number">4</span>
                <span class="step-label">Pembayaran</span>
            </div>
        </div>
    </nav>

    <main class="booking-main">

        <form
            id="bookingForm"
            class="booking-layout"
            action="<?= h(BASE_URL . '/booking/store.php') ?>"
            method="POST"
            data-max-total="<?= (int) BOOKING_MAX_QUANTITY ?>"
        >
            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="event_id" value="<?= (int) $eventId ?>">

            <!-- Kolom kiri: pilihan tiket -->
            <section class="booking-ticket-panel">
                <h1>Pilih Pesananmu</h1>

                <?php if ($error): ?>
                    <div class="booking-alert booking-alert-error" role="alert">
                        <i class="bi bi-exclamation-circle"></i>
                        <span><?= h($error) ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="booking-alert booking-alert-success" role="status">
                        <i class="bi bi-check-circle"></i>
                        <span><?= h($success) ?></span>
                    </div>
                <?php endif; ?>

                <?php if (empty($ticketRows)): ?>

                    <div class="booking-empty">
                        <i class="bi bi-ticket-perforated"></i>
                        <h2>Belum ada jenis tiket</h2>
                        <p>Jenis tiket untuk event ini belum tersedia.</p>
                    </div>

                <?php else: ?>

                    <div class="booking-ticket-list">
                        <?php foreach ($ticketRows as $row): ?>
                            <?php
                                $ticket = $row['ticket'];
                                $remaining = $row['remaining'];
                                $maxQty = $row['maxQty'];
                                $initialQty = $row['initialQty'];
                                $isAvailable = $remaining > 0;
                            ?>

                            <article
                                class="booking-ticket-card <?= $isAvailable ? '' : 'is-sold-out' ?>"
                                data-ticket-card
                                data-ticket-name="<?= h($ticket['name']) ?>"
                                data-price="<?= h((string) (float) $ticket['price']) ?>"
                                data-max="<?= (int) $maxQty ?>"
                            >
                                <div class="ticket-card-heading">
                                    <span class="ticket-status <?= $isAvailable ? 'is-on-sale' : 'is-sold' ?>">
                                        <?= $isAvailable ? 'On Sale' : 'Sold Out' ?>
                                    </span>

                                    <h2><?= h($ticket['name']) ?></h2>
                                </div>

                                <?php if (!empty($ticket['description'])): ?>
                                    <p class="ticket-description">
                                        <?= h($ticket['description']) ?>
                                    </p>
                                <?php endif; ?>

                                <div class="ticket-card-bottom">
                                    <div class="ticket-price-block">
                                        <strong>
                                            Rp<?= number_format((float) $ticket['price'], 0, ',', '.') ?>
                                        </strong>

                                        <?php if ($isAvailable): ?>
                                            <small>Sisa kuota: <?= $remaining ?></small>
                                        <?php else: ?>
                                            <small>Kuota tiket telah habis</small>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($isAvailable): ?>
                                        <div class="booking-quantity" aria-label="Jumlah tiket">
                                            <button
                                                type="button"
                                                class="quantity-button"
                                                data-qty-minus
                                                aria-label="Kurangi jumlah <?= h($ticket['name']) ?>"
                                            >−</button>

                                            <input
                                                type="number"
                                                name="qty[<?= (int) $ticket['id'] ?>]"
                                                value="<?= (int) $initialQty ?>"
                                                min="0"
                                                max="<?= (int) $maxQty ?>"
                                                step="1"
                                                inputmode="numeric"
                                                data-qty-input
                                                aria-label="Jumlah tiket <?= h($ticket['name']) ?>"
                                            >

                                            <button
                                                type="button"
                                                class="quantity-button"
                                                data-qty-plus
                                                aria-label="Tambah jumlah <?= h($ticket['name']) ?>"
                                            >+</button>
                                        </div>
                                    <?php else: ?>
                                        <span class="sold-out-label">Habis</span>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <p class="booking-limit-note">
                        Maksimal <?= (int) BOOKING_MAX_QUANTITY ?> tiket dalam satu pemesanan.
                    </p>

                <?php endif; ?>
            </section>

            <!-- Kolom kanan: ringkasan pesanan -->
            <aside class="booking-summary-card">
                <h2>Detail Pesanan</h2>

                <div class="summary-ticket-heading">
                    <strong>Jenis Tiket</strong>
                    <span id="summaryCount">
                        <?= $hasDefaultSelection ? '1 tiket dipilih' : 'Belum ada tiket dipilih' ?>
                    </span>
                </div>

                <div id="summaryItems" class="summary-items" aria-live="polite">
                    <?php foreach ($ticketRows as $row): ?>
                        <?php if ($row['initialQty'] > 0): ?>
                            <div class="summary-ticket-item">
                                <div class="summary-ticket-name">
                                    <strong><?= h($row['ticket']['name']) ?></strong>
                                    <small>x<?= (int) $row['initialQty'] ?></small>
                                </div>
                                <span>
                                    Rp<?= number_format(
                                        (float) $row['ticket']['price'] * $row['initialQty'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <div class="summary-divider"></div>

                <div class="summary-total-row">
                    <span>Subtotal</span>
                    <strong id="summarySubtotal">
                        Rp<?= number_format($initialSubtotal, 0, ',', '.') ?>
                    </strong>
                </div>

                <div class="summary-divider"></div>

                <div class="summary-total-row summary-grand-total">
                    <strong>Total Bayar</strong>
                    <strong id="summaryTotal">
                        Rp<?= number_format($initialSubtotal, 0, ',', '.') ?>
                    </strong>
                </div>

                <button
                    type="submit"
                    id="bookingSubmit"
                    class="booking-submit-button"
                    <?= $initialSubtotal <= 0 ? 'disabled' : '' ?>
                >
                    Beli Sekarang
                </button>

                <p class="summary-secure-note">
                    <i class="bi bi-shield-check"></i>
                    Pastikan jumlah tiket sudah sesuai sebelum melanjutkan.
                </p>
            </aside>
        </form>

    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('bookingForm');
    if (!form) return;

    const cards = Array.from(form.querySelectorAll('[data-ticket-card]'));
    const summaryItems = document.getElementById('summaryItems');
    const summaryCount = document.getElementById('summaryCount');
    const summarySubtotal = document.getElementById('summarySubtotal');
    const summaryTotal = document.getElementById('summaryTotal');
    const submitButton = document.getElementById('bookingSubmit');
    const maxTotal = Number(form.dataset.maxTotal || 1);

    const formatRupiah = (amount) => {
        return 'Rp' + new Intl.NumberFormat('id-ID', {
            maximumFractionDigits: 0
        }).format(amount);
    };

    const getInput = (card) => card.querySelector('[data-qty-input]');

    const getTotalQuantity = () => {
        return cards.reduce((total, card) => {
            const input = getInput(card);
            return total + (input ? Math.max(0, Number(input.value) || 0) : 0);
        }, 0);
    };

    const getOtherQuantity = (currentCard) => {
        return cards.reduce((total, card) => {
            if (card === currentCard) return total;
            const input = getInput(card);
            return total + (input ? Math.max(0, Number(input.value) || 0) : 0);
        }, 0);
    };

    function updateSummary() {
        let totalQuantity = 0;
        let subtotal = 0;

        summaryItems.replaceChildren();

        cards.forEach((card) => {
            const input = getInput(card);
            if (!input) return;

            const quantity = Math.max(0, Number(input.value) || 0);
            const price = Number(card.dataset.price || 0);
            const lineTotal = quantity * price;

            totalQuantity += quantity;
            subtotal += lineTotal;

            const minusButton = card.querySelector('[data-qty-minus]');
            const plusButton = card.querySelector('[data-qty-plus]');
            const cardMax = Number(card.dataset.max || 0);
            const otherQuantity = getOtherQuantity(card);

            if (minusButton) minusButton.disabled = quantity <= 0;
            if (plusButton) {
                plusButton.disabled =
                    quantity >= cardMax || otherQuantity + quantity >= maxTotal;
            }

            if (quantity > 0) {
                const item = document.createElement('div');
                item.className = 'summary-ticket-item';

                const nameBlock = document.createElement('div');
                nameBlock.className = 'summary-ticket-name';

                const name = document.createElement('strong');
                name.textContent = card.dataset.ticketName || 'Tiket';

                const qty = document.createElement('small');
                qty.textContent = 'x' + quantity;

                const amount = document.createElement('span');
                amount.textContent = formatRupiah(lineTotal);

                nameBlock.append(name, qty);
                item.append(nameBlock, amount);
                summaryItems.appendChild(item);
            }
        });

        summaryCount.textContent = totalQuantity > 0
            ? totalQuantity + ' tiket dipilih'
            : 'Belum ada tiket dipilih';

        summarySubtotal.textContent = formatRupiah(subtotal);
        summaryTotal.textContent = formatRupiah(subtotal);

        submitButton.disabled = totalQuantity === 0;
    }

    cards.forEach((card) => {
        const input = getInput(card);
        if (!input) return;

        const minusButton = card.querySelector('[data-qty-minus]');
        const plusButton = card.querySelector('[data-qty-plus]');

        minusButton.addEventListener('click', function () {
            input.value = Math.max(0, Number(input.value || 0) - 1);
            updateSummary();
        });

        plusButton.addEventListener('click', function () {
            const otherQuantity = getOtherQuantity(card);
            const allowedMax = Math.min(
                Number(card.dataset.max || 0),
                Math.max(0, maxTotal - otherQuantity)
            );

            input.value = Math.min(
                allowedMax,
                Number(input.value || 0) + 1
            );

            updateSummary();
        });

        input.addEventListener('input', function () {
            const otherQuantity = getOtherQuantity(card);
            const allowedMax = Math.min(
                Number(card.dataset.max || 0),
                Math.max(0, maxTotal - otherQuantity)
            );

            let value = Number.parseInt(input.value, 10);
            if (!Number.isFinite(value)) value = 0;

            input.value = Math.max(0, Math.min(value, allowedMax));
            updateSummary();
        });
    });

    form.addEventListener('submit', function (event) {
        if (getTotalQuantity() < 1) {
            event.preventDefault();
            alert('Pilih minimal satu tiket terlebih dahulu.');
        }
    });

    updateSummary();
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>


<?php

/*
|--------------------------------------------------------------------------
| KOMPONEN KARTU EVENT (PUBLIK)
|--------------------------------------------------------------------------
| Digunakan pada homepage dan daftar event.
|
| Variabel yang dibutuhkan:
| $event:
|   id, name, location, start_date,
|   category_name, event_status, poster
|
| $summary:
|   sold_out, min_price, remaining, total_quota
|
| Dependency:
|   includes/ui_helpers.php
|
| Fungsi:
|   locketEscape()
|   formatRupiah()
|   formatTanggalID()
|   publicEventStatusLabel()
|   categoryIcon()
|--------------------------------------------------------------------------
*/

// Status event
$cardStatus = publicEventStatusLabel(
    $event['event_status'] ?? 'Upcoming'
);

// Status ketersediaan tiket
$cardSoldOut = !empty($summary['sold_out']);

// Harga tiket termurah
$cardHasPrice = isset($summary['min_price'])
    && $summary['min_price'] !== null;

// URL detail event
$cardUrl = rtrim(BASE_URL, '/')
    . '/event-detail.php?id='
    . (int) $event['id'];

// Nama event dan kategori
$cardName = $event['name'] ?? 'Event tanpa nama';
$cardCategory = $event['category_name'] ?? '';
$cardLocation = $event['location'] ?? 'Lokasi belum tersedia';

// Poster event
$cardPoster = $event['poster'] ?? '';

?>

<a href="<?= locketEscape($cardUrl) ?>" class="lk-event-card">

    <!-- Poster -->
    <div class="lk-event-card__img">

        <?php if ($cardPoster !== ''): ?>

            <img
                src="<?= locketEscape(
                    rtrim(BASE_URL, '/') . '/' . ltrim($cardPoster, '/')
                ) ?>"
                alt="Poster <?= locketEscape($cardName) ?>"
                loading="lazy"
            >

        <?php else: ?>

            <i
                class="bi <?= locketEscape(categoryIcon($cardCategory)) ?>"
                aria-hidden="true"
            ></i>

        <?php endif; ?>

        <!-- Badge status -->
        <div class="lk-event-card__badges">

            <?php if ($cardSoldOut): ?>

                <span class="lk-badge lk-badge--soldout">
                    Habis
                </span>

            <?php elseif (($event['event_status'] ?? 'Upcoming') !== 'Upcoming'): ?>

                <span class="lk-badge lk-badge--<?= locketEscape($cardStatus[1]) ?>">
                    <?= locketEscape($cardStatus[0]) ?>
                </span>

            <?php endif; ?>

        </div>

    </div>

    <!-- Informasi Event -->
    <div class="lk-event-card__body">

        <!-- Kategori -->
        <div class="lk-event-card__cat">
            <?= locketEscape($cardCategory) ?>
        </div>

        <!-- Nama Event -->
        <h3 class="lk-event-card__title">
            <?= locketEscape($cardName) ?>
        </h3>

        <!-- Tanggal -->
        <div class="lk-event-card__meta">

            <i class="bi bi-calendar-range"></i>

            <?= locketEscape(
                formatTanggalID($event['start_date'] ?? null, true)
            ) ?>

        </div>

        <!-- Lokasi -->
        <div class="lk-event-card__meta">

            <i class="bi bi-geo-alt"></i>

            <?= locketEscape($cardLocation) ?>

        </div>

        <!-- Harga dan tombol detail -->
        <div class="lk-event-card__foot">

            <?php if ($cardHasPrice): ?>

                <span>
                    Mulai dari

                    <span class="lk-event-card__price">
                        <?= locketEscape(formatRupiah($summary['min_price'])) ?>
                    </span>
                </span>

            <?php else: ?>

                <span class="lk-event-card__price--muted">
                    Tiket belum tersedia
                </span>

            <?php endif; ?>

            <span class="lk-event-card__go">
                <i class="bi bi-arrow-right"></i>
            </span>

        </div>

    </div>

</a>

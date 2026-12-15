
<?php

/*
|--------------------------------------------------------------------------
| LOCKET UI HELPERS
|--------------------------------------------------------------------------
| Kumpulan fungsi bantuan tampilan untuk halaman publik dan admin.
| Tidak menjalankan query database.
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| 1. HTML ESCAPE
|--------------------------------------------------------------------------
| Mengamankan teks sebelum ditampilkan ke HTML untuk mencegah XSS.
*/

if (!function_exists('locketEscape')) {
    function locketEscape($value): string
    {
        return htmlspecialchars(
            (string) ($value ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}


/*
|--------------------------------------------------------------------------
| 2. FORMAT RUPIAH
|--------------------------------------------------------------------------
| Contoh: 75000 -> Rp75.000
*/

if (!function_exists('formatRupiah')) {
    function formatRupiah($amount): string
    {
        return 'Rp' . number_format(
            (float) $amount,
            0,
            ',',
            '.'
        );
    }
}


/*
|--------------------------------------------------------------------------
| 3. NAMA BULAN INDONESIA
|--------------------------------------------------------------------------
*/

if (!function_exists('locketMonthName')) {
    function locketMonthName(int $month): string
    {
        static $names = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return $names[$month] ?? '';
    }
}


/*
|--------------------------------------------------------------------------
| 4. NAMA HARI INDONESIA
|--------------------------------------------------------------------------
*/

if (!function_exists('locketDayName')) {
    function locketDayName(int $dayOfWeek): string
    {
        static $names = [
            'Minggu',
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu',
        ];

        return $names[$dayOfWeek] ?? '';
    }
}


/*
|--------------------------------------------------------------------------
| 5. FORMAT TANGGAL INDONESIA
|--------------------------------------------------------------------------
| Contoh:
| 2027-01-16 15:00:00 -> 16 Januari 2027
| withDay = true        -> Sabtu, 16 Januari 2027
| withTime = true       -> 16 Januari 2027, 15.00 WIB
*/

if (!function_exists('formatTanggalID')) {
    function formatTanggalID(
        ?string $datetime,
        bool $withDay = false,
        bool $withTime = false
    ): string {

        if (!$datetime) {
            return '-';
        }

        try {
            $date = new DateTime($datetime);
        } catch (Exception $e) {
            return '-';
        }

        $text = $date->format('j') . ' '
              . locketMonthName((int) $date->format('n')) . ' '
              . $date->format('Y');

        if ($withDay) {
            $text = locketDayName(
                (int) $date->format('w')
            ) . ', ' . $text;
        }

        if ($withTime) {
            $text .= ', ' . $date->format('H.i') . ' WIB';
        }

        return $text;
    }
}


/*
|--------------------------------------------------------------------------
| 6. FORMAT RENTANG EVENT
|--------------------------------------------------------------------------
| Jika tanggal mulai dan selesai sama:
| Sabtu, 16 Januari 2027 · 15.00–18.00 WIB
|
| Jika tanggal berbeda:
| 16 Januari 2027, 15.00 WIB – 17 Januari 2027, 18.00 WIB
*/

if (!function_exists('formatRentangEvent')) {
    function formatRentangEvent(
        ?string $start,
        ?string $end
    ): string {

        if (!$start) {
            return '-';
        }

        try {
            $s = new DateTime($start);
            $e = $end ? new DateTime($end) : null;
        } catch (Exception $ex) {
            return '-';
        }

        if (
            $e === null ||
            $s->format('Y-m-d') === $e->format('Y-m-d')
        ) {
            return formatTanggalID($start, true)
                . ' · ' . $s->format('H.i')
                . ($e ? '–' . $e->format('H.i') : '')
                . ' WIB';
        }

        return formatTanggalID($start, false, true)
            . ' – '
            . formatTanggalID($end, false, true);
    }
}


/*
|--------------------------------------------------------------------------
| 7. STATUS EVENT ADMIN
|--------------------------------------------------------------------------
| Digunakan oleh admin/events/detail.php
| Menghasilkan [label, CSS class].
*/

if (!function_exists('adminEventStatus')) {
    function adminEventStatus(array $event): array
    {
        $rawStatus = $event['status']
            ?? $event['event_status']
            ?? 'draft';

        $status = strtolower(trim((string) $rawStatus));

        $map = [
            'published' => ['Dipublikasikan', 'event-status--published'],
            'draft'     => ['Draft', 'event-status--draft'],
            'completed' => ['Selesai', 'event-status--completed'],
            'upcoming'  => ['Akan Datang', 'event-status--upcoming'],
            'ongoing'   => ['Berlangsung', 'event-status--ongoing'],
            'cancelled' => ['Dibatalkan', 'event-status--cancelled'],
            'canceled'  => ['Dibatalkan', 'event-status--cancelled'],
        ];

        return $map[$status] ?? [
            ucfirst($status),
            'event-status--draft'
        ];
    }
}


/*
|--------------------------------------------------------------------------
| 8. STATUS EVENT PUBLIK
|--------------------------------------------------------------------------
| Digunakan oleh homepage dan event card.
| Menghasilkan [label, CSS suffix].
*/

if (!function_exists('publicEventStatusLabel')) {
    function publicEventStatusLabel($status): array
    {
        $status = strtolower(trim((string) $status));

        $map = [
            'upcoming' => ['Akan Datang', 'upcoming'],
            'ongoing' => ['Sedang Berlangsung', 'ongoing'],
            'completed' => ['Selesai', 'completed'],
            'cancelled' => ['Dibatalkan', 'cancelled'],
            'canceled' => ['Dibatalkan', 'cancelled'],
            'published' => ['Dipublikasikan', 'published'],
            'draft' => ['Draft', 'draft'],
        ];

        return $map[$status] ?? [
            ucfirst($status ?: 'Unknown'),
            'secondary'
        ];
    }
}


/*
|--------------------------------------------------------------------------
| 9. IKON KATEGORI EVENT
|--------------------------------------------------------------------------
| Menghasilkan class Bootstrap Icons berdasarkan kategori.
*/

if (!function_exists('categoryIcon')) {
    function categoryIcon($category): string
    {
        $category = strtolower(trim((string) $category));

        $icons = [
            'musik' => 'bi-music-note-beamed',
            'music' => 'bi-music-note-beamed',
            'konser' => 'bi-music-note-beamed',

            'teknologi' => 'bi-cpu',
            'technology' => 'bi-cpu',
            'tech' => 'bi-cpu',

            'kuliner' => 'bi-cup-hot',
            'food' => 'bi-cup-hot',
            'makanan' => 'bi-cup-hot',

            'olahraga' => 'bi-trophy',
            'sport' => 'bi-trophy',
            'sports' => 'bi-trophy',

            'pendidikan' => 'bi-mortarboard',
            'education' => 'bi-mortarboard',
            'seminar' => 'bi-mortarboard',

            'seni' => 'bi-palette',
            'art' => 'bi-palette',

            'bisnis' => 'bi-briefcase',
            'business' => 'bi-briefcase',

            'festival' => 'bi-stars',
            'hiburan' => 'bi-ticket-perforated',
            'entertainment' => 'bi-ticket-perforated',
        ];

        return $icons[$category] ?? 'bi-calendar-event';
    }
}


/*
|--------------------------------------------------------------------------
| 10. RINGKASAN TIKET EVENT
|--------------------------------------------------------------------------
| Mengolah hasil getAdminTicketTypesByEventId()
| atau getTicketTypesByEventId() yang sudah dilengkapi remaining_quota.
|
| Output:
| has_ticket    : apakah event memiliki jenis tiket
| min_price     : harga tiket termurah
| sold_out      : apakah semua tiket habis
| remaining     : total sisa kuota
| total_quota   : total kuota awal
| reserved      : total tiket yang dipesan
*/

if (!function_exists('ticketSummary')) {
    function ticketSummary(array $tickets): array
    {
        $hasTicket = count($tickets) > 0;

        $prices = [];
        $totalQuota = 0;
        $totalReserved = 0;
        $totalRemaining = 0;

        foreach ($tickets as $ticket) {

            $price = (float) ($ticket['price'] ?? 0);
            $quota = max(0, (int) ($ticket['quota'] ?? 0));

            // Prioritaskan sisa kuota dari backend.
            if (isset($ticket['remaining_quota'])) {
                $remaining = max(
                    0,
                    (int) $ticket['remaining_quota']
                );
            } elseif (isset($ticket['reserved'])) {
                $remaining = max(
                    0,
                    $quota - (int) $ticket['reserved']
                );
            } else {
                $remaining = $quota;
            }

            // Jika reserved tidak disediakan, hitung dari kuota.
            $reserved = isset($ticket['reserved'])
                ? max(0, (int) $ticket['reserved'])
                : max(0, $quota - $remaining);

            $prices[] = $price;

            $totalQuota += $quota;
            $totalReserved += $reserved;
            $totalRemaining += $remaining;
        }

        return [
            'has_ticket' => $hasTicket,
            'min_price' => $hasTicket ? min($prices) : null,
            'sold_out' => $hasTicket && $totalRemaining <= 0,
            'remaining' => $totalRemaining,
            'total_quota' => $totalQuota,
            'reserved' => $totalReserved,
        ];
    }
}

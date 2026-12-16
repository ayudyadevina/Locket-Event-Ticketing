<?php

// Memakai getTicketTypeById() dan getReservedTicketQuantity()
require_once __DIR__ . '/ticket_functions.php';

// Batas total tiket dalam satu booking
const BOOKING_MAX_QUANTITY = 10;


// ========================================
// 1. VALIDASI INPUT BOOKING
// ========================================

// Form mengirim: event_id dan qty[ID_TIKET] = jumlah
// Contoh: qty[3] = 2, qty[4] = 0
function validateBookingInput(array $data): array
{
    $eventId = validateTicketId($data['event_id'] ?? null);

    if ($eventId === 0) {
        throw new InvalidArgumentException(
            'Event tidak valid.'
        );
    }

    $rawQty = $data['qty'] ?? null;

    // Batasi jumlah elemen supaya tidak disalahgunakan
    if (!is_array($rawQty) || count($rawQty) > 50) {
        throw new InvalidArgumentException(
            'Data tiket tidak valid.'
        );
    }

    $items = [];
    $totalQuantity = 0;

    foreach ($rawQty as $ticketId => $quantity) {

        $ticketId = validateTicketId($ticketId);

        if ($ticketId === 0 || !is_string($quantity)) {
            throw new InvalidArgumentException(
                'Data tiket tidak valid.'
            );
        }

        $quantity = filter_var(
            trim($quantity),
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 0,
                    'max_range' => BOOKING_MAX_QUANTITY
                ]
            ]
        );

        if ($quantity === false) {
            throw new InvalidArgumentException(
                'Jumlah tiket harus antara 0 sampai '
                . BOOKING_MAX_QUANTITY . '.'
            );
        }

        // Jenis tiket dengan jumlah 0 diabaikan
        if ($quantity === 0) {
            continue;
        }

        $items[$ticketId] = $quantity;
        $totalQuantity += $quantity;
    }

    if (empty($items)) {
        throw new InvalidArgumentException(
            'Pilih minimal satu tiket.'
        );
    }

    if ($totalQuantity > BOOKING_MAX_QUANTITY) {
        throw new InvalidArgumentException(
            'Maksimal ' . BOOKING_MAX_QUANTITY
            . ' tiket per pemesanan.'
        );
    }

    // Urutkan berdasarkan ID tiket (penting untuk penguncian)
    ksort($items);

    return [
        'event_id' => $eventId,
        'items' => $items
    ];
}


// ========================================
// 2. BUAT KODE BOOKING
// ========================================

// Contoh hasil: LCK-20261215-A3F9C2
function generateBookingCode(): string
{
    return 'LCK-'
        . date('Ymd')
        . '-'
        . strtoupper(bin2hex(random_bytes(3)));
}


// ========================================
// 3. UBAH SEN MENJADI FORMAT DECIMAL
// ========================================

// 15000050 -> "150000.50"
function centsToDecimal(int $cents): string
{
    return sprintf(
        '%d.%02d',
        intdiv($cents, 100),
        $cents % 100
    );
}


// ========================================
// 4. BUAT BOOKING (DALAM SATU TRANSAKSI)
// ========================================

// $items berbentuk [ticket_type_id => quantity],
// sudah diurutkan oleh validateBookingInput()
function createBooking(
    PDO $pdo,
    int $userId,
    int $eventId,
    array $items
): array {

    try {

        $pdo->beginTransaction();

        // LANGKAH 1: kunci SEMUA baris tiket dulu,
        // dari ID terkecil ke terbesar.
        // Urutan yang sama untuk semua proses mencegah
        // "deadlock" (dua proses saling menunggu).
        $tickets = [];

        foreach ($items as $ticketId => $quantity) {

            $ticket = getTicketTypeById(
                $pdo,
                (int) $ticketId,
                $eventId,
                true
            );

            if (!$ticket) {
                throw new InvalidArgumentException(
                    'Jenis tiket tidak ditemukan pada event ini.'
                );
            }

            $tickets[$ticketId] = $ticket;
        }

        // LANGKAH 2: baru setelah semua terkunci, boleh
        // membaca data lain.

        // Event harus published dan belum berakhir
        $stmt = $pdo->prepare(
            "SELECT id
             FROM events
             WHERE id = :id
             AND status = 'published'
             AND end_date > NOW()
             LIMIT 1"
        );

        $stmt->execute(['id' => $eventId]);

        if (!$stmt->fetchColumn()) {
            throw new InvalidArgumentException(
                'Event ini tidak tersedia untuk pemesanan.'
            );
        }

        // LANGKAH 3: cek kuota, hitung harga (dalam sen)
        $lines = [];
        $totalCents = 0;

        foreach ($items as $ticketId => $quantity) {

            $ticket = $tickets[$ticketId];

            $reserved = getReservedTicketQuantity(
                $pdo,
                (int) $ticketId
            );

            $remaining = (int) $ticket['quota'] - $reserved;

            if ($remaining <= 0) {
                throw new InvalidArgumentException(
                    'Tiket "' . $ticket['name']
                    . '" sudah habis.'
                );
            }

            if ($quantity > $remaining) {
                throw new InvalidArgumentException(
                    'Sisa kuota tiket "' . $ticket['name']
                    . '" tinggal ' . $remaining . '.'
                );
            }

            // Harga SELALU dari database, bukan dari form
            $priceCents = (int) round(
                ((float) $ticket['price']) * 100
            );

            $subtotalCents = $priceCents * $quantity;
            $totalCents += $subtotalCents;

            $lines[] = [
                'ticket_type_id' => (int) $ticketId,
                'quantity' => $quantity,
                'price' => centsToDecimal($priceCents),
                'subtotal' => centsToDecimal($subtotalCents)
            ];
        }

        // DECIMAL(12,2) maksimal 9.999.999.999,99
        if ($totalCents > 999999999999) {
            throw new InvalidArgumentException(
                'Total pesanan terlalu besar.'
            );
        }

        // LANGKAH 4: simpan booking. Kalau kode kebetulan
        // kembar (error 1062), buat kode baru.
        $bookingId = null;
        $bookingCode = '';

        for ($attempt = 0; $attempt < 5; $attempt++) {

            $bookingCode = generateBookingCode();

            try {

                $stmt = $pdo->prepare(
                    "INSERT INTO bookings
                     (user_id, event_id, booking_code,
                      total_amount, status)

                     VALUES
                     (:user_id, :event_id, :booking_code,
                      :total_amount, 'Pending')"
                );

                $stmt->execute([
                    'user_id' => $userId,
                    'event_id' => $eventId,
                    'booking_code' => $bookingCode,
                    'total_amount' => centsToDecimal($totalCents)
                ]);

                $bookingId = (int) $pdo->lastInsertId();
                break;

            } catch (PDOException $e) {

                if ((int) ($e->errorInfo[1] ?? 0) !== 1062) {
                    throw $e;
                }
            }
        }

        if ($bookingId === null) {
            throw new RuntimeException(
                'Gagal membuat kode booking.'
            );
        }

        // LANGKAH 5: simpan satu baris detail per jenis tiket.
        // Harga disalin sebagai "snapshot".
        $stmt = $pdo->prepare(
            "INSERT INTO booking_details
             (booking_id, ticket_type_id, quantity,
              price, subtotal)

             VALUES
             (:booking_id, :ticket_type_id, :quantity,
              :price, :subtotal)"
        );

        foreach ($lines as $line) {

            $stmt->execute([
                'booking_id' => $bookingId,
                'ticket_type_id' => $line['ticket_type_id'],
                'quantity' => $line['quantity'],
                'price' => $line['price'],
                'subtotal' => $line['subtotal']
            ]);
        }

        // Semua berhasil, simpan permanen
        $pdo->commit();

        return [
            'id' => $bookingId,
            'booking_code' => $bookingCode
        ];

    } catch (Throwable $e) {

        // Ada yang gagal, batalkan semuanya
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

// ========================================
// 5. HELPER: ESCAPE OUTPUT HTML
// ========================================

function h($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


// ========================================
// 6. EVENT YANG BOLEH DIPESAN
// ========================================

function getBookableEvent(PDO $pdo, int $eventId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT id, name, location, start_date, end_date
         FROM events
         WHERE id = :id
         AND status = 'published'
         AND end_date > NOW()
         LIMIT 1"
    );

    $stmt->execute(['id' => $eventId]);

    $event = $stmt->fetch();

    return $event ?: null;
}


// ========================================
// 7. KONTAK PEMESAN (UNTUK DITAMPILKAN)
// ========================================

function getUserContact(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT name, email, whatsapp
         FROM users
         WHERE id = :id
         LIMIT 1"
    );

    $stmt->execute(['id' => $userId]);

    $user = $stmt->fetch();

    return $user ?: null;
}


// ========================================
// 8. AMBIL SATU BOOKING MILIK USER
// ========================================

// Syarat "user_id = :user_id" memastikan customer hanya
// bisa melihat booking miliknya sendiri.
function getUserBooking(
    PDO $pdo,
    int $bookingId,
    int $userId
): ?array {

    $stmt = $pdo->prepare(
        "SELECT
             b.id,
             b.booking_code,
             b.booking_date,
             b.total_amount,
             b.status,
             e.name AS event_name,
             e.location,
             e.start_date,
             e.end_date

         FROM bookings b

         INNER JOIN events e
             ON e.id = b.event_id

         WHERE b.id = :id
         AND b.user_id = :user_id

         LIMIT 1"
    );

    $stmt->execute([
        'id' => $bookingId,
        'user_id' => $userId
    ]);

    $booking = $stmt->fetch();

    return $booking ?: null;
}


// ========================================
// 9. DETAIL TIKET DALAM SATU BOOKING
// ========================================

function getBookingDetails(PDO $pdo, int $bookingId): array
{
    $stmt = $pdo->prepare(
        "SELECT
             bd.quantity,
             bd.price,
             bd.subtotal,
             tt.name AS ticket_name

         FROM booking_details bd

         INNER JOIN ticket_types tt
             ON tt.id = bd.ticket_type_id

         WHERE bd.booking_id = :booking_id

         ORDER BY bd.id ASC"
    );

    $stmt->execute(['booking_id' => $bookingId]);

    return $stmt->fetchAll();
}


// ========================================
// 10. ADMIN: DAFTAR SEMUA BOOKING
// ========================================


function getAdminBookings(
    PDO $pdo,
    string $keyword = '',
    string $status = '',
    int $eventId = 0
): array {
    $sql = "SELECT
                b.id,
                b.booking_code,
                b.booking_date,
                b.total_amount,
                b.status,
                u.name AS customer_name,
                u.email AS customer_email,
                u.whatsapp AS customer_whatsapp,
                e.name AS event_name,
                e.start_date AS event_start_date,
                COALESCE(SUM(bd.quantity), 0) AS total_tickets
            FROM bookings b
            INNER JOIN users u ON u.id = b.user_id
            INNER JOIN events e ON e.id = b.event_id
            LEFT JOIN booking_details bd
                ON bd.booking_id = b.id";

    $conditions = [];
    $params = [];

    // Pencarian
    if ($keyword !== '') {
        $conditions[] = "(
            b.booking_code LIKE :kw_code
            OR u.name LIKE :kw_name
            OR u.email LIKE :kw_email
            OR e.name LIKE :kw_event
        )";

        $search = '%' . $keyword . '%';

        $params['kw_code'] = $search;
        $params['kw_name'] = $search;
        $params['kw_email'] = $search;
        $params['kw_event'] = $search;
    }

    // Filter status
    $allowedStatuses = ['Pending', 'Paid', 'Cancelled'];

    if (
        $status !== ''
        && in_array($status, $allowedStatuses, true)
    ) {
        $conditions[] = "b.status = :status";
        $params['status'] = $status;
    }

    // Filter event
    if ($eventId > 0) {
        $conditions[] = "b.event_id = :event_id";
        $params['event_id'] = $eventId;
    }

    if (!empty($conditions)) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= " GROUP BY
                b.id,
                b.booking_code,
                b.booking_date,
                b.total_amount,
                b.status,
                u.name,
                u.email,
                u.whatsapp,
                e.name,
                e.start_date
            ORDER BY b.booking_date DESC, b.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}


// ========================================
// 11. ADMIN: DETAIL SATU BOOKING
// ========================================

function getAdminBookingById(PDO $pdo, int $bookingId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT
             b.id,
             b.booking_code,
             b.booking_date,
             b.total_amount,
             b.status,
             u.name AS customer_name,
             u.email AS customer_email,
             u.whatsapp AS customer_whatsapp,
             e.name AS event_name,
             e.location,
             e.start_date,
             e.end_date
         FROM bookings b
         INNER JOIN users u ON u.id = b.user_id
         INNER JOIN events e ON e.id = b.event_id
         WHERE b.id = :id
         LIMIT 1"
    );

    $stmt->execute(['id' => $bookingId]);
    $booking = $stmt->fetch();

    return $booking ?: null;
}


// ========================================
// 12. ADMIN: UBAH STATUS BOOKING
// ========================================

function updateBookingStatus(
    PDO $pdo,
    int $bookingId,
    string $newStatus
): void {
    $allowedTargets = ['Paid', 'Cancelled'];

    if (!in_array($newStatus, $allowedTargets, true)) {
        throw new InvalidArgumentException('Status pemesanan tidak valid.');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT id, status
             FROM bookings
             WHERE id = :id
             LIMIT 1
             FOR UPDATE"
        );
        $stmt->execute(['id' => $bookingId]);
        $booking = $stmt->fetch();

        if (!$booking) {
            throw new InvalidArgumentException('Pemesanan tidak ditemukan.');
        }

        $currentStatus = $booking['status'];

        if ($currentStatus === $newStatus) {
            throw new InvalidArgumentException(
                'Status pemesanan sudah ' . $newStatus . '.'
            );
        }

        // Booking yang sudah dibatalkan tidak boleh dibuka kembali
        // karena kuotanya sudah dilepas ke publik.
        if ($currentStatus === 'Cancelled') {
            throw new InvalidArgumentException(
                'Pemesanan yang sudah dibatalkan tidak dapat diubah lagi.'
            );
        }

        $update = $pdo->prepare(
            "UPDATE bookings
             SET status = :status
             WHERE id = :id"
        );
        $update->execute([
            'status' => $newStatus,
            'id' => $bookingId,
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}


// ========================================
// 13. CUSTOMER: RIWAYAT BOOKING MILIK USER
// ========================================

function getUserBookings(
    PDO $pdo,
    int $userId,
    string $status = ''
): array {
    $sql = "SELECT
                b.id,
                b.booking_code,
                b.booking_date,
                b.total_amount,
                b.status,
                e.id AS event_id,
                e.name AS event_name,
                e.location,
                e.start_date,
                e.end_date,
                COALESCE(SUM(bd.quantity), 0) AS total_tickets
            FROM bookings b
            INNER JOIN events e ON e.id = b.event_id
            LEFT JOIN booking_details bd ON bd.booking_id = b.id
            WHERE b.user_id = :user_id";

    $params = ['user_id' => $userId];

    $allowedStatuses = ['Pending', 'Paid', 'Cancelled'];
    if ($status !== '' && in_array($status, $allowedStatuses, true)) {
        $sql .= " AND b.status = :status";
        $params['status'] = $status;
    }

    $sql .= " GROUP BY
                  b.id, b.booking_code, b.booking_date, b.total_amount, b.status,
                  e.id, e.name, e.location, e.start_date, e.end_date
              ORDER BY b.booking_date DESC, b.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}


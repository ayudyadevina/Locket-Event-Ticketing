
<?php

// ========================================
// 1. AMBIL EVENT
// ========================================

function getTicketEvent(PDO $pdo, int $eventId)
{
    $stmt = $pdo->prepare(
        "SELECT id, name, status
         FROM events
         WHERE id = :id
         LIMIT 1"
    );

    $stmt->execute([
        'id' => $eventId
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}


// ========================================
// 2. AMBIL SEMUA JENIS TIKET PER EVENT
// ========================================

function getAdminTicketTypesByEventId(
    PDO $pdo,
    int $eventId
): array {

    $sql = "SELECT
                tt.id,
                tt.event_id,
                tt.name,
                tt.price,
                tt.quota,
                COALESCE(b.reserved, 0) AS reserved,
                tt.quota - COALESCE(b.reserved, 0)
                    AS remaining_quota

            FROM ticket_types tt

            LEFT JOIN (
                SELECT
                    bd.ticket_type_id,
                    SUM(bd.quantity) AS reserved

                FROM booking_details bd

                INNER JOIN bookings bk
                    ON bk.id = bd.booking_id

                WHERE bk.status IN ('Pending', 'Paid')

                GROUP BY bd.ticket_type_id

            ) b ON b.ticket_type_id = tt.id

            WHERE tt.event_id = :event_id

            ORDER BY tt.id ASC";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'event_id' => $eventId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// ========================================
// 3. AMBIL SATU JENIS TIKET
// ========================================

function getTicketTypeById(
    PDO $pdo,
    int $ticketId,
    int $eventId,
    bool $lock = false
) {

    $sql = "SELECT id, event_id, name, price, quota
            FROM ticket_types
            WHERE id = :id
            AND event_id = :event_id";

    if ($lock) {
        $sql .= " FOR UPDATE";
    }

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'id' => $ticketId,
        'event_id' => $eventId
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}


// ========================================
// 4. HITUNG KUOTA YANG SUDAH DIPESAN
// ========================================

function getReservedTicketQuantity(
    PDO $pdo,
    int $ticketId
): int {

    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(bd.quantity), 0)

         FROM booking_details bd

         INNER JOIN bookings b
             ON b.id = bd.booking_id

         WHERE bd.ticket_type_id = :ticket_type_id
         AND b.status IN ('Pending', 'Paid')"
    );

    $stmt->execute([
        'ticket_type_id' => $ticketId
    ]);

    return (int) $stmt->fetchColumn();
}


// ========================================
// 5. VALIDASI INPUT TIKET
// ========================================

function validateTicketInput(array $data): array
{
    $name = $data['name'] ?? '';
    $price = $data['price'] ?? '';
    $quota = $data['quota'] ?? '';

    // Pastikan input bukan array
    if (
        !is_string($name) ||
        !is_string($price) ||
        !is_string($quota)
    ) {
        throw new InvalidArgumentException(
            'Format input tidak valid.'
        );
    }

    $name = trim($name);
    $price = trim($price);
    $quota = trim($quota);

    // Validasi nama
    if ($name === '') {
        throw new InvalidArgumentException(
            'Nama jenis tiket wajib diisi.'
        );
    }

    if (mb_strlen($name) > 100) {
        throw new InvalidArgumentException(
            'Nama jenis tiket maksimal 100 karakter.'
        );
    }

    // Validasi harga DECIMAL(12,2)
    if (!preg_match(
        '/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/',
        $price
    )) {
        throw new InvalidArgumentException(
            'Harga tiket tidak valid.'
        );
    }

    // Validasi kuota
    $validatedQuota = filter_var(
        $quota,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1,
                'max_range' => 4294967295
            ]
        ]
    );

    if ($validatedQuota === false) {
        throw new InvalidArgumentException(
            'Kuota harus berupa bilangan bulat positif.'
        );
    }

    return [
        'name' => $name,
        'price' => $price,
        'quota' => $validatedQuota
    ];
}


// ========================================
// 6. VALIDASI ID
// ========================================

function validateTicketId($value): int
{
    if (!is_string($value) && !is_int($value)) {
        return 0;
    }

    $id = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1
            ]
        ]
    );

    return $id === false ? 0 : $id;
}


// ========================================
// 7. REDIRECT KE HALAMAN JENIS TIKET
// ========================================

function redirectTicketTypes(int $eventId): void
{
    if ($eventId > 0) {
        $url = BASE_URL
            . '/admin/ticket-types/index.php?event_id='
            . $eventId;
    } else {
        $url = BASE_URL . '/admin/events/index.php';
    }

    header('Location: ' . $url, true, 303);
    exit;
}


// ========================================
// 8. VALIDASI REQUEST ADMIN
// ========================================

function requireTicketAction(): int
{
    requireAdmin();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit('Method Not Allowed');
    }

    $eventId = validateTicketId(
        $_POST['event_id'] ?? null
    );

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !verifyCsrfToken($token)
    ) {
        setFlash('error', 'Permintaan tidak valid.');
        redirectTicketTypes($eventId);
    }

    if ($eventId === 0) {
        setFlash('error', 'ID event tidak valid.');
        redirectTicketTypes(0);
    }

    return $eventId;
}

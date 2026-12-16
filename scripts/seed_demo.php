<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/../config/database.php';

/*
|--------------------------------------------------------------------------
| Helper: cek data terlebih dahulu
|--------------------------------------------------------------------------
| Jika data sudah ada, gunakan ID yang sudah tersedia.
| Jika belum ada, masukkan data baru.
*/

function getOrCreateId(
    PDO $pdo,
    string $selectSql,
    array $selectParams,
    string $insertSql,
    array $insertParams
): int {

    $stmt = $pdo->prepare($selectSql);
    $stmt->execute($selectParams);

    $id = $stmt->fetchColumn();

    if ($id !== false) {
        return (int) $id;
    }

    $stmt = $pdo->prepare($insertSql);
    $stmt->execute($insertParams);

    return (int) $pdo->lastInsertId();
}


/*
|--------------------------------------------------------------------------
| Helper: memasukkan detail booking jika belum ada
|--------------------------------------------------------------------------
*/

function addBookingDetail(
    PDO $pdo,
    int $bookingId,
    int $ticketTypeId,
    int $quantity,
    int $price
): void {

    $check = $pdo->prepare(
        "SELECT COUNT(*) FROM booking_details
         WHERE booking_id = ?"
    );

    $check->execute([$bookingId]);

    if ((int) $check->fetchColumn() > 0) {
        return;
    }

    $subtotal = $quantity * $price;

    $stmt = $pdo->prepare(
        "INSERT INTO booking_details
        (booking_id, ticket_type_id, quantity, price, subtotal)
        VALUES (?, ?, ?, ?, ?)"
    );

    $stmt->execute([
        $bookingId,
        $ticketTypeId,
        $quantity,
        $price,
        $subtotal
    ]);
}


try {

    // Mulai transaksi database
    $pdo->beginTransaction();


    /*
    |--------------------------------------------------------------------------
    | 1. USERS
    |--------------------------------------------------------------------------
    */

    // Admin
    $adminId = getOrCreateId(
        $pdo,
        "SELECT id FROM users WHERE username = ?",
        ['admin'],

        "INSERT INTO users
        (name, username, email, password, role)
        VALUES (?, ?, ?, ?, ?)",

        [
            'Administrator',
            'admin',
            'admin@event-ticketing.test',
            password_hash('Admin123!', PASSWORD_DEFAULT),
            'admin'
        ]
    );


    // User pertama
    $user1Id = getOrCreateId(
        $pdo,
        "SELECT id FROM users WHERE username = ?",
        ['customer1'],

        "INSERT INTO users
        (name, username, email, password, role)
        VALUES (?, ?, ?, ?, ?)",

        [
            'Ayu Customer',
            'customer1',
            'customer1@example.test',
            password_hash('User123!', PASSWORD_DEFAULT),
            'user'
        ]
    );


    // User kedua
    $user2Id = getOrCreateId(
        $pdo,
        "SELECT id FROM users WHERE username = ?",
        ['customer2'],

        "INSERT INTO users
        (name, username, email, password, role)
        VALUES (?, ?, ?, ?, ?)",

        [
            'Budi Customer',
            'customer2',
            'customer2@example.test',
            password_hash('User123!', PASSWORD_DEFAULT),
            'user'
        ]
    );


    /*
    |--------------------------------------------------------------------------
    | 2. EVENT CATEGORIES
    |--------------------------------------------------------------------------
    */

    $musicId = getOrCreateId(
        $pdo,
        "SELECT id FROM event_categories WHERE name = ?",
        ['Musik'],

        "INSERT INTO event_categories (name, description)
         VALUES (?, ?)",

        ['Musik', 'Event konser dan pertunjukan musik']
    );


    $techId = getOrCreateId(
        $pdo,
        "SELECT id FROM event_categories WHERE name = ?",
        ['Teknologi'],

        "INSERT INTO event_categories (name, description)
         VALUES (?, ?)",

        ['Teknologi', 'Seminar dan konferensi teknologi']
    );


    $foodId = getOrCreateId(
        $pdo,
        "SELECT id FROM event_categories WHERE name = ?",
        ['Kuliner'],

        "INSERT INTO event_categories (name, description)
         VALUES (?, ?)",

        ['Kuliner', 'Festival makanan dan minuman']
    );


    /*
    |--------------------------------------------------------------------------
    | 3. EVENTS
    |--------------------------------------------------------------------------
    */

    $event1Id = getOrCreateId(
        $pdo,
        "SELECT id FROM events WHERE name = ?",
        ['Soundwave Festival 2027'],

        "INSERT INTO events
        (category_id, name, description, location,
         start_date, end_date, status)
        VALUES (?, ?, ?, ?, ?, ?, ?)",

        [
            $musicId,
            'Soundwave Festival 2027',
            'Festival musik dengan berbagai penampilan musisi.',
            'Surabaya',
            '2027-01-16 15:00:00',
            '2027-01-16 23:00:00',
            'published'
        ]
    );


    $event2Id = getOrCreateId(
        $pdo,
        "SELECT id FROM events WHERE name = ?",
        ['Tech Innovation Summit 2027'],

        "INSERT INTO events
        (category_id, name, description, location,
         start_date, end_date, status)
        VALUES (?, ?, ?, ?, ?, ?, ?)",

        [
            $techId,
            'Tech Innovation Summit 2027',
            'Konferensi tentang teknologi dan inovasi digital.',
            'Jakarta',
            '2027-02-10 09:00:00',
            '2027-02-10 17:00:00',
            'published'
        ]
    );


    $event3Id = getOrCreateId(
        $pdo,
        "SELECT id FROM events WHERE name = ?",
        ['Festival Kuliner Nusantara 2027'],

        "INSERT INTO events
        (category_id, name, description, location,
         start_date, end_date, status)
        VALUES (?, ?, ?, ?, ?, ?, ?)",

        [
            $foodId,
            'Festival Kuliner Nusantara 2027',
            'Festival makanan khas dari berbagai daerah.',
            'Bandung',
            '2027-03-06 10:00:00',
            '2027-03-07 22:00:00',
            'published'
        ]
    );


    /*
    |--------------------------------------------------------------------------
    | 4. TICKET TYPES
    |--------------------------------------------------------------------------
    */

    // Tiket Soundwave Festival
    $vipId = getOrCreateId(
        $pdo,
        "SELECT id FROM ticket_types
         WHERE event_id = ? AND name = ?",
        [$event1Id, 'VIP'],

        "INSERT INTO ticket_types
        (event_id, name, price, quota, sold)
        VALUES (?, ?, ?, ?, ?)",

        [$event1Id, 'VIP', 350000, 100, 0]
    );


    getOrCreateId(
        $pdo,
        "SELECT id FROM ticket_types
         WHERE event_id = ? AND name = ?",
        [$event1Id, 'Regular'],

        "INSERT INTO ticket_types
        (event_id, name, price, quota, sold)
        VALUES (?, ?, ?, ?, ?)",

        [$event1Id, 'Regular', 150000, 500, 0]
    );


    // Tiket Tech Summit
    $earlyBirdId = getOrCreateId(
        $pdo,
        "SELECT id FROM ticket_types
         WHERE event_id = ? AND name = ?",
        [$event2Id, 'Early Bird'],

        "INSERT INTO ticket_types
        (event_id, name, price, quota, sold)
        VALUES (?, ?, ?, ?, ?)",

        [$event2Id, 'Early Bird', 200000, 150, 2]
    );


    getOrCreateId(
        $pdo,
        "SELECT id FROM ticket_types
         WHERE event_id = ? AND name = ?",
        [$event2Id, 'Regular'],

        "INSERT INTO ticket_types
        (event_id, name, price, quota, sold)
        VALUES (?, ?, ?, ?, ?)",

        [$event2Id, 'Regular', 275000, 300, 0]
    );


    // Tiket Festival Kuliner
    $generalId = getOrCreateId(
        $pdo,
        "SELECT id FROM ticket_types
         WHERE event_id = ? AND name = ?",
        [$event3Id, 'General Admission'],

        "INSERT INTO ticket_types
        (event_id, name, price, quota, sold)
        VALUES (?, ?, ?, ?, ?)",

        [$event3Id, 'General Admission', 75000, 300, 0]
    );


    getOrCreateId(
        $pdo,
        "SELECT id FROM ticket_types
         WHERE event_id = ? AND name = ?",
        [$event3Id, 'VIP'],

        "INSERT INTO ticket_types
        (event_id, name, price, quota, sold)
        VALUES (?, ?, ?, ?, ?)",

        [$event3Id, 'VIP', 150000, 100, 0]
    );


    /*
    |--------------------------------------------------------------------------
    | 5. BOOKINGS
    |--------------------------------------------------------------------------
    */

    // Booking Pending
    $booking1Id = getOrCreateId(
        $pdo,
        "SELECT id FROM bookings WHERE booking_code = ?",
        ['EVT-2027-0001'],

        "INSERT INTO bookings
        (user_id, event_id, booking_code, total_amount, status)
        VALUES (?, ?, ?, ?, ?)",

        [
            $user1Id,
            $event1Id,
            'EVT-2027-0001',
            350000,
            'Pending'
        ]
    );


    // Booking Paid
    $booking2Id = getOrCreateId(
        $pdo,
        "SELECT id FROM bookings WHERE booking_code = ?",
        ['EVT-2027-0002'],

        "INSERT INTO bookings
        (user_id, event_id, booking_code, total_amount, status)
        VALUES (?, ?, ?, ?, ?)",

        [
            $user2Id,
            $event2Id,
            'EVT-2027-0002',
            400000,
            'Paid'
        ]
    );


    // Booking Cancelled
    $booking3Id = getOrCreateId(
        $pdo,
        "SELECT id FROM bookings WHERE booking_code = ?",
        ['EVT-2027-0003'],

        "INSERT INTO bookings
        (user_id, event_id, booking_code, total_amount, status)
        VALUES (?, ?, ?, ?, ?)",

        [
            $user1Id,
            $event3Id,
            'EVT-2027-0003',
            150000,
            'Cancelled'
        ]
    );


    /*
    |--------------------------------------------------------------------------
    | 6. BOOKING DETAILS
    |--------------------------------------------------------------------------
    */

    // Detail booking Pending: 1 tiket VIP
    addBookingDetail(
        $pdo,
        $booking1Id,
        $vipId,
        1,
        350000
    );


    // Detail booking Paid: 2 tiket Early Bird
    addBookingDetail(
        $pdo,
        $booking2Id,
        $earlyBirdId,
        2,
        200000
    );


    // Detail booking Cancelled: 2 tiket General Admission
    addBookingDetail(
        $pdo,
        $booking3Id,
        $generalId,
        2,
        75000
    );


    // Simpan semua perubahan
    $pdo->commit();

    echo "Data contoh berhasil ditambahkan!<br>";
    echo "Admin: admin<br>";
    echo "Password: Admin123!<br>";

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "Terjadi kesalahan: " .
        htmlspecialchars($e->getMessage());
}
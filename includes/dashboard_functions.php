<?php

/**
 * Mengambil seluruh data statistik dan ringkasan untuk halaman Dashboard Admin.
 */
function getAdminDashboardData(PDO $pdo, int $rangeDays = 7): array
{
    if (!in_array($rangeDays, [7, 30], true)) {
        $rangeDays = 7;
    }

    return [
        'stats' => getDashboardStats($pdo),
        'featuredEvent' => getDashboardFeaturedEvent($pdo),
        'recentEvents' => getDashboardRecentEvents($pdo, 3),
        'weeklyChart' => getDashboardSalesChart($pdo, $rangeDays),
        'recentBookings' => getDashboardRecentBookings($pdo, 5),
    ];
}

/**
 * Mengambil angka statistik utama dashboard.
 */
function getDashboardStats(PDO $pdo): array
{
    $totalEvents = (int) $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
    $totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalTicketTypes = (int) $pdo->query("SELECT COUNT(*) FROM ticket_types")->fetchColumn();
    $totalBookings = (int) $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();

    $ticketsSoldStmt = $pdo->query(
        "SELECT COALESCE(SUM(bd.quantity), 0)
        FROM booking_details bd
        INNER JOIN bookings b ON b.id = bd.booking_id
        WHERE b.status = 'Paid'"
    );
    $ticketsSold = (int) $ticketsSoldStmt->fetchColumn();

    $revenueStmt = $pdo->query(
        "SELECT COALESCE(SUM(total_amount), 0)
        FROM bookings
        WHERE status = 'Paid'"
    );
    $totalRevenue = (float) $revenueStmt->fetchColumn();

    return [
        'total_events' => $totalEvents,
        'total_users' => $totalUsers,
        'total_ticket_types' => $totalTicketTypes,
        'total_bookings' => $totalBookings,
        'tickets_sold' => $ticketsSold,
        'total_revenue' => $totalRevenue,
    ];
}

/**
 * Mengambil 1 event published terdekat yang akan datang (atau sedang berlangsung).
 */
function getDashboardFeaturedEvent(PDO $pdo): ?array
{
    $stmt = $pdo->query(
        "SELECT id, name, start_date, location
        FROM events
        WHERE status = 'published'
        AND end_date > NOW()
        ORDER BY start_date ASC, id ASC
        LIMIT 1"
    );

    $event = $stmt->fetch();

    return $event ?: null;
}

/**
 * Mengambil daftar event terbaru.
 */
function getDashboardRecentEvents(PDO $pdo, int $limit = 3): array
{
    $stmt = $pdo->prepare(
        "SELECT id, name, start_date, end_date, status, poster
        FROM events
        ORDER BY created_at DESC, id DESC
        LIMIT :limit"
    );
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Mengambil jumlah tiket terjual (status Paid) per hari dalam seminggu (Sen–Min)
 * untuk rentang 7 atau 30 hari terakhir.
 */
function getDashboardSalesChart(PDO $pdo, int $rangeDays = 7): array
{
    if (!in_array($rangeDays, [7, 30], true)) {
        $rangeDays = 7;
    }

    $today = new DateTimeImmutable('today');
    $startDate = $today->modify('-' . ($rangeDays - 1) . ' days');
    $endDateExclusive = $today->modify('+1 day');

    // Siapkan satu titik untuk setiap tanggal agar hari tanpa transaksi tetap terlihat.
    $chartByDate = [];

    for ($index = 0; $index < $rangeDays; $index++) {
        $date = $startDate->modify('+' . $index . ' days');
        $dateKey = $date->format('Y-m-d');

        $chartByDate[$dateKey] = [
            'date' => $dateKey,
            'label' => $date->format('d/m'),
            'quantity' => 0,
        ];
    }

    $stmt = $pdo->prepare(
        "SELECT
            DATE(b.booking_date) AS booking_day,
            COALESCE(SUM(bd.quantity), 0) AS total_qty
        FROM bookings b
        INNER JOIN booking_details bd ON bd.booking_id = b.id
        WHERE b.status = 'Paid'
        AND b.booking_date >= :start_date
        AND b.booking_date < :end_date
        GROUP BY DATE(b.booking_date)"
    );

    $stmt->execute([
        'start_date' => $startDate->format('Y-m-d 00:00:00'),
        'end_date' => $endDateExclusive->format('Y-m-d 00:00:00'),
    ]);

    foreach ($stmt->fetchAll() as $row) {
        $dateKey = (string) $row['booking_day'];

        if (isset($chartByDate[$dateKey])) {
            $chartByDate[$dateKey]['quantity'] = (int) $row['total_qty'];
        }
    }

    return array_values($chartByDate);
}

/**
 * Mengambil daftar pemesanan terbaru beserta nama pelanggan.
 */
function getDashboardRecentBookings(PDO $pdo, int $limit = 5): array
{
    $stmt = $pdo->prepare(
        "SELECT
            b.booking_code,
            u.name AS customer_name,
            b.total_amount,
            b.status
        FROM bookings b
        INNER JOIN users u ON u.id = b.user_id
        ORDER BY b.booking_date DESC, b.id DESC
        LIMIT :limit"
    );
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Mengambil laporan penjualan per event (mendukung pencarian & rentang tanggal booking).
 */
function getEventSalesReport(
    PDO $pdo,
    string $keyword = '',
    ?string $startDate = null,
    ?string $endDate = null
): array {
    $joinDateFilter = '';
    $params = [];

    if ($startDate !== null) {
        $joinDateFilter .= " AND b.booking_date >= :start_date";
        $params['start_date'] = $startDate . ' 00:00:00';
    }

    if ($endDate !== null) {
        $joinDateFilter .= " AND b.booking_date <= :end_date";
        $params['end_date'] = $endDate . ' 23:59:59';
    }

    $sql = "SELECT
                e.id,
                e.name,
                e.start_date,
                e.status,
                c.name AS category_name,
                COUNT(DISTINCT CASE WHEN b.status = 'Paid' THEN b.id END) AS paid_bookings,
                COUNT(DISTINCT CASE WHEN b.status = 'Pending' THEN b.id END) AS pending_bookings,
                COALESCE(SUM(CASE WHEN b.status = 'Paid' THEN bd.quantity ELSE 0 END), 0) AS tickets_sold,
                COALESCE(SUM(CASE WHEN b.status = 'Pending' THEN bd.quantity ELSE 0 END), 0) AS pending_tickets,
                COALESCE(SUM(CASE WHEN b.status = 'Paid' THEN bd.subtotal ELSE 0 END), 0) AS revenue
            FROM events e
            INNER JOIN event_categories c ON c.id = e.category_id
            LEFT JOIN bookings b ON b.event_id = e.id {$joinDateFilter}
            LEFT JOIN booking_details bd ON bd.booking_id = b.id";

    if ($keyword !== '') {
        $sql .= " WHERE (
                      e.name LIKE :kw_event
                      OR c.name LIKE :kw_cat
                      OR e.location LIKE :kw_loc
                  )";
        $search = '%' . $keyword . '%';
        $params['kw_event'] = $search;
        $params['kw_cat'] = $search;
        $params['kw_loc'] = $search;
    }

    $sql .= " GROUP BY e.id, e.name, e.start_date, e.status, c.name
              ORDER BY revenue DESC, tickets_sold DESC, e.start_date DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

/**
 * Mengambil rincian penjualan per jenis tiket untuk satu event.
 */
function getEventTicketTypeReport(
    PDO $pdo,
    int $eventId,
    ?string $startDate = null,
    ?string $endDate = null
): array {
    $joinDateFilter = '';
    $params = ['event_id' => $eventId];

    if ($startDate !== null) {
        $joinDateFilter .= " AND b.booking_date >= :start_date";
        $params['start_date'] = $startDate . ' 00:00:00';
    }

    if ($endDate !== null) {
        $joinDateFilter .= " AND b.booking_date <= :end_date";
        $params['end_date'] = $endDate . ' 23:59:59';
    }

    $stmt = $pdo->prepare(
        "SELECT
             tt.id,
             tt.name,
             tt.price,
             tt.quota,
             COALESCE(SUM(CASE WHEN b.status = 'Paid' THEN bd.quantity ELSE 0 END), 0) AS paid_qty,
             COALESCE(SUM(CASE WHEN b.status = 'Pending' THEN bd.quantity ELSE 0 END), 0) AS pending_qty,
             COALESCE(SUM(CASE WHEN b.status = 'Paid' THEN bd.subtotal ELSE 0 END), 0) AS revenue
         FROM ticket_types tt
         LEFT JOIN booking_details bd ON bd.ticket_type_id = tt.id
         LEFT JOIN bookings b ON b.id = bd.booking_id {$joinDateFilter}
         WHERE tt.event_id = :event_id
         GROUP BY tt.id, tt.name, tt.price, tt.quota
         ORDER BY tt.price ASC, tt.id ASC"
    );
    $stmt->execute($params);

    return $stmt->fetchAll();
}


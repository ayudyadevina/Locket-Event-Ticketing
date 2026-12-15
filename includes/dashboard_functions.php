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
    $days = [
        2 => 'Sen', // DAYOFWEEK MySQL: 1=Min, 2=Sen, ..., 7=Sab
        3 => 'Sel',
        4 => 'Rab',
        5 => 'Kam',
        6 => 'Jum',
        7 => 'Sab',
        1 => 'Min',
    ];

    $chart = array_fill_keys(array_values($days), 0);

    $stmt = $pdo->prepare(
        "SELECT
             DAYOFWEEK(b.booking_date) AS dow,
             COALESCE(SUM(bd.quantity), 0) AS total_qty
         FROM bookings b
         INNER JOIN booking_details bd ON bd.booking_id = b.id
         WHERE b.status = 'Paid'
           AND b.booking_date >= DATE_SUB(NOW(), INTERVAL :days DAY)
         GROUP BY DAYOFWEEK(b.booking_date)"
    );
    $stmt->bindValue(':days', $rangeDays, PDO::PARAM_INT);
    $stmt->execute();

    foreach ($stmt->fetchAll() as $row) {
        $dow = (int) $row['dow'];
        if (isset($days[$dow])) {
            $chart[$days[$dow]] = (int) $row['total_qty'];
        }
    }

    return $chart;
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

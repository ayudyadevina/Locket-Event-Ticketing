
<?php

/*
|--------------------------------------------------------------------------
| GET ALL EVENT CATEGORIES
|--------------------------------------------------------------------------
*/

function getAllEventCategories(PDO $pdo): array
{
    $sql = "SELECT id, name, description
            FROM event_categories
            ORDER BY name ASC";

    $stmt = $pdo->query($sql);

    return $stmt->fetchAll();
}


/*
|--------------------------------------------------------------------------
| GET ALL EVENTS (daftar event & nama kategori, supports searching based on event names, categories, or locations)
|--------------------------------------------------------------------------
*/

function getAllEvents(PDO $pdo, string $keyword = ''): array
{
    $sql = "SELECT
                e.id,
                e.category_id,
                e.name,
                e.description,
                e.location,
                e.start_date,
                e.end_date,
                e.status,
                e.created_at,
                c.name AS category_name

            FROM events e

            INNER JOIN event_categories c
                ON e.category_id = c.id";

    $params = [];

    // Jika ada keyword pencarian
    if ($keyword !== '') {

        $sql .= " WHERE
                    e.name LIKE :event_name
                    OR c.name LIKE :category_name
                    OR e.location LIKE :location_name";

        $search = '%' . $keyword . '%';

        $params = [
            'event_name' => $search,
            'category_name' => $search,
            'location_name' => $search
        ];
    }

    $sql .= " ORDER BY e.created_at DESC, e.id DESC";

    $stmt = $pdo->prepare($sql);

    $stmt->execute($params);

    return $stmt->fetchAll();
}


/*
|--------------------------------------------------------------------------
| GET EVENT BY ID
|--------------------------------------------------------------------------
*/

function getEventById(PDO $pdo, int $id): ?array
{
    $sql = "SELECT
                e.*,
                c.name AS category_name

            FROM events e

            INNER JOIN event_categories c
                ON e.category_id = c.id

            WHERE e.id = :id

            LIMIT 1";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'id' => $id
    ]);

    $event = $stmt->fetch();

    return $event ?: null;
}


/*
|--------------------------------------------------------------------------
| VALIDATE EVENT INPUT
|--------------------------------------------------------------------------
*/

function validateEventInput(PDO $pdo, array $input): array
{
    $categoryId = filter_var(
        $input['category_id'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $name = trim(is_string($input['name'] ?? null)
        ? $input['name'] : '');

    $description = trim(is_string($input['description'] ?? null)
        ? $input['description'] : '');

    $location = trim(is_string($input['location'] ?? null)
        ? $input['location'] : '');

    $startDate = $input['start_date'] ?? '';
    $endDate = $input['end_date'] ?? '';
    $status = $input['status'] ?? '';

    // Validasi input wajib
    if (!$categoryId || $name === '' || $location === '') {
        throw new InvalidArgumentException(
            'Kategori, nama, dan lokasi event wajib diisi.'
        );
    }

    // Validasi panjang karakter
    if (mb_strlen($name) > 150 || mb_strlen($location) > 150) {
        throw new InvalidArgumentException(
            'Nama dan lokasi maksimal 150 karakter.'
        );
    }

    if (strlen($description) > 65535) {
        throw new InvalidArgumentException(
            'Deskripsi event terlalu panjang.'
        );
    }

    // Validasi status
    $allowedStatuses = ['draft', 'published', 'cancelled'];

    if (!in_array($status, $allowedStatuses, true)) {
        throw new InvalidArgumentException(
            'Status event tidak valid.'
        );
    }

    // Validasi format tanggal
    $parseDate = function ($value): ?string {

        if (!is_string($value)) {
            return null;
        }

        $date = DateTime::createFromFormat(
            '!Y-m-d\TH:i',
            $value
        );

        if (!$date || $date->format('Y-m-d\TH:i') !== $value) {
            return null;
        }

        return $date->format('Y-m-d H:i:s');
    };

    $startDateFormatted = $parseDate($startDate);
    $endDateFormatted = $parseDate($endDate);

    if (!$startDateFormatted || !$endDateFormatted) {
        throw new InvalidArgumentException(
            'Tanggal dan waktu tidak valid.'
        );
    }

    if ($startDateFormatted >= $endDateFormatted) {
        throw new InvalidArgumentException(
            'Tanggal selesai harus setelah tanggal mulai.'
        );
    }

    // Pastikan kategori tersedia
    $stmt = $pdo->prepare(
        "SELECT id FROM event_categories WHERE id = ?"
    );

    $stmt->execute([$categoryId]);

    if (!$stmt->fetchColumn()) {
        throw new InvalidArgumentException(
            'Kategori event tidak ditemukan.'
        );
    }

    // Mengembalikan data yang sudah divalidasi
    return [
        'category_id' => $categoryId,
        'name' => $name,
        'description' => $description !== '' ? $description : null,
        'location' => $location,
        'start_date' => $startDateFormatted,
        'end_date' => $endDateFormatted,
        'status' => $status
    ];
}


/*
|--------------------------------------------------------------------------
| GET PUBLIC EVENTS (only published events, no cancelled/draft; supports searching based on names, categories, or locations)
|--------------------------------------------------------------------------
*/

function getPublicEvents(PDO $pdo, string $keyword = ''): array
{
    $sql = "SELECT
                e.*,
                c.name AS category_name,

                CASE
                    WHEN NOW() < e.start_date THEN 'Upcoming'
                    WHEN NOW() < e.end_date THEN 'Ongoing'
                    ELSE 'Completed'
                END AS event_status

            FROM events e

            INNER JOIN event_categories c
                ON e.category_id = c.id

            WHERE e.status = 'published'";

    $params = [];

    // Pencarian berdasarkan nama, kategori, atau lokasi
    if ($keyword !== '') {

        $sql .= " AND (
                    e.name LIKE :event_name
                    OR c.name LIKE :category_name
                    OR e.location LIKE :location_name
                  )";

        $search = '%' . $keyword . '%';

        $params = [
            'event_name' => $search,
            'category_name' => $search,
            'location_name' => $search
        ];
    }

    $sql .= " ORDER BY e.start_date ASC, e.id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}


/*
|--------------------------------------------------------------------------
| GET PUBLIC EVENT DETAIL BY ID
|--------------------------------------------------------------------------
*/

function getPublicEventById(PDO $pdo, int $id): ?array
{
    $sql = "SELECT
                e.*,
                c.name AS category_name,

                CASE
                    WHEN NOW() < e.start_date THEN 'Upcoming'
                    WHEN NOW() < e.end_date THEN 'Ongoing'
                    ELSE 'Completed'
                END AS event_status

            FROM events e

            INNER JOIN event_categories c
                ON e.category_id = c.id

            WHERE e.id = :id
                AND e.status = 'published'

            LIMIT 1";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'id' => $id
    ]);

    $event = $stmt->fetch();

    return $event ?: null;
}


/*
|--------------------------------------------------------------------------
| GET TICKET TYPES BY EVENT
|--------------------------------------------------------------------------
*/

function getTicketTypesByEventId(PDO $pdo, int $eventId): array
{
    $sql = "SELECT id, event_id, name, price, quota
            FROM ticket_types
            WHERE event_id = :event_id
            ORDER BY price ASC";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'event_id' => $eventId
    ]);

    return $stmt->fetchAll();
}


/*
|--------------------------------------------------------------------------
| VALIDATE SEARCH KEYWORD
|--------------------------------------------------------------------------
*/

function validateSearchKeyword($input): string
{
    if (!is_string($input)) {
        throw new InvalidArgumentException(
            'Format pencarian tidak valid.'
        );
    }

    $keyword = trim($input);

    if (mb_strlen($keyword) > 150) {
        throw new InvalidArgumentException(
            'Kata kunci maksimal 150 karakter.'
        );
    }

    return $keyword;
}

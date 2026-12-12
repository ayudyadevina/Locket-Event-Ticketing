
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
| GET ALL EVENTS (daftar event & nama kategori, supports searching based on event names or categories)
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
                    OR c.name LIKE :category_name";

        $search = '%' . $keyword . '%';

        $params = [
            'event_name' => $search,
            'category_name' => $search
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


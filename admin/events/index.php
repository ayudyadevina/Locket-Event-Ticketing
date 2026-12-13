
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/event_functions.php';

// Hanya admin yang boleh mengakses
requireAdmin();

// Ambil keyword pencarian
$keyword = isset($_GET['q']) && is_string($_GET['q'])
    ? trim($_GET['q'])
    : '';

// Ambil daftar event
$events = getAllEvents($pdo, $keyword);

// Ambil pesan sementara
$success = getFlash('success');
$error = getFlash('error');

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Event</title>
</head>
<body>

    <h1>Daftar Event</h1>

    <?php if ($success): ?>
        <p style="color:green;">
            <?= htmlspecialchars($success) ?>
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p style="color:red;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>


    <!-- Form pencarian -->
    <form method="GET">

        <input
            type="text"
            name="q"
            placeholder="Cari event atau kategori..."
            value="<?= htmlspecialchars($keyword) ?>"
        >

        <button type="submit">Cari</button>

        <a href="index.php">Reset</a>

    </form>


    <br>

    <!-- Tombol tambah event -->
    <a href="create-test.php">
        Tambah Event
    </a>


    <br><br>

    <table border="1" cellpadding="10">

        <thead>
            <tr>
                <th>No</th>
                <th>Nama Event</th>
                <th>Kategori</th>
                <th>Lokasi</th>
                <th>Tanggal Mulai</th>
                <th>Tanggal Selesai</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

            <?php if (empty($events)): ?>

                <tr>
                    <td colspan="8">
                        Tidak ada event yang ditemukan.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($events as $index => $event): ?>

                    <tr>

                        <td><?= $index + 1 ?></td>

                        <td>
                            <?= htmlspecialchars($event['name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($event['category_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($event['location']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($event['start_date']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($event['end_date']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($event['status']) ?>
                        </td>
                            
                        <td>

                            <a href="detail.php?id=<?= (int) $event['id'] ?>">
                                Detail
                            </a>

                            |

                            <a href="edit-test.php?id=<?= (int) $event['id'] ?>">
                                Edit
                            </a>

                            |

                            <a href="<?= BASE_URL ?>/admin/ticket-types/index.php?event_id=<?= (int) $event['id'] ?>">
                                Kelola Tiket
                            </a>

                            <!-- pesan konfirmasi sementara dg javascript -->
                            <form action="delete.php"
                                method="POST"
                                style="display:inline;"
                                onsubmit="return confirm('Yakin ingin menghapus event ini?')">

                                <input type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars(csrfToken()) ?>">

                                <input type="hidden"
                                    name="id"
                                    value="<?= (int) $event['id'] ?>">

                                <button type="submit">Hapus</button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

        </tbody>

    </table>

</body>
</html>

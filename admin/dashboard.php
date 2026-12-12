
<?php

require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$user = currentUser();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
</head>
<body>

    <h1>Admin Dashboard</h1>

    <p>
        Selamat datang,
        <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>!
    </p>

    <p>Login berhasil sebagai Admin.</p>

    <h3>Menu Admin</h3>

    <a href="events/index.php">
        Kelola Events
    </a>

    <br><br>
    <a href="../logout.php">Logout</a>

</body>
</html>

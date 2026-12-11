
<?php

require_once __DIR__ . '/includes/auth.php';

$error = getFlash('error');

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login | LOCKET</title>
</head>
<body>

    <h1>Login Locket</h1>

    <?php if ($error): ?>
        <p style="color: red;">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form action="<?= BASE_URL ?>/login_process.php"
          method="POST">

        <label>Username atau Email</label><br>

        <input
            type="text"
            name="identity"
            required
        >

        <br><br>

        <label>Password</label><br>

        <input
            type="password"
            name="password"
            required
        >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
        >

        <br><br>

        <button type="submit">Login</button>

    </form>

</body>
</html>

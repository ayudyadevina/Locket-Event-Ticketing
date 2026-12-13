
<?php

require_once __DIR__ . '/includes/auth.php';

$error = getFlash('error');
$success = getFlash('success');

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Masuk | LOCKET</title>

    <link rel="icon" href="<?= BASE_URL ?>/assets/images/favicon.png">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>

<body class="login-page">

<div class="login-wrapper">

    <!-- Logo -->
    <div class="login-logo">
        <a href="<?= BASE_URL ?>/index.php">
            <img
                src="<?= BASE_URL ?>/assets/images/logo-locket.png"
                alt="LOCKET"
            >
        </a>
    </div>

    <!-- Login Card -->
    <div class="login-card">

        <h1>Siap melanjutkan perjalanan?</h1>

        <p class="login-subtitle">
            Masuk ke akun Anda.
        </p>

        <!-- Success Alert -->
        <?php if ($success): ?>
            <div class="alert alert-success" role="alert">
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!-- Error Alert -->
        <?php if ($error): ?>
            <div id="loginError" class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-circle me-2"></i>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form
            action="<?= BASE_URL ?>/login_process.php"
            method="POST"
            id="loginForm"
            novalidate
        >

            <!-- Email / Username -->
            <div class="mb-3">

                <label for="identity" class="form-label">
                    Email atau Username
                </label>

                <div class="login-input-group">

                    <i class="bi bi-envelope"></i>

                    <input
                        type="text"
                        class="form-control"
                        id="identity"
                        name="identity"
                        placeholder="Masukkan email atau username"
                        autocomplete="username"
                        required
                    >

                </div>

                <div class="invalid-feedback">
                    Email atau username wajib diisi.
                </div>

            </div>

            <!-- Password -->
            <div class="mb-4">

                <div class="d-flex justify-content-between">

                    <label for="password" class="form-label">
                        Kata Sandi
                    </label>

                    <a href="#" class="forgot-password">
                        Lupa kata sandi?
                    </a>

                </div>

                <div class="login-input-group">

                    <i class="bi bi-key"></i>

                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        placeholder="Masukkan kata sandi"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        id="togglePassword"
                        aria-label="Tampilkan kata sandi"
                    >
                        <i class="bi bi-eye"></i>
                    </button>

                </div>

                <div class="invalid-feedback">
                    Kata sandi wajib diisi.
                </div>

            </div>

            <!-- CSRF Token -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
            >

            <!-- Submit -->
            <button type="submit" class="btn login-button w-100">
                Masuk
            </button>

        </form>

        <!-- Register -->
        <div class="login-register">

            Belum memiliki akun?

            <a href="<?= BASE_URL ?>/register.php">
                Daftar
            </a>

        </div>

    </div>

</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

// Toggle password
const passwordInput = document.getElementById('password');
const togglePassword = document.getElementById('togglePassword');

togglePassword.addEventListener('click', function () {

    const isPassword = passwordInput.type === 'password';

    passwordInput.type = isPassword ? 'text' : 'password';

    this.innerHTML = isPassword
        ? '<i class="bi bi-eye-slash"></i>'
        : '<i class="bi bi-eye"></i>';

});

// Bootstrap form validation
const loginForm = document.getElementById('loginForm');

loginForm.addEventListener('submit', function (event) {

    if (!loginForm.checkValidity()) {

        event.preventDefault();
        event.stopPropagation();

    }

    loginForm.classList.add('was-validated');

});

</script>

</body>
</html>

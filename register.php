
<?php
require_once __DIR__ . '/includes/auth.php';

$error = getFlash('error');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar | LOCKET</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>

<body class="signup-page">

<div class="signup-wrapper">

    <!-- Logo -->
    <div class="signup-logo">
        <a href="<?= BASE_URL ?>/index.php">
            <img
                src="<?= BASE_URL ?>/assets/images/logo-locket.png"
                alt="LOCKET Logo"
            >
        </a>
    </div>

    <!-- Signup Card -->
    <div class="signup-card">

        <h1>Mulai petualangan eventmu</h1>
        <p class="signup-subtitle">Buat akun LOCKET Anda.</p>

        <!-- Error Message -->
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form
            action="<?= BASE_URL ?>/register_process.php"
            method="POST"
            id="signupForm"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
            >

            <!-- Nama Lengkap -->
            <div class="mb-3">
                <label for="name" class="form-label">
                    Nama Lengkap
                </label>

                <div class="signup-input-group">
                    <i class="bi bi-person"></i>

                    <input
                        type="text"
                        class="form-control"
                        id="name"
                        name="name"
                        placeholder="Masukkan nama lengkap"
                        maxlength="100"
                        autocomplete="name"
                        required
                    >
                </div>
            </div>

            <!-- Email -->
            <div class="mb-3">
                <label for="email" class="form-label">
                    Email
                </label>

                <div class="signup-input-group">
                    <i class="bi bi-envelope"></i>

                    <input
                        type="email"
                        class="form-control"
                        id="email"
                        name="email"
                        placeholder="locket@gmail.com"
                        maxlength="100"
                        autocomplete="email"
                        required
                    >
                </div>
            </div>

            <!-- WhatsApp -->
            <div class="mb-3">
                <label for="whatsapp" class="form-label">
                    Nomor WhatsApp
                </label>

                <div class="signup-input-group">
                    <i class="bi bi-telephone"></i>

                    <input
                        type="tel"
                        class="form-control"
                        id="whatsapp"
                        name="whatsapp"
                        placeholder="08xxxxxxxxxx"
                        maxlength="20"
                        autocomplete="tel"
                        required
                    >
                </div>
            </div>

            <!-- Password -->
            <div class="mb-3">
                <label for="password" class="form-label">
                    Kata Sandi
                </label>

                <div class="signup-input-group">
                    <i class="bi bi-key"></i>

                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        data-target="password"
                        aria-label="Tampilkan kata sandi"
                    >
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <!-- Konfirmasi Password -->
            <div class="mb-3">
                <label for="confirmPassword" class="form-label">
                    Konfirmasi Kata Sandi
                </label>

                <div class="signup-input-group">
                    <i class="bi bi-key"></i>

                    <input
                        type="password"
                        class="form-control"
                        id="confirmPassword"
                        name="password_confirmation"
                        placeholder="Ulangi kata sandi"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        data-target="confirmPassword"
                        aria-label="Tampilkan konfirmasi kata sandi"
                    >
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <!-- Terms and Conditions -->
            <div class="signup-terms mb-4">
                <input
                    class="form-check-input"
                    type="checkbox"
                    id="terms"
                    name="terms"
                    value="1"
                    required
                >

                <label for="terms">
                    Saya menyetujui
                    <a href="<?= BASE_URL ?>/index.php#syarat">
                        Syarat &amp; Ketentuan
                    </a>
                    dan
                    <a href="<?= BASE_URL ?>/index.php#privasi">
                        Kebijakan Privasi.
                    </a>
                </label>
            </div>

            <!-- Submit -->
            <button
                type="submit"
                class="btn signup-button w-100"
            >
                Daftar
            </button>

        </form>

        <!-- Login Link -->
        <div class="signup-login">
            Sudah memiliki akun?
            <a href="<?= BASE_URL ?>/login.php">Masuk</a>
        </div>

    </div>
</div>

<script>
// Show / Hide Password
document.querySelectorAll('.toggle-password').forEach(button => {

    button.addEventListener('click', function () {

        const target = document.getElementById(
            this.dataset.target
        );

        const icon = this.querySelector('i');

        if (target.type === 'password') {
            target.type = 'text';
            icon.classList.replace('bi-eye', 'bi-eye-slash');
            this.setAttribute('aria-label', 'Sembunyikan kata sandi');
        } else {
            target.type = 'password';
            icon.classList.replace('bi-eye-slash', 'bi-eye');
            this.setAttribute('aria-label', 'Tampilkan kata sandi');
        }

    });

});


// Password Confirmation Validation
document.getElementById('signupForm').addEventListener('submit', function(e) {

    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirmPassword').value;

    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Konfirmasi kata sandi tidak sesuai!');
        document.getElementById('confirmPassword').focus();
    }

});
</script>

</body>
</html>

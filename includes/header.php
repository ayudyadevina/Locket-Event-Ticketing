<?php
/**
 * LOCKET - Shared Header
 *
 * Cara pakai:
 *   $pageTitle = 'Dashboard';
 *   $layout = 'admin'; // 'public' atau 'admin'
 *   $activePage = 'dashboard'; // dashboard, events, tickets, bookings, reports
 *   require_once __DIR__ . '/../includes/header.php';
 *
 * Untuk halaman publik, $layout boleh dikosongkan karena default-nya 'public'.
 */

require_once __DIR__ . '/auth.php';

if (!function_exists('locketEscape')) {
    function locketEscape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$layout = $layout ?? 'public';
$pageTitle = $pageTitle ?? 'LOCKET | Your Ticket to Every Moment';
$activePage = $activePage ?? '';
$baseUrl = rtrim(BASE_URL, '/');

$adminSearchPlaceholder = $adminSearchPlaceholder ?? 'Cari Event';
$adminSearchAction = $adminSearchAction ?? ($_SERVER['PHP_SELF'] ?? '');

$extraStyles = is_array($extraStyles ?? null) ? $extraStyles : [];

$headerUser = currentUser();

$adminNavigation = [
    'dashboard' => [
        'label' => 'Dashboard',
        'icon' => 'bi-inboxes',
        'url' => $baseUrl . '/admin/dashboard.php',
    ],
    'events' => [
        'label' => 'Event',
        'icon' => 'bi-calendar-event',
        'url' => $baseUrl . '/admin/events/index.php',
    ],
    'tickets' => [
        'label' => 'Tiket',
        'icon' => 'bi-file-earmark-text',
        'url' => $baseUrl . '/admin/tickets/index.php',
    ],
    'bookings' => [
        'label' => 'Pemesanan',
        'icon' => 'bi-receipt-cutoff',
        'url' => $baseUrl . '/admin/bookings/index.php',
    ],
    'reports' => [
        'label' => 'Laporan Penjualan',
        'icon' => 'bi-graph-up-arrow',
        'url' => $baseUrl . '/admin/reports.php',
    ],
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0237B9">
    <title><?= locketEscape($pageTitle) ?></title>

    <!-- Bootstrap 5 -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <!-- Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <?php if ($layout === 'admin' && $activePage === 'dashboard'): ?>
        <link
            rel="stylesheet"
            href="<?= locketEscape($baseUrl . '/assets/css/admin-dashboard.css') ?>"
        >
    <?php endif; ?>

    <style>
        :root {
            --locket-primary: #0237B9;
            --locket-primary-dark: #002d99;
            --locket-secondary: #E9F1FC;
            --locket-text: #171717;
            --locket-muted: #777777;
            --locket-border: #252525;
            --locket-sidebar-width: 260px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            color: var(--locket-text);
            background: #fff;
            font-family: 'Poppins', Arial, sans-serif;
            font-size: 14px;
        }

        a {
            text-decoration: none;
        }

        .locket-brand {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--locket-primary);
            font-size: 29px;
            font-weight: 800;
            letter-spacing: -1.6px;
            line-height: 1;
            white-space: nowrap;
        }

        .locket-brand:hover {
            color: var(--locket-primary-dark);
        }

        .locket-brand-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 39px;
            height: 34px;
            border-radius: 9px;
            color: #fff;
            background: linear-gradient(135deg, #14b8e8, var(--locket-primary));
            font-size: 22px;
            transform: rotate(-5deg);
        }

        /* PUBLIC NAVBAR */
        .public-navbar {
            min-height: 86px;
            padding: 12px 3.2%;
            border-bottom: 1px solid #222;
            background: #fff;
        }

        .public-navbar .navbar-collapse {
            align-items: center;
        }

        .public-nav-category {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-left: auto;
            color: #111;
            font-size: 19px;
            font-weight: 600;
            white-space: nowrap;
        }

        .public-nav-category:hover {
            color: var(--locket-primary);
        }

        .public-search {
            width: min(100%, 390px);
            margin-left: 25px;
        }

        .public-search .input-group {
            overflow: hidden;
            border: 1.5px solid #222;
            border-radius: 30px;
            background: #fff;
        }

        .public-search .input-group-text,
        .public-search .form-control {
            border: 0;
            background: transparent;
            box-shadow: none;
        }

        .public-search .input-group-text {
            padding-left: 15px;
            font-size: 19px;
        }

        .public-search .form-control {
            min-height: 40px;
            font-size: 14px;
        }

        .public-search .form-control::placeholder,
        .admin-search .form-control::placeholder {
            color: #aaa;
        }

        .public-profile {
            margin-left: auto;
        }

        .profile-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            padding: 0;
            border: 0;
            color: #111;
            background: transparent;
            font-size: 35px;
        }

        .profile-button::after {
            display: none;
        }

        .public-navbar .navbar-toggler {
            border: 0;
            box-shadow: none;
            font-size: 25px;
        }

        /* ADMIN LAYOUT */
        .admin-shell {
            display: flex;
            min-height: calc(100vh - 48px);
            background: #fff;
        }

        .admin-sidebar {
            --bs-offcanvas-width: var(--locket-sidebar-width);
            flex: 0 0 var(--locket-sidebar-width);
            width: var(--locket-sidebar-width);
            color: #fff;
            background: var(--locket-primary);
            border: 0;
        }

        .admin-sidebar .offcanvas-header {
            padding: 22px 22px 10px;
        }

        .admin-sidebar .offcanvas-body {
            display: flex;
            flex-direction: column;
            padding: 18px 0;
        }

        .admin-sidebar-brand {
            display: none;
            color: #fff;
        }

        .admin-sidebar-brand:hover {
            color: #fff;
        }

        .admin-nav {
            display: flex;
            flex-direction: column;
            gap: 7px;
            width: 100%;
        }

        .admin-nav-link {
            display: flex;
            align-items: center;
            gap: 15px;
            min-height: 58px;
            padding: 12px 25px;
            border-left: 4px solid transparent;
            color: #fff;
            font-size: 16px;
            font-weight: 600;
            transition: background .2s ease, border-color .2s ease;
        }

        .admin-nav-link i {
            width: 25px;
            font-size: 21px;
            text-align: center;
        }

        .admin-nav-link:hover,
        .admin-nav-link.active {
            color: #fff;
            background: rgba(0, 25, 110, .28);
            border-left-color: #b8d5ff;
        }

        .admin-sidebar-note {
            margin-top: auto;
            padding: 20px 25px 8px;
            color: rgba(255,255,255,.72);
            font-size: 11px;
        }

        .admin-main {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            min-width: 0;
        }

        .admin-topbar {
            position: sticky;
            z-index: 10;
            top: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 76px;
            gap: 20px;
            padding: 12px 28px;
            border-bottom: 1px solid #222;
            background: #fff;
        }

        .admin-menu-button {
            display: none;
            border: 0;
            color: var(--locket-primary);
            background: transparent;
            font-size: 25px;
        }

        .admin-search {
            width: min(100%, 360px);
            margin: 0 auto;
        }

        .admin-search .input-group {
            overflow: hidden;
            border: 1px solid #333;
            border-radius: 30px;
        }

        .admin-search .input-group-text,
        .admin-search .form-control {
            border: 0;
            background: transparent;
            box-shadow: none;
        }

        .admin-search .input-group-text {
            padding-left: 14px;
            font-size: 18px;
        }

        .admin-search .form-control {
            min-height: 37px;
            font-size: 13px;
        }

        .admin-user-name {
            max-width: 150px;
            overflow: hidden;
            color: #333;
            font-size: 13px;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .admin-content {
            flex: 1 0 auto;
            min-width: 0;
            padding: 28px;
        }

        .admin-footer {
            min-height: 48px;
            padding: 14px 20px;
            border-top: 1px solid #222;
            background: #fff;
            color: #333;
            font-size: 11px;
            text-align: center;
        }

        /* SHARED BUTTONS */
        .btn-locket {
            border-color: var(--locket-primary);
            color: #fff;
            background: var(--locket-primary);
            font-weight: 600;
        }

        .btn-locket:hover,
        .btn-locket:focus {
            border-color: var(--locket-primary-dark);
            color: #fff;
            background: var(--locket-primary-dark);
        }

        /* PUBLIC FOOTER */
        .public-footer {
            margin-top: 55px;
            padding: 42px 3.2% 14px;
            color: #fff;
            background: var(--locket-primary);
        }

        .public-footer .locket-brand {
            color: #fff;
        }

        .public-footer .locket-brand-icon {
            color: var(--locket-primary);
            background: #fff;
        }

        .footer-tagline {
            margin-top: 12px;
            color: rgba(255,255,255,.92);
            font-size: 12px;
        }

        .footer-heading {
            margin-bottom: 13px;
            font-size: 13px;
            font-weight: 700;
        }

        .footer-links {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .footer-links a {
            color: rgba(255,255,255,.92);
            font-size: 12px;
        }

        .footer-links a:hover {
            color: #fff;
            text-decoration: underline;
        }

        .footer-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-top: 32px;
            padding-top: 13px;
            border-top: 1px solid rgba(255,255,255,.8);
            font-size: 11px;
        }

        .footer-socials {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 19px;
        }

        .footer-socials a {
            color: #fff;
        }

        .public-footer-minimal {
            margin-top: 45px;
            padding: 20px 3.2% 16px;
            color: #111;
            background: #fff;
        }

        .public-footer-minimal .minimal-brand {
            display: flex;
            justify-content: center;
            margin-bottom: 22px;
        }

        .public-footer-minimal .locket-brand {
            font-size: 23px;
        }

        .public-footer-minimal .locket-brand-icon {
            width: 30px;
            height: 27px;
            font-size: 17px;
        }

        .public-footer-minimal .footer-bottom {
            justify-content: center;
            margin-top: 0;
            padding-top: 20px;
            border-top: 1px solid #222;
            color: #111;
        }

        @media (min-width: 992px) {
            .admin-sidebar {
                position: relative !important;
                visibility: visible !important;
                transform: none !important;
            }

            .admin-sidebar .offcanvas-header {
                display: none;
            }

            .admin-sidebar .offcanvas-body {
                height: 100%;
            }
        }

        @media (max-width: 991.98px) {
            .public-navbar {
                min-height: 72px;
                padding: 10px 4%;
            }

            .public-navbar .navbar-collapse {
                padding: 16px 0 8px;
            }

            .public-nav-category {
                margin: 8px 0;
            }

            .public-search {
                width: 100%;
                margin: 8px 0 14px;
            }

            .public-profile {
                margin: 5px 0 0;
            }

            .admin-menu-button {
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .admin-topbar {
                min-height: 68px;
                padding: 10px 16px;
            }

            .admin-content {
                padding: 22px 16px;
            }

            .admin-user-name {
                display: none;
            }
        }

        @media (max-width: 575.98px) {
            .locket-brand {
                font-size: 24px;
            }

            .locket-brand-icon {
                width: 33px;
                height: 30px;
                font-size: 18px;
            }

            .admin-search {
                max-width: 190px;
            }

            .admin-content {
                padding: 18px 13px;
            }

            .public-footer {
                padding: 32px 6% 14px;
            }

            .footer-bottom {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>

    <?php if ($layout === 'admin'): ?>
        <link
            rel="stylesheet"
            href="<?= locketEscape($baseUrl . '/assets/css/admin-layout.css') ?>"
        >
    <?php endif; ?>

    <?php if (!empty($extraStyles) && is_array($extraStyles)): ?>
        <?php foreach ($extraStyles as $stylesheet): ?>
            <link
                rel="stylesheet"
                href="<?= locketEscape($baseUrl . '/' . ltrim($stylesheet, '/')) ?>"
            >
        <?php endforeach; ?>
    <?php endif; ?>

</head>

<body class="<?= $layout === 'admin' ? 'admin-page' : 'public-page' ?>">

<?php if ($layout === 'admin'): ?>

    <div class="admin-shell">

        <!-- Sidebar admin: berubah menjadi offcanvas pada layar mobile -->
        <aside
            class="offcanvas-lg offcanvas-start admin-sidebar"
            tabindex="-1"
            id="adminSidebar"
            aria-labelledby="adminSidebarLabel"
        >
            <div class="offcanvas-header">
                <a class="locket-brand admin-sidebar-brand" href="<?= $baseUrl ?>/admin/dashboard.php">
                    <span class="locket-brand-icon"><i class="bi bi-ticket-perforated-fill"></i></span>
                    <span id="adminSidebarLabel">LOCKET</span>
                </a>
                <button
                    type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="offcanvas"
                    data-bs-target="#adminSidebar"
                    aria-label="Tutup menu"
                ></button>
            </div>

            <div class="offcanvas-body">
                <a class="locket-brand admin-sidebar-brand mb-4 px-4" href="<?= $baseUrl ?>/admin/dashboard.php">
                    <span class="locket-brand-icon"><i class="bi bi-ticket-perforated-fill"></i></span>
                    <span>LOCKET</span>
                </a>

                <nav class="admin-nav" aria-label="Navigasi admin">
                    <?php foreach ($adminNavigation as $key => $item): ?>
                        <a
                            class="admin-nav-link <?= $activePage === $key ? 'active' : '' ?>"
                            href="<?= locketEscape($item['url']) ?>"
                            <?= $activePage === $key ? 'aria-current="page"' : '' ?>
                        >
                            <i class="bi <?= locketEscape($item['icon']) ?>"></i>
                            <span><?= locketEscape($item['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <div class="admin-sidebar-note">
                    LOCKET · Admin Panel
                </div>
            </div>
        </aside>

        <div class="admin-main">

            <!-- Top navbar admin -->
            <header class="admin-topbar">
                <a
                    class="admin-topbar-brand"
                    href="<?= locketEscape($baseUrl . '/admin/dashboard.php') ?>"
                    aria-label="LOCKET Admin Dashboard"
                >
                    <img
                        src="<?= locketEscape($baseUrl . '/assets/images/logo-locket.png') ?>"
                        alt="LOCKET"
                    >
                </a>

                <button
                    class="admin-menu-button"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#adminSidebar"
                    aria-controls="adminSidebar"
                    aria-label="Buka menu navigasi"
                >
                    <i class="bi bi-list"></i>
                </button>

                <form
                    class="admin-search"
                    action="<?= locketEscape($adminSearchAction) ?>"
                    method="GET"
                    role="search"
                >
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-search"></i>
                        </span>
                        <input
                            class="form-control"
                            type="search"
                            name="q"
                            placeholder="<?= locketEscape($adminSearchPlaceholder) ?>"
                            value="<?= locketEscape($_GET['q'] ?? '') ?>"
                            aria-label="<?= locketEscape($adminSearchPlaceholder) ?>"
                        >
                    </div>
                </form>

                <div class="dropdown">
                    <button
                        class="profile-button dropdown-toggle"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                        aria-label="Menu akun admin"
                    >
                        <i class="bi bi-person-circle"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <span class="dropdown-item-text small">
                                <?= locketEscape($headerUser['name'] ?? 'Admin') ?>
                            </span>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="<?= $baseUrl ?>/logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </header>

            <main class="admin-content">

<?php else: ?>

    <!-- Navbar publik -->
    <nav class="navbar navbar-expand-lg public-navbar">
        <div class="container-fluid p-0">

            <a class="navbar-brand locket-brand m-0" href="<?= $baseUrl ?>/index.php">
                <span class="locket-brand-icon"><i class="bi bi-ticket-perforated-fill"></i></span>
                <span>LOCKET</span>
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#publicNavbarContent"
                aria-controls="publicNavbarContent"
                aria-expanded="false"
                aria-label="Buka navigasi"
            >
                <i class="bi bi-list"></i>
            </button>

            <div class="collapse navbar-collapse" id="publicNavbarContent">
                <a class="public-nav-category" href="<?= $baseUrl ?>/index.php#kategori">
                    <i class="bi bi-grid"></i>
                    <span>Kategori</span>
                </a>

                <form class="public-search" action="<?= $baseUrl ?>/index.php" method="GET" role="search">
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-search"></i>
                        </span>
                        <input
                            class="form-control"
                            type="search"
                            name="q"
                            placeholder="Cari Event"
                            value="<?= locketEscape($_GET['q'] ?? '') ?>"
                            aria-label="Cari event"
                        >
                    </div>
                </form>

                <div class="dropdown public-profile">
                    <button
                        class="profile-button dropdown-toggle"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                        aria-label="Menu akun"
                    >
                        <i class="bi bi-person-circle"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <?php if ($headerUser): ?>
                            <li>
                                <span class="dropdown-item-text small">
                                    <?= locketEscape($headerUser['name'] ?? 'Pengguna') ?>
                                </span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <?php if (($headerUser['role'] ?? '') === 'admin'): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= $baseUrl ?>/admin/dashboard.php">
                                        <i class="bi bi-grid-1x2 me-2"></i>Dashboard Admin
                                    </a>
                                </li>
                            <?php else: ?>
                                <li>
                                    <a class="dropdown-item" href="<?= $baseUrl ?>/user/dashboard.php">
                                        <i class="bi bi-ticket-perforated me-2"></i>Pesanan Saya
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li>
                                <a class="dropdown-item" href="<?= $baseUrl ?>/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </a>
                            </li>
                        <?php else: ?>
                            <li>
                                <a class="dropdown-item" href="<?= $baseUrl ?>/login.php">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= $baseUrl ?>/register.php">
                                    <i class="bi bi-person-plus me-2"></i>Daftar
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <main class="public-main">

<?php endif; ?>

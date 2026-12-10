<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' - ' : '' ?>WARKOP PALUGADA POS SYSTEM</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- Custom Dark Industrial Warkop CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>try{document.documentElement.dataset.bsTheme=localStorage.getItem('palugada-theme')||'dark'}catch{document.documentElement.dataset.bsTheme='dark'}</script></head>
<body class="page-<?= sanitize(basename($_SERVER['SCRIPT_NAME'],'.php')) ?>">
<div id="wrapper">
    <?php include_once 'sidebar.php'; ?>

    <div id="content">
        <!-- Main Top Header -->
        <header class="main-header">
            <!-- Left Side: Toggle, Small Logo, Title & Subtitle -->
            <div class="d-flex align-items-center gap-3">
                <button type="button" id="sidebarCollapse" class="btn btn-outline-custom p-2 px-3 border-0 text-white" title="Toggle Menu">
                    <i class="fa-solid fa-bars fs-5"></i>
                </button>

                <div class="d-flex align-items-center gap-2">
                    <img src="assets/images/logo.png" alt="Logo Small" width="36" height="36" class="rounded-circle border border-orange me-1">
                    <div>
                        <h1 class="header-brand-title mb-0">Warkop Palugada</h1>
                        <div class="header-brand-subtitle">Sistem Administrasi Warkop</div>
                    </div>
                </div>
            </div>

            <!-- Right Side: Notification Icon & Admin Profile Dropdown -->
            <div class="d-flex align-items-center gap-3">
                <button class="icon-control" id="themeButton" aria-label="Ganti tema" title="Ganti tema">◐</button>
                <details class="alerts"><summary class="icon-control" aria-label="Notifikasi stok"><i class="fa-solid fa-bell"></i><b id="stockCount"></b></summary><section><strong>Stok menipis</strong><ul id="stockRows"><li>Memuat stok…</li></ul><a href="stok_masuk.php">Buka restok →</a></section></details>
                <div class="dropdown">
                    <button class="user-profile-btn dropdown-toggle" type="button" id="userMenuDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="avatar-icon">
                            <?= strtoupper(substr($_SESSION['nama_lengkap'] ?? 'A', 0, 1)) ?>
                        </div>
                        <div class="text-start d-none d-md-block">
                            <div class="fw-bold text-white lh-1"><?= sanitize($_SESSION['nama_lengkap'] ?? 'User') ?></div>
                            <small class="text-muted" style="font-size: 0.75rem;"><?= sanitize($_SESSION['role'] ?? 'Role') ?></small>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow-lg" aria-labelledby="userMenuDropdown" style="background: #16161c; border: 1px solid #2c2c38;">
                        <li>
                            <div class="dropdown-item-text">
                                <small class="text-muted">Username Pengguna:</small>
                                <div class="fw-bold text-orange">@<?= sanitize($_SESSION['username'] ?? '') ?></div>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider border-secondary"></li>
                        <li>
                            <a class="dropdown-item" href="pengaturan.php?tab=profil">
                                <i class="fa-solid fa-store me-2 text-muted"></i> Profil Warkop
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="pengaturan.php?tab=qris">
                                <i class="fa-solid fa-qrcode me-2 text-muted"></i> QRIS Pembayaran
                            </a>
                        </li>
                        <li><hr class="dropdown-divider border-secondary"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?');">
                                <i class="fa-solid fa-right-from-bracket me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Main Body Wrapper -->
        <main class="p-4 flex-grow-1">
            <?php display_flash_message(); ?>

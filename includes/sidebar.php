<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$currentMode = $_GET['mode'] ?? '';
$currentTab = $_GET['tab'] ?? '';
?>
<nav id="sidebar">
    <div class="sidebar-header">
        <a href="dashboard.php" class="text-decoration-none">
            <img src="assets/images/logo.png" alt="Warkop Palugada Logo" class="sidebar-logo">
            <h1 class="sidebar-brand">WARKOP PALUGADA</h1>
            <div class="sidebar-subbrand">EST 2026</div>
        </a>
    </div>

    <ul class="components">
        <li class="<?= ($currentPage == 'dashboard.php') ? 'active' : '' ?>">
            <a href="dashboard.php">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>
        </li>

        <li class="menu-heading">MASTER DATA</li>
        <li class="<?= ($currentPage == 'user.php') ? 'active' : '' ?>">
            <a href="user.php">
                <i class="fa-solid fa-users-gear"></i> Data User
            </a>
        </li>
        <li class="<?= ($currentPage == 'kategori.php') ? 'active' : '' ?>">
            <a href="kategori.php">
                <i class="fa-solid fa-tags"></i> Data Kategori
            </a>
        </li>
        <li class="<?= ($currentPage == 'menu.php') ? 'active' : '' ?>">
            <a href="menu.php">
                <i class="fa-solid fa-utensils"></i> Data Menu
            </a>
        </li>
        <li class="<?= ($currentPage == 'bahan.php') ? 'active' : '' ?>">
            <a href="bahan.php">
                <i class="fa-solid fa-boxes-packing"></i> Data Bahan Baku
            </a>
        </li>

        <li class="menu-heading">TRANSAKSI</li>
        <li class="<?= ($currentPage == 'kasir.php') ? 'active' : '' ?>">
            <a href="kasir.php">
                <i class="fa-solid fa-cash-register"></i> Kasir / Penjualan
            </a>
        </li>
        <li class="<?= ($currentPage == 'transaksi.php') ? 'active' : '' ?>">
            <a href="transaksi.php">
                <i class="fa-solid fa-receipt"></i> Riwayat Transaksi
            </a>
        </li>

        <li class="menu-heading">INVENTORY</li>
        <li class="<?= ($currentPage == 'stok_masuk.php') ? 'active' : '' ?>">
            <a href="stok_masuk.php">
                <i class="fa-solid fa-arrow-down-left-and-arrow-up-right-to-center text-success"></i> Stok Masuk
            </a>
        </li>
        <li class="<?= ($currentPage == 'stok_keluar.php') ? 'active' : '' ?>">
            <a href="stok_keluar.php">
                <i class="fa-solid fa-truck-ramp-box text-danger"></i> Stok Keluar
            </a>
        </li>

        <li class="menu-heading">LAPORAN</li>
        <li class="<?= ($currentPage == 'laporan.php' && $currentMode === 'harian') ? 'active' : '' ?>">
            <a href="laporan.php?mode=harian">
                <i class="fa-solid fa-calendar-day"></i> Laporan Harian
            </a>
        </li>
        <li class="<?= ($currentPage == 'laporan.php' && $currentMode === 'bulanan') ? 'active' : '' ?>">
            <a href="laporan.php?mode=bulanan">
                <i class="fa-solid fa-calendar-days"></i> Laporan Bulanan
            </a>
        </li>
        <li>
            <a href="export.php">
                <i class="fa-solid fa-file-excel text-success"></i> Export Excel
            </a>
        </li>

        <li class="menu-heading">PENGATURAN</li>
        <li class="<?= ($currentPage == 'pengaturan.php' && ($currentTab === 'profil' || empty($currentTab))) ? 'active' : '' ?>">
            <a href="pengaturan.php?tab=profil">
                <i class="fa-solid fa-store"></i> Profil Warkop
            </a>
        </li>
        <li class="<?= ($currentPage == 'pengaturan.php' && $currentTab === 'qris') ? 'active' : '' ?>">
            <a href="pengaturan.php?tab=qris">
                <i class="fa-solid fa-qrcode"></i> QRIS Pembayaran
            </a>
        </li>
    </ul>

    <!-- Coffee Shop Wall Signboard Banner -->
    <div class="sidebar-signboard d-none d-md-block">
        <img src="assets/images/signboard-ngopi.jpg" alt="Warkop Signboard">
    </div>
</nav>

<?php
require_once 'koneksi.php';
check_login();

$pageTitle = "Dashboard";

// 1. Total Penjualan Hari Ini
$stmtTodaySales = $pdo->prepare("SELECT COALESCE(SUM(total), 0) AS total_today, COUNT(id_transaksi) AS count_today FROM transaksi WHERE DATE(tanggal) = CURDATE() AND status = 'Selesai'");
$stmtTodaySales->execute();
$todayData = $stmtTodaySales->fetch();
$totalToday = $todayData['total_today'];
$countToday = $todayData['count_today'];

// 2. Total Transaksi Bulan Ini
$stmtMonthCount = $pdo->prepare("SELECT COUNT(id_transaksi) AS count_month FROM transaksi WHERE MONTH(tanggal) = MONTH(CURRENT_DATE()) AND YEAR(tanggal) = YEAR(CURRENT_DATE()) AND status = 'Selesai'");
$stmtMonthCount->execute();
$countMonth = $stmtMonthCount->fetch()['count_month'];

// 3. Stok Menipis Count (Bahan Baku)
$stmtLowStock = $pdo->prepare("SELECT COUNT(id_bahan) AS low_stock_count FROM bahan WHERE stok <= 5");
$stmtLowStock->execute();
$lowStockCount = $stmtLowStock->fetch()['low_stock_count'];

// 4. Pendapatan Bulanan
$stmtMonthSales = $pdo->prepare("SELECT COALESCE(SUM(total), 0) AS total_month FROM transaksi WHERE MONTH(tanggal) = MONTH(CURRENT_DATE()) AND YEAR(tanggal) = YEAR(CURRENT_DATE()) AND status = 'Selesai'");
$stmtMonthSales->execute();
$totalMonth = $stmtMonthSales->fetch()['total_month'];

// 5. Recent Transactions
$stmtRecentTrx = $pdo->prepare("SELECT t.*, u.nama_lengkap FROM transaksi t JOIN users u ON t.id_user = u.id_user ORDER BY t.tanggal DESC LIMIT 5");
$stmtRecentTrx->execute();
$recentTransactions = $stmtRecentTrx->fetchAll();

// 6. Top Selling Menus
$stmtTopMenus = $pdo->prepare("
    SELECT m.foto, m.nama_menu, k.nama_kategori, SUM(td.jumlah) as total_terjual
    FROM transaksi_detail td
    JOIN menu m ON td.id_menu = m.id_menu
    JOIN kategori k ON m.id_kategori = k.id_kategori
    JOIN transaksi t ON td.id_transaksi = t.id_transaksi
    WHERE t.status = 'Selesai'
    GROUP BY td.id_menu, m.foto, m.nama_menu, k.nama_kategori
    ORDER BY total_terjual DESC
    LIMIT 5
");
$stmtTopMenus->execute();
$topMenus = $stmtTopMenus->fetchAll();

// 7. Low Stock Ingredients List
$stmtLowStockList = $pdo->prepare("SELECT * FROM bahan WHERE stok <= 5 ORDER BY stok ASC LIMIT 5");
$stmtLowStockList->execute();
$lowStockItems = $stmtLowStockList->fetchAll();

// 8. 7 Days Sales Trend Data
$dates7Days = [];
$sales7Days = [];
$hasChartData = false;

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $dates7Days[] = date('d M', strtotime($date));

    $stmtChart = $pdo->prepare("SELECT COALESCE(SUM(total), 0) as total FROM transaksi WHERE DATE(tanggal) = :dt AND status = 'Selesai'");
    $stmtChart->execute([':dt' => $date]);
    $val = (float)$stmtChart->fetch()['total'];
    $sales7Days[] = $val;
    if ($val > 0) {
        $hasChartData = true;
    }
}

include_once 'includes/header.php';
?>

<!-- Hero Header Section -->
<div class="hero-page-header d-flex justify-content-between align-items-center">
    <div>
        <h2 class="hero-title"><i class="fa-solid fa-gauge-high text-orange me-2"></i>Dashboard</h2>
        <p class="hero-subtitle">Selamat datang di Sistem Admin Warkop Palugada. Pantau penjualan, stok, dan operasional warkop.</p>
    </div>
    <div>
        <a href="kasir.php" class="btn btn-orange shadow px-4 py-2">
            <i class="fa-solid fa-cash-register me-2"></i> Buka Kasir POS
        </a>
    </div>
</div>

<!-- Statistics Cards Grid -->
<div class="row g-3 mb-4">
    <!-- Card 1: Total Penjualan Hari Ini -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fa-solid fa-rupiah-sign"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Total Penjualan Hari Ini</div>
                <h4 class="stat-value"><?= format_rupiah($totalToday) ?></h4>
                <small class="text-muted"><i class="fa-solid fa-receipt me-1"></i><?= $countToday ?> Transaksi</small>
            </div>
        </div>
    </div>

    <!-- Card 2: Total Transaksi -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fa-solid fa-cart-shopping"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Total Transaksi</div>
                <h4 class="stat-value"><?= number_format($countMonth) ?></h4>
                <small class="text-muted">Status selesai</small>
            </div>
        </div>
    </div>

    <!-- Card 3: Stok Menipis -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon red">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Stok Menipis</div>
                <h4 class="stat-value text-danger"><?= $lowStockCount ?></h4>
                <small class="text-muted">Bahan perlu restok</small>
            </div>
        </div>
    </div>

    <!-- Card 4: Pendapatan Bulanan -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Pendapatan Bulanan</div>
                <h4 class="stat-value"><?= format_rupiah($totalMonth) ?></h4>
                <small class="text-muted">Bulan <?= date('F Y') ?></small>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Chart Column -->
    <div class="col-12 col-lg-8">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5 class="card-title-custom">
                    <i class="fa-solid fa-chart-column text-orange me-2"></i>Grafik Penjualan 7 Hari Terakhir
                </h5>
                <span class="badge badge-custom badge-admin">Update Realtime</span>
            </div>
            <div class="card-body-custom">
                <?php if (!$hasChartData): ?>
                    <div class="text-center text-muted py-5 my-3">
                        <i class="fa-solid fa-chart-line fa-3x mb-3 opacity-25"></i>
                        <p class="fs-6 fw-semibold mb-0">Data penjualan akan muncul setelah transaksi pertama</p>
                    </div>
                <?php else: ?>
                    <canvas id="salesChart" height="260"></canvas>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Transactions Table -->
        <div class="card-custom">
            <div class="card-header-custom">
                <h5 class="card-title-custom">
                    <i class="fa-solid fa-clock-rotate-left text-orange me-2"></i>Transaksi Terbaru
                </h5>
                <a href="transaksi.php" class="btn btn-sm btn-outline-custom">Lihat Semua</a>
            </div>
            <div class="card-body-custom p-0">
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>Kode Trx</th>
                                <th>Waktu</th>
                                <th>Kasir</th>
                                <th>Metode</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentTransactions)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Belum ada transaksi</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentTransactions as $trx): ?>
                                    <tr>
                                        <td class="fw-bold text-orange"><?= sanitize($trx['kode_transaksi']) ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($trx['tanggal'])) ?></td>
                                        <td><?= sanitize($trx['nama_lengkap']) ?></td>
                                        <td>
                                            <span class="badge <?= $trx['metode_pembayaran'] === 'QRIS' ? 'bg-primary' : 'bg-success' ?>">
                                                <?= $trx['metode_pembayaran'] ?>
                                            </span>
                                        </td>
                                        <td class="fw-bold text-white"><?= format_rupiah($trx['total']) ?></td>
                                        <td>
                                            <span class="badge badge-custom <?= $trx['status'] === 'Selesai' ? 'badge-aktif' : 'badge-nonaktif' ?>">
                                                <?= $trx['status'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Side Metrics Column -->
    <div class="col-12 col-lg-4">
        <!-- Top Selling Menu -->
        <div class="card-custom">
            <div class="card-header-custom">
                <h5 class="card-title-custom">
                    <i class="fa-solid fa-fire text-orange me-2"></i>Menu Terlaris
                </h5>
            </div>
            <div class="card-body-custom">
                <?php if (empty($topMenus)): ?>
                    <p class="text-muted text-center py-4 my-2">Belum ada data menu</p>
                <?php else: ?>
                    <div class="list-group list-group-flush bg-transparent">
                        <?php foreach ($topMenus as $index => $item): ?>
                            <div class="list-group-item bg-transparent text-white border-secondary border-opacity-25 px-0 d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="badge bg-orange rounded-circle p-2" style="width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; background: var(--primary-orange);">
                                        <?= $index + 1 ?>
                                    </span>
                                    <div>
                                        <img width="44" height="36" class="rounded" src="<?= sanitize(menu_photo_url($item['foto'])) ?>" onerror="this.onerror=null;this.src='assets/images/logo.png'" alt=""><div class="fw-bold"><?= sanitize($item['nama_menu']) ?></div>
                                        <small class="text-muted"><?= sanitize($item['nama_kategori']) ?></small><progress aria-label="Jumlah porsi relatif" value="<?= $item['total_terjual'] ?>" max="<?= $topMenus[0]['total_terjual'] ?>"></progress>
                                    </div>
                                </div>
                                <span class="badge bg-dark border border-secondary text-orange fw-bold fs-6">
                                    <?= $item['total_terjual'] ?> porsi
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Low Stock Ingredients Warning Widget -->
        <div class="card-custom">
            <div class="card-header-custom">
                <h5 class="card-title-custom text-danger">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>Peringatan Stok Menipis
                </h5>
                <a href="stok_masuk.php" class="btn btn-sm btn-outline-danger">Restok</a>
            </div>
            <div class="card-body-custom">
                <?php if (empty($lowStockItems)): ?>
                    <div class="text-center text-success py-3">
                        <i class="fa-solid fa-circle-check fa-2x mb-2"></i>
                        <p class="mb-0 text-muted">Semua stok bahan baku dalam batas aman!</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush bg-transparent">
                        <?php foreach ($lowStockItems as $bahan): ?>
                            <div class="list-group-item bg-transparent text-white border-secondary border-opacity-25 px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold"><?= sanitize($bahan['nama_bahan']) ?></div>
                                </div>
                                <span class="badge bg-danger text-white fw-bold">
                                    Stok: <?= number_format($bahan['stok']) ?> <?= $bahan['satuan'] ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($hasChartData): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('salesChart').getContext('2d');
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($dates7Days) ?>,
            datasets: [{
                label: 'Penjualan (Rp)',
                data: <?= json_encode($sales7Days) ?>,
                backgroundColor: ['#dc2626','#df3422','#e2411d','#e64a17','#ea580c','#ef6925','#fa8248'],
                borderColor: '#ff5500',
                borderWidth: 2,
                borderRadius: 8,
                hoverBackgroundColor: '#ff5500'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' Total: Rp ' + new Intl.NumberFormat('id-ID').format(context.raw);
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    ticks: { color: '#94a3b8' }
                },
                y: {
                    grid: { color: 'rgba(255, 255, 255, 0.08)' },
                    ticks: {
                        color: '#94a3b8',
                        callback: function(value) { return 'Rp ' + (value / 1000) + 'k'; }
                    }
                }
            }
        }
    });
});
</script>
<?php endif; ?>

<?php include_once 'includes/footer.php'; ?>

<?php
require_once 'koneksi.php';
check_login();

$pageTitle = "Laporan Penjualan";

// Mode selection (harian / bulanan)
$reportMode = sanitize($_GET['mode'] ?? 'harian');
$selectedDate = sanitize($_GET['tanggal'] ?? date('Y-m-d'));
$selectedMonth = sanitize($_GET['bulan'] ?? date('m'));
$selectedYear = sanitize($_GET['tahun'] ?? date('Y'));

if ($reportMode === 'harian') {
    $whereSQL = "WHERE DATE(tanggal) = :dt AND t.status = 'Selesai'";
    $queryParams = [':dt' => $selectedDate];
    $periodLabel = "Tanggal " . date('d F Y', strtotime($selectedDate));
} else {
    $whereSQL = "WHERE MONTH(tanggal) = :m AND YEAR(tanggal) = :y AND t.status = 'Selesai'";
    $queryParams = [':m' => $selectedMonth, ':y' => $selectedYear];
    $dateObj = DateTime::createFromFormat('!m', $selectedMonth);
    $monthName = $dateObj ? $dateObj->format('F') : '';
    $periodLabel = "Bulan " . $monthName . " " . $selectedYear;
}

// 1. Summary Statistics
$stmtSummary = $pdo->prepare("
    SELECT 
        COUNT(id_transaksi) as total_trx,
        COALESCE(SUM(total), 0) as total_pendapatan,
        COALESCE(SUM(CASE WHEN metode_pembayaran = 'Cash' THEN total ELSE 0 END), 0) as total_cash,
        COALESCE(SUM(CASE WHEN metode_pembayaran = 'QRIS' THEN total ELSE 0 END), 0) as total_qris
    FROM transaksi t
    $whereSQL
");
$stmtSummary->execute($queryParams);
$summary = $stmtSummary->fetch();

// 2. Top Products in Period
$stmtTopProducts = $pdo->prepare("
    SELECT m.nama_menu, k.nama_kategori, SUM(td.jumlah) as qty_terjual, SUM(td.subtotal) as total_omset
    FROM transaksi_detail td
    JOIN menu m ON td.id_menu = m.id_menu
    JOIN kategori k ON m.id_kategori = k.id_kategori
    JOIN transaksi t ON td.id_transaksi = t.id_transaksi
    $whereSQL
    GROUP BY td.id_menu
    ORDER BY qty_terjual DESC
    LIMIT 5
");
$stmtTopProducts->execute($queryParams);
$topProducts = $stmtTopProducts->fetchAll();

// 3. Transactions List in Period
$stmtList = $pdo->prepare("
    SELECT t.*, u.nama_lengkap 
    FROM transaksi t
    JOIN users u ON t.id_user = u.id_user
    $whereSQL
    ORDER BY t.tanggal DESC
");
$stmtList->execute($queryParams);
$reportTransactions = $stmtList->fetchAll();

include_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-chart-line text-orange me-2"></i>Laporan Penjualan</h3>
        <p class="text-muted mb-0">Laporan harian &amp; bulanan, rekapitulasi pembayaran cash/QRIS, dan ekspor Excel.</p>
    </div>
    <div>
        <button type="button" class="btn btn-outline-custom" onclick="window.print()">Cetak laporan</button> <a href="export.php?mode=<?= $reportMode ?>&tanggal=<?= $selectedDate ?>&bulan=<?= $selectedMonth ?>&tahun=<?= $selectedYear ?>" class="btn btn-success shadow-sm fw-bold">
            <i class="fa-solid fa-file-excel me-2"></i> Export Excel
        </a>
    </div>
</div>

<!-- Report Mode Filter Bar -->
<div class="card-custom mb-4">
    <div class="card-body-custom py-3">
        <form action="laporan.php" method="GET" class="row g-3 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label text-muted small fw-bold">JENIS LAPORAN</label>
                <select name="mode" class="form-select form-select-custom" onchange="this.form.submit()">
                    <option value="harian" <?= $reportMode === 'harian' ? 'selected' : '' ?>>Laporan Harian</option>
                    <option value="bulanan" <?= $reportMode === 'bulanan' ? 'selected' : '' ?>>Laporan Bulanan</option>
                </select>
            </div>

            <?php if ($reportMode === 'harian'): ?>
                <div class="col-12 col-md-4">
                    <label class="form-label text-muted small fw-bold">PILIH TANGGAL</label>
                    <input type="date" name="tanggal" class="form-control form-control-custom" value="<?= $selectedDate ?>" onchange="this.form.submit()">
                </div>
            <?php else: ?>
                <div class="col-12 col-md-3">
                    <label class="form-label text-muted small fw-bold">PILIH BULAN</label>
                    <select name="bulan" class="form-select form-select-custom" onchange="this.form.submit()">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <?php $mStr = str_pad($m, 2, '0', STR_PAD_LEFT); ?>
                            <option value="<?= $mStr ?>" <?= $selectedMonth == $mStr ? 'selected' : '' ?>>
                                <?= date('F', mktime(0, 0, 0, $m, 10)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label text-muted small fw-bold">PILIH TAHUN</label>
                    <select name="tahun" class="form-select form-select-custom" onchange="this.form.submit()">
                        <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                            <option value="<?= $y ?>" <?= $selectedYear == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-12 col-md-2">
                <button type="submit" class="btn btn-orange w-100"><i class="fa-solid fa-sync me-1"></i> Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<!-- Period Summary KPIs -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon orange"><i class="fa-solid fa-wallet"></i></div>
            <div class="stat-info">
                <div class="stat-label">Total Omset</div>
                <h4 class="stat-value text-orange"><?= format_rupiah($summary['total_pendapatan']) ?></h4>
                <small class="text-muted"><?= $periodLabel ?></small>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fa-solid fa-receipt"></i></div>
            <div class="stat-info">
                <div class="stat-label">Jumlah Transaksi</div>
                <h4 class="stat-value"><?= number_format($summary['total_trx']) ?> <small class="fs-6 text-muted">Trx</small></h4>
                <small class="text-muted">Status Selesai</small>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon green"><i class="fa-solid fa-money-bill-wave"></i></div>
            <div class="stat-info">
                <div class="stat-label">Pembayaran CASH</div>
                <h4 class="stat-value text-success"><?= format_rupiah($summary['total_cash']) ?></h4>
                <small class="text-muted">Tunai Kasir</small>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fa-solid fa-qrcode"></i></div>
            <div class="stat-info">
                <div class="stat-label">Pembayaran QRIS</div>
                <h4 class="stat-value text-primary"><?= format_rupiah($summary['total_qris']) ?></h4>
                <small class="text-muted">Digital QRIS</small>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Main Report Table -->
    <div class="col-12 col-lg-8">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5 class="card-title-custom">Rekapitulasi Transaksi (<?= $periodLabel ?>)</h5>
                <span class="badge badge-custom badge-admin"><?= count($reportTransactions) ?> Trx</span>
            </div>
            <div class="card-body-custom p-0">
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Invoice</th>
                                <th>Tanggal &amp; Jam</th>
                                <th>Kasir</th>
                                <th>Metode</th>
                                <th class="text-end">Total Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($reportTransactions)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5 my-2">No transaction data available</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reportTransactions as $idx => $t): ?>
                                    <tr>
                                        <td><?= $idx + 1 ?></td>
                                        <td class="fw-bold text-orange"><?= sanitize($t['kode_transaksi']) ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($t['tanggal'])) ?></td>
                                        <td><?= sanitize($t['nama_lengkap']) ?></td>
                                        <td>
                                            <span class="badge <?= $t['metode_pembayaran'] === 'QRIS' ? 'bg-primary' : 'bg-success' ?>">
                                                <?= $t['metode_pembayaran'] ?>
                                            </span>
                                        </td>
                                        <td class="text-end fw-bold text-white"><?= format_rupiah($t['total']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Selling Menu Widget -->
    <div class="col-12 col-lg-4">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5 class="card-title-custom"><i class="fa-solid fa-crown text-orange me-2"></i>Menu Terlaris Periode Ini</h5>
            </div>
            <div class="card-body-custom">
                <?php if (empty($topProducts)): ?>
                    <p class="text-muted text-center py-4 my-2">Belum ada data menu</p>
                <?php else: ?>
                    <div class="list-group list-group-flush bg-transparent">
                        <?php foreach ($topProducts as $idx => $p): ?>
                            <div class="list-group-item bg-transparent text-white border-secondary border-opacity-25 px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold"><?= sanitize($p['nama_menu']) ?></div>
                                    <small class="text-muted"><?= sanitize($p['nama_kategori']) ?></small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-orange text-white fw-bold d-block mb-1">
                                        <?= $p['qty_terjual'] ?> porsi
                                    </span>
                                    <small class="text-orange fw-bold"><?= format_rupiah($p['total_omset']) ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>

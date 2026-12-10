<?php
require_once 'koneksi.php';
check_login();

$pageTitle = "Riwayat Transaksi";

// Void Transaction Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'batal_transaksi') {
    $id_transaksi = (int)($_POST['id_transaksi'] ?? 0);
    
    if ($id_transaksi > 0) {
        $stmt = $pdo->prepare("UPDATE transaksi SET status = 'Batal' WHERE id_transaksi = :id");
        $stmt->execute([':id' => $id_transaksi]);
        set_flash_message('success', 'Status transaksi berhasil diubah menjadi Batal.');
    }
    header("Location: transaksi.php");
    exit();
}

// Filters
$startDate = sanitize($_GET['start_date'] ?? date('Y-m-01'));
$endDate = sanitize($_GET['end_date'] ?? date('Y-m-d'));
$method = sanitize($_GET['method'] ?? '');
$search = sanitize($_GET['search'] ?? '');

$whereClause = "WHERE 1=1";
$params = [];

if (!empty($_GET['start_date']) && !empty($_GET['end_date'])) {
    $whereClause .= " AND DATE(t.tanggal) BETWEEN :start AND :end";
    $params[':start'] = $startDate;
    $params[':end'] = $endDate;
}

if (!empty($method)) {
    $whereClause .= " AND t.metode_pembayaran = :method";
    $params[':method'] = $method;
}

if (!empty($search)) {
    $whereClause .= " AND (t.kode_transaksi LIKE :search OR u.nama_lengkap LIKE :cashier_search)";
    $params[':search'] = '%' . $search . '%';
    $params[':cashier_search'] = $params[':search'];
}

$sql = "
    SELECT t.*, u.nama_lengkap 
    FROM transaksi t 
    JOIN users u ON t.id_user = u.id_user 
    $whereClause 
    ORDER BY t.tanggal DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

include_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-receipt text-orange me-2"></i>Riwayat Transaksi</h3>
        <p class="text-muted mb-0">Daftar histori transaksi penjualan, rincian produk, dan cetak ulang struk.</p>
    </div>
    <a href="kasir.php" class="btn btn-orange shadow-sm">
        <i class="fa-solid fa-cart-plus me-2"></i> Transaksi Baru
    </a>
</div>

<!-- Search & Date Filter Card -->
<div class="row g-3 mb-4"><div class="col-6"><div class="stat-card"><div><div class="stat-label">Transaksi ditampilkan</div><strong class="stat-value"><?= count($transactions) ?></strong></div></div></div><div class="col-6"><div class="stat-card"><div><div class="stat-label">Transaksi batal</div><strong class="stat-value"><?= count(array_filter($transactions, function($t){return $t['status']==='Batal';})) ?></strong></div></div></div></div><div class="card-custom mb-4">
    <div class="card-body-custom py-3">
        <form action="transaksi.php" method="GET" class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label text-muted small fw-bold">TANGGAL MULAI</label>
                <input type="date" name="start_date" class="form-control form-control-custom" value="<?= sanitize($startDate) ?>">
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label text-muted small fw-bold">TANGGAL AKHIR</label>
                <input type="date" name="end_date" class="form-control form-control-custom" value="<?= sanitize($endDate) ?>">
            </div>
            <div class="col-12 col-sm-6 col-md-2">
                <label class="form-label text-muted small fw-bold">METODE PEMBAYARAN</label>
                <select name="method" class="form-select form-select-custom">
                    <option value="">-- Semua --</option>
                    <option value="Cash" <?= $method === 'Cash' ? 'selected' : '' ?>>Cash</option>
                    <option value="QRIS" <?= $method === 'QRIS' ? 'selected' : '' ?>>QRIS</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label text-muted small fw-bold">CARI INVOICE / KASIR</label>
                <input type="text" name="search" class="form-control form-control-custom" placeholder="Invoice TRX / Nama..." value="<?= sanitize($search) ?>">
            </div>
            <div class="col-12 col-md-1">
                <button type="submit" class="btn btn-orange w-100" title="Filter Data"><i class="fa-solid fa-filter"></i></button>
            </div>
        </form>
    </div>
</div>

<div class="card-custom">
    <div class="card-header-custom">
        <h5 class="card-title-custom">Tabel Riwayat Transaksi</h5>
        <span class="badge badge-custom badge-admin"><?= count($transactions) ?> Data</span>
    </div>
    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th width="50">No</th>
                        <th>Tanggal</th>
                        <th>Invoice</th>
                        <th>Produk</th>
                        <th>Total</th>
                        <th>Metode Pembayaran</th>
                        <th>Status</th>
                        <th width="150" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5 my-2">Belum ada transaksi</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $index => $trx): ?>
                            <?php
                            $stmtItemSummary = $pdo->prepare("
                                SELECT td.jumlah, m.nama_menu 
                                FROM transaksi_detail td 
                                JOIN menu m ON td.id_menu = m.id_menu 
                                WHERE td.id_transaksi = :id
                            ");
                            $stmtItemSummary->execute([':id' => $trx['id_transaksi']]);
                            $itemList = $stmtItemSummary->fetchAll();

                            $produkStrList = [];
                            foreach ($itemList as $it) {
                                $produkStrList[] = sanitize($it['nama_menu']) . ' (' . $it['jumlah'] . 'x)';
                            }
                            $produkStr = implode(', ', $produkStrList);
                            ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($trx['tanggal'])) ?></td>
                                <td class="fw-bold text-orange"><?= sanitize($trx['kode_transaksi']) ?></td>
                                <td class="small text-white" style="max-width: 250px; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                                    <?= $produkStr ?: '-' ?>
                                </td>
                                <td class="fw-bold text-white"><?= format_rupiah($trx['total']) ?></td>
                                <td>
                                    <span class="badge <?= $trx['metode_pembayaran'] === 'QRIS' ? 'bg-primary' : 'bg-success' ?>">
                                        <?= $trx['metode_pembayaran'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($trx['status'] === 'Selesai'): ?>
                                        <span class="badge badge-custom badge-aktif">Selesai</span>
                                    <?php else: ?>
                                        <span class="badge badge-custom badge-nonaktif">Batal</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-info me-1" 
                                            title="Lihat Detail"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalDetailTrx<?= $trx['id_transaksi'] ?>">
                                        <i class="fa-solid fa-eye"></i> Detail
                                    </button>
                                    <a href="kasir.php?print_trx=<?= $trx['id_transaksi'] ?>" class="btn btn-sm btn-outline-warning" title="Re-print Struk POS">
                                        <i class="fa-solid fa-print"></i>
                                    </a>
                                </td>
                            </tr>

                            <!-- Modal Detail Transaksi -->
                            <?php
                            $stmtItem = $pdo->prepare("SELECT td.*, m.nama_menu FROM transaksi_detail td JOIN menu m ON td.id_menu = m.id_menu WHERE td.id_transaksi = :id");
                            $stmtItem->execute([':id' => $trx['id_transaksi']]);
                            $details = $stmtItem->fetchAll();
                            ?>
                            <div class="modal fade" id="modalDetailTrx<?= $trx['id_transaksi'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
                                        <div class="modal-header border-secondary">
                                            <h5 class="modal-title fw-bold">
                                                <i class="fa-solid fa-receipt text-orange me-2"></i>Invoice: <span class="text-orange"><?= sanitize($trx['kode_transaksi']) ?></span>
                                            </h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row mb-3">
                                                <div class="col-6">
                                                    <small class="text-muted d-block">Tanggal Transaksi:</small>
                                                    <span class="fw-bold text-white"><?= date('d/m/Y H:i:s', strtotime($trx['tanggal'])) ?></span>
                                                </div>
                                                <div class="col-6 text-end">
                                                    <small class="text-muted d-block">Kasir Bertugas:</small>
                                                    <span class="fw-bold text-white"><?= sanitize($trx['nama_lengkap']) ?></span>
                                                </div>
                                            </div>

                                            <div class="table-responsive mb-3">
                                                <table class="table table-custom">
                                                    <thead>
                                                        <tr>
                                                            <th>Menu Produk</th>
                                                            <th>Harga</th>
                                                            <th>Qty</th>
                                                            <th class="text-end">Subtotal</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($details as $d): ?>
                                                            <tr>
                                                                <td class="fw-bold text-white"><?= sanitize($d['nama_menu']) ?></td>
                                                                <td><?= format_rupiah($d['harga']) ?></td>
                                                                <td><?= $d['jumlah'] ?></td>
                                                                <td class="text-end fw-bold text-orange"><?= format_rupiah($d['subtotal']) ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>

                                            <div class="row p-3 bg-dark rounded border border-secondary">
                                                <div class="col-6">
                                                    <small class="text-muted d-block">Metode Pembayaran:</small>
                                                    <span class="fw-bold text-white"><?= $trx['metode_pembayaran'] ?></span>
                                                    <?php if (!empty($trx['catatan'])): ?>
                                                        <div class="mt-2 text-warning small">
                                                            <i class="fa-solid fa-note-sticky me-1"></i> Catatan: <?= sanitize($trx['catatan']) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="col-6 text-end">
                                                    <div class="mb-1 text-muted">Total: <strong class="text-white"><?= format_rupiah($trx['total']) ?></strong></div>
                                                    <div class="mb-1 text-muted">Bayar: <strong class="text-white"><?= format_rupiah($trx['bayar']) ?></strong></div>
                                                    <div class="text-muted">Kembali: <strong class="text-success"><?= format_rupiah($trx['kembalian']) ?></strong></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-secondary justify-content-between">
                                            <div>
                                                <?php if ($trx['status'] === 'Selesai'): ?>
                                                    <form action="transaksi.php" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan transaksi ini?');">
                                                        <input type="hidden" name="action" value="batal_transaksi">
                                                        <input type="hidden" name="id_transaksi" value="<?= $trx['id_transaksi'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            <i class="fa-solid fa-ban me-1"></i> Batalkan Transaksi
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <a href="kasir.php?print_trx=<?= $trx['id_transaksi'] ?>" class="btn btn-orange">
                                                    <i class="fa-solid fa-print me-2"></i> Cetak Struk POS
                                                </a>
                                                <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Tutup</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>

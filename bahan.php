<?php
require_once 'koneksi.php';
check_login();

$pageTitle = "Data Bahan Baku";

// Handle Actions (ADD, EDIT, DELETE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $nama_bahan = sanitize($_POST['nama_bahan'] ?? '');
        $satuan = sanitize($_POST['satuan'] ?? 'pcs');
        $stok = (float)($_POST['stok'] ?? 0);
        $harga_beli = (float)($_POST['harga_beli'] ?? 0);

        if (empty($nama_bahan)) {
            set_flash_message('danger', 'Nama Bahan Baku wajib diisi.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO bahan (nama_bahan, satuan, stok, harga_beli) VALUES (:n, :s, :st, :hb)");
            $stmt->execute([':n' => $nama_bahan, ':s' => $satuan, ':st' => $stok, ':hb' => $harga_beli]);
            set_flash_message('success', 'Bahan baku baru berhasil ditambahkan.');
        }
        header("Location: bahan.php");
        exit();

    } elseif ($action === 'edit') {
        $id_bahan = (int)($_POST['id_bahan'] ?? 0);
        $nama_bahan = sanitize($_POST['nama_bahan'] ?? '');
        $satuan = sanitize($_POST['satuan'] ?? 'pcs');
        $stok = (float)($_POST['stok'] ?? 0);
        $harga_beli = (float)($_POST['harga_beli'] ?? 0);

        $stmt = $pdo->prepare("UPDATE bahan SET nama_bahan = :n, satuan = :s, stok = :st, harga_beli = :hb WHERE id_bahan = :id");
        $stmt->execute([':n' => $nama_bahan, ':s' => $satuan, ':st' => $stok, ':hb' => $harga_beli, ':id' => $id_bahan]);
        set_flash_message('success', 'Data bahan baku berhasil diperbarui.');
        header("Location: bahan.php");
        exit();

    } elseif ($action === 'delete') {
        $id_bahan = (int)($_POST['id_bahan'] ?? 0);

        // Check if ingredient is linked in resep_menu
        $chk = $pdo->prepare("SELECT COUNT(*) as count FROM resep_menu WHERE id_bahan = :id");
        $chk->execute([':id' => $id_bahan]);
        if ($chk->fetch()['count'] > 0) {
            set_flash_message('danger', 'Bahan baku ini terhubung dengan resep menu. Hapus dari resep terlebih dahulu.');
        } else {
            $stmt = $pdo->prepare("DELETE FROM bahan WHERE id_bahan = :id");
            $stmt->execute([':id' => $id_bahan]);
            set_flash_message('success', 'Bahan baku berhasil dihapus.');
        }
        header("Location: bahan.php");
        exit();
    }
}

// Fetch all ingredients
$stmtBahan = $pdo->prepare("SELECT * FROM bahan ORDER BY nama_bahan ASC");
$stmtBahan->execute();
$bahanList = $stmtBahan->fetchAll();

// Counts for Summary Cards
$totalBahanCount = count($bahanList);
$lowStockCount = 0;
foreach ($bahanList as $b) {
    if ($b['stok'] <= 5) $lowStockCount++;
}

include_once 'includes/header.php';
?>

<!-- Hero Header Section -->
<div class="hero-page-header d-flex justify-content-between align-items-center">
    <div>
        <h2 class="hero-title"><i class="fa-solid fa-boxes-packing text-orange me-2"></i>DATA BAHAN BAKU</h2>
        <p class="hero-subtitle">Kelola persediaan bahan baku Warkop Palugada.</p>
    </div>
    <button class="btn btn-orange shadow" data-bs-toggle="modal" data-bs-target="#modalAddBahan">
        <i class="fa-solid fa-plus me-2"></i> Tambah Bahan Baku
    </button>
</div>

<!-- Summary Statistic Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
        <div class="stat-card">
            <div class="stat-icon orange"><i class="fa-solid fa-boxes-stacked"></i></div>
            <div class="stat-info">
                <div class="stat-label">Total Bahan</div>
                <h4 class="stat-value"><?= number_format($totalBahanCount) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6">
        <div class="stat-card">
            <div class="stat-icon red"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <div class="stat-info">
                <div class="stat-label">Stok Menipis</div>
                <h4 class="stat-value text-danger"><?= number_format($lowStockCount) ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Inventory Cards Display -->
<?php if (empty($bahanList)): ?>
    <div class="card-custom text-center py-5">
        <div class="card-body-custom">
            <i class="fa-solid fa-boxes-packing fa-3x mb-3 opacity-25 text-muted"></i>
            <h5 class="fw-bold text-white mb-1">Belum ada data</h5>
            <p class="text-muted small mb-3">Silakan tambahkan persediaan bahan baku pertama Anda.</p>
            <button class="btn btn-sm btn-orange" data-bs-toggle="modal" data-bs-target="#modalAddBahan">
                <i class="fa-solid fa-plus me-1"></i> Tambah Bahan Baku
            </button>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($bahanList as $b): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="inventory-card">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="category-card-icon mb-0">
                                <i class="fa-solid fa-box-open"></i>
                            </div>
                            <span class="badge bg-dark border border-secondary text-white fw-bold fs-6">
                                <?= number_format($b['stok'], 2) ?> <?= sanitize($b['satuan']) ?>
                            </span>
                        </div>
                        <h5 class="fw-bold text-white mb-2"><?= sanitize($b['nama_bahan']) ?></h5>
                        <div class="text-orange fw-bold fs-6 mb-3">
                            Harga Beli: <?= format_rupiah($b['harga_beli']) ?>
                        </div>
                    </div>
                    <div class="pt-3 border-top border-secondary border-opacity-25 d-flex justify-content-end gap-2">
                        <button class="btn btn-sm btn-outline-custom" 
                                data-bs-toggle="modal" 
                                data-bs-target="#modalEditBahan<?= $b['id_bahan'] ?>">
                            <i class="fa-solid fa-pen-to-square text-warning me-1"></i> Edit
                        </button>
                        <form action="bahan.php" method="POST" class="d-inline" onsubmit="return confirm('Hapus bahan baku ini?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id_bahan" value="<?= $b['id_bahan'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-custom text-danger">
                                <i class="fa-solid fa-trash-can me-1"></i> Hapus
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Modal Edit Bahan -->
            <div class="modal fade" id="modalEditBahan<?= $b['id_bahan'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
                        <div class="modal-header border-secondary">
                            <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-orange me-2"></i>Edit Bahan Baku</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form action="bahan.php" method="POST">
                            <div class="modal-body">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id_bahan" value="<?= $b['id_bahan'] ?>">

                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">NAMA BAHAN</label>
                                    <input type="text" name="nama_bahan" class="form-control form-control-custom" value="<?= sanitize($b['nama_bahan']) ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">SATUAN</label>
                                    <input type="text" name="satuan" class="form-control form-control-custom" value="<?= sanitize($b['satuan']) ?>" placeholder="e.g. Kg, Gram, ml, Pcs" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">JUMLAH STOK</label>
                                    <input type="number" step="0.01" name="stok" class="form-control form-control-custom" value="<?= $b['stok'] ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">HARGA BELI (RP)</label>
                                    <input type="number" step="0.01" name="harga_beli" class="form-control form-control-custom" value="<?= $b['harga_beli'] ?>" required>
                                </div>
                            </div>
                            <div class="modal-footer border-secondary">
                                <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-orange">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal Add Bahan -->
<div class="modal fade" id="modalAddBahan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus text-orange me-2"></i>Tambah Bahan Baku</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="bahan.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">NAMA BAHAN</label>
                        <input type="text" name="nama_bahan" class="form-control form-control-custom" placeholder="e.g. Bijian Kopi Robusta" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">SATUAN</label>
                        <input type="text" name="satuan" class="form-control form-control-custom" placeholder="e.g. Kg, Gram, ml, Pcs" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">JUMLAH STOK</label>
                        <input type="number" step="0.01" name="stok" class="form-control form-control-custom" placeholder="e.g. 2" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">HARGA BELI (RP)</label>
                        <input type="number" step="0.01" name="harga_beli" class="form-control form-control-custom" placeholder="e.g. 50000" required>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-orange">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>

<?php
require_once 'koneksi.php';
check_login();

$pageTitle = "Stok Masuk";

// Handle Actions (ADD, DELETE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $id_bahan = (int)($_POST['id_bahan'] ?? 0);
        $jumlah = (float)($_POST['jumlah'] ?? 0);
        $keterangan = sanitize($_POST['keterangan'] ?? '');

        if ($id_bahan > 0 && $jumlah > 0) {
            try {
                $pdo->beginTransaction();

                // 1. Insert Stok Masuk
                $stmt = $pdo->prepare("INSERT INTO stok_masuk (id_bahan, jumlah, tanggal, keterangan) VALUES (:b, :j, NOW(), :k)");
                $stmt->execute([':b' => $id_bahan, ':j' => $jumlah, ':k' => $keterangan]);

                // 2. Increment Raw Material Stock
                $stmtUpdate = $pdo->prepare("UPDATE bahan SET stok = stok + :j WHERE id_bahan = :b");
                $stmtUpdate->execute([':j' => $jumlah, ':b' => $id_bahan]);

                $pdo->commit();
                set_flash_message('success', 'Stok masuk berhasil dicatat.');

            } catch (Exception $e) {
                $pdo->rollBack();
                set_flash_message('danger', 'Gagal mencatat stok masuk: ' . $e->getMessage());
            }
        } else {
            set_flash_message('danger', 'Bahan baku dan jumlah wajib diisi dengan benar.');
        }
        header("Location: stok_masuk.php");
        exit();

    } elseif ($action === 'delete') {
        $id_stok_masuk = (int)($_POST['id_stok_masuk'] ?? 0);
        
        if ($id_stok_masuk > 0) {
            try {
                $pdo->beginTransaction();

                // Fetch entry details before delete
                $stmtGet = $pdo->prepare("SELECT id_bahan, jumlah FROM stok_masuk WHERE id_stok_masuk = :id");
                $stmtGet->execute([':id' => $id_stok_masuk]);
                $entry = $stmtGet->fetch();

                if ($entry) {
                    // Revert Stock Increment
                    $stmtRevert = $pdo->prepare("UPDATE bahan SET stok = GREATEST(0, stok - :j) WHERE id_bahan = :b");
                    $stmtRevert->execute([':j' => $entry['jumlah'], ':b' => $entry['id_bahan']]);

                    // Delete record
                    $stmtDel = $pdo->prepare("DELETE FROM stok_masuk WHERE id_stok_masuk = :id");
                    $stmtDel->execute([':id' => $id_stok_masuk]);
                }

                $pdo->commit();
                set_flash_message('success', 'Data stok masuk telah dihapus.');

            } catch (Exception $e) {
                $pdo->rollBack();
                set_flash_message('danger', 'Gagal menghapus stok masuk: ' . $e->getMessage());
            }
        }
        header("Location: stok_masuk.php");
        exit();
    }
}

// Fetch Raw Materials
$rawMaterials = $pdo->query("SELECT * FROM bahan ORDER BY nama_bahan ASC")->fetchAll();

// Fetch Stock In Logs
$stmtLogs = $pdo->prepare("
    SELECT sm.*, b.nama_bahan, b.satuan 
    FROM stok_masuk sm 
    JOIN bahan b ON sm.id_bahan = b.id_bahan 
    ORDER BY sm.tanggal DESC
");
$stmtLogs->execute();
$logs = $stmtLogs->fetchAll();

include_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-arrow-down-left-and-arrow-up-right-to-center text-success me-2"></i>Stok Masuk</h3>
        <p class="text-muted mb-0">Pencatatan persediaan bahan baku masuk dari supplier.</p>
    </div>
    <button class="btn btn-orange shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAddStokMasuk">
        <i class="fa-solid fa-plus me-2"></i> Tambah Stok Masuk
    </button>
</div>

<div class="row g-3 mb-4"><div class="col-6"><div class="stat-card"><div><div class="stat-label">Catatan penerimaan</div><strong class="stat-value"><?= count($logs) ?></strong></div></div></div><div class="col-6"><div class="stat-card"><div><div class="stat-label">Bahan yang diterima</div><strong class="stat-value"><?= count(array_unique(array_column($logs,'id_bahan'))) ?></strong></div></div></div></div><div class="card-custom">
    <div class="card-header-custom">
        <h5 class="card-title-custom">Riwayat Stok Masuk</h5>
        <span class="badge badge-custom badge-aktif"><?= count($logs) ?> Transaksi</span>
    </div>
    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th width="60">No</th>
                        <th>Tanggal</th>
                        <th>Bahan</th>
                        <th>Jumlah</th>
                        <th>Supplier / Keterangan</th>
                        <th width="100" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5 my-2">Belum ada riwayat stok masuk</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $index => $l): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($l['tanggal'])) ?></td>
                                <td class="fw-bold text-white"><?= sanitize($l['nama_bahan']) ?></td>
                                <td>
                                    <span class="badge bg-success text-white fw-bold fs-6">
                                        +<?= number_format($l['jumlah'], 2) ?> <?= sanitize($l['satuan']) ?>
                                    </span>
                                </td>
                                <td class="text-muted"><?= sanitize($l['keterangan'] ?: '-') ?></td>
                                <td class="text-center">
                                    <form action="stok_masuk.php" method="POST" class="d-inline" onsubmit="return confirm('Hapus log stok masuk ini? Penambahan stok akan dikembalikan.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_stok_masuk" value="<?= $l['id_stok_masuk'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-custom">
                                            <i class="fa-solid fa-trash-can text-danger"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Add Stok Masuk -->
<div class="modal fade" id="modalAddStokMasuk" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus text-success me-2"></i>Input Stok Masuk</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="stok_masuk.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">BAHAN BAKU</label>
                        <select name="id_bahan" class="form-select form-select-custom" required>
                            <option value="">-- Pilih Bahan --</option>
                            <?php foreach ($rawMaterials as $bhn): ?>
                                <option value="<?= $bhn['id_bahan'] ?>">
                                    <?= sanitize($bhn['nama_bahan']) ?> (Stok: <?= number_format($bhn['stok'], 2) ?> <?= $bhn['satuan'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">JUMLAH</label>
                        <input type="number" step="0.01" name="jumlah" class="form-control form-control-custom" placeholder="e.g. 50" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">SUPPLIER / KETERANGAN</label>
                        <textarea name="keterangan" class="form-control form-control-custom" rows="2" placeholder="e.g. Supplier Kopi Induk / Toko Bahan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-orange">Simpan Stok Masuk</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>

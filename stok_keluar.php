<?php
require_once 'koneksi.php';
check_login();

$pageTitle = "Stok Keluar";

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

                // 1. Insert Stok Keluar
                $stmt = $pdo->prepare("INSERT INTO stok_keluar (id_bahan, jumlah, tanggal, keterangan) VALUES (:b, :j, NOW(), :k)");
                $stmt->execute([':b' => $id_bahan, ':j' => $jumlah, ':k' => $keterangan]);

                // 2. Decrement Raw Material Stock
                $stmtUpdate = $pdo->prepare("UPDATE bahan SET stok = GREATEST(0, stok - :j) WHERE id_bahan = :b");
                $stmtUpdate->execute([':j' => $jumlah, ':b' => $id_bahan]);

                $pdo->commit();
                set_flash_message('success', 'Stok keluar berhasil dicatat.');

            } catch (Exception $e) {
                $pdo->rollBack();
                set_flash_message('danger', 'Gagal mencatat stok keluar: ' . $e->getMessage());
            }
        } else {
            set_flash_message('danger', 'Bahan baku dan jumlah pengeluaran wajib diisi.');
        }
        header("Location: stok_keluar.php");
        exit();

    } elseif ($action === 'delete') {
        $id_stok_keluar = (int)($_POST['id_stok_keluar'] ?? 0);

        if ($id_stok_keluar > 0) {
            try {
                $pdo->beginTransaction();

                $stmtGet = $pdo->prepare("SELECT id_bahan, jumlah FROM stok_keluar WHERE id_stok_keluar = :id");
                $stmtGet->execute([':id' => $id_stok_keluar]);
                $entry = $stmtGet->fetch();

                if ($entry) {
                    // Revert Stock Reduction (Add back)
                    $stmtRevert = $pdo->prepare("UPDATE bahan SET stok = stok + :j WHERE id_bahan = :b");
                    $stmtRevert->execute([':j' => $entry['jumlah'], ':b' => $entry['id_bahan']]);

                    // Delete record
                    $stmtDel = $pdo->prepare("DELETE FROM stok_keluar WHERE id_stok_keluar = :id");
                    $stmtDel->execute([':id' => $id_stok_keluar]);
                }

                $pdo->commit();
                set_flash_message('success', 'Data stok keluar dihapus dan stok bahan baku dikembalikan.');

            } catch (Exception $e) {
                $pdo->rollBack();
                set_flash_message('danger', 'Gagal menghapus stok keluar: ' . $e->getMessage());
            }
        }
        header("Location: stok_keluar.php");
        exit();
    }
}

// Fetch Raw Materials
$rawMaterials = $pdo->query("SELECT * FROM bahan ORDER BY nama_bahan ASC")->fetchAll();

// Fetch Stock Out Logs
$stmtLogs = $pdo->prepare("
    SELECT sk.*, b.nama_bahan, b.satuan 
    FROM stok_keluar sk 
    JOIN bahan b ON sk.id_bahan = b.id_bahan 
    ORDER BY sk.tanggal DESC
");
$stmtLogs->execute();
$logs = $stmtLogs->fetchAll();

include_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-truck-ramp-box text-danger me-2"></i>Stok Keluar</h3>
        <p class="text-muted mb-0">Pencatatan pengeluaran persediaan bahan baku (rusak, kadaluarsa, spillage, sampel).</p>
    </div>
    <button class="btn btn-orange shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAddStokKeluar">
        <i class="fa-solid fa-minus me-2"></i> Catat Stok Keluar
    </button>
</div>

<div class="row g-3 mb-4"><div class="col-6"><div class="stat-card"><div><div class="stat-label">Catatan pengeluaran</div><strong class="stat-value"><?= count($logs) ?></strong></div></div></div><div class="col-6"><div class="stat-card"><div><div class="stat-label">Bahan yang keluar</div><strong class="stat-value"><?= count(array_unique(array_column($logs,'id_bahan'))) ?></strong></div></div></div></div><div class="card-custom">
    <div class="card-header-custom">
        <h5 class="card-title-custom">Riwayat Stok Keluar</h5>
        <span class="badge badge-custom badge-nonaktif"><?= count($logs) ?> Catatan</span>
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
                        <th>Alasan</th>
                        <th width="100" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5 my-2">Belum ada riwayat stok keluar</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $index => $l): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($l['tanggal'])) ?></td>
                                <td class="fw-bold text-white"><?= sanitize($l['nama_bahan']) ?></td>
                                <td>
                                    <span class="badge bg-danger text-white fw-bold fs-6">
                                        -<?= number_format($l['jumlah'], 2) ?> <?= sanitize($l['satuan']) ?>
                                    </span>
                                </td>
                                <td class="text-muted"><?= sanitize($l['keterangan'] ?: '-') ?></td>
                                <td class="text-center">
                                    <form action="stok_keluar.php" method="POST" class="d-inline" onsubmit="return confirm('Hapus log pengeluaran stok ini? Stok akan dikembalikan.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_stok_keluar" value="<?= $l['id_stok_keluar'] ?>">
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

<!-- Modal Add Stok Keluar -->
<div class="modal fade" id="modalAddStokKeluar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-minus text-danger me-2"></i>Input Stok Keluar</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="stok_keluar.php" method="POST">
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
                        <label class="form-label text-muted small fw-bold">JUMLAH PENGELUARAN</label>
                        <input type="number" step="0.01" name="jumlah" class="form-control form-control-custom" placeholder="e.g. 5" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">ALASAN PENGELUARAN</label>
                        <textarea name="keterangan" class="form-control form-control-custom" rows="2" placeholder="e.g. Kadaluarsa / Kemasan Bocor..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Simpan Stok Keluar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>

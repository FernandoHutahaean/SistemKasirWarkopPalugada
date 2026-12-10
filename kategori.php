<?php
require_once 'koneksi.php';
check_login();

$pageTitle = "Data Kategori";

// Handle Actions (ADD, EDIT, DELETE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $nama_kategori = sanitize($_POST['nama_kategori'] ?? '');
        $icon = sanitize($_POST['icon'] ?? 'fa-coffee');
        $deskripsi = sanitize($_POST['deskripsi'] ?? '');

        if (empty($nama_kategori)) {
            set_flash_message('danger', 'Nama Kategori wajib diisi.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO kategori (nama_kategori, icon, deskripsi) VALUES (:n, :i, :d)");
            $stmt->execute([':n' => $nama_kategori, ':i' => $icon, ':d' => $deskripsi]);
            set_flash_message('success', 'Kategori baru berhasil ditambahkan.');
        }
        header("Location: kategori.php");
        exit();

    } elseif ($action === 'edit') {
        $id_kategori = (int)($_POST['id_kategori'] ?? 0);
        $nama_kategori = sanitize($_POST['nama_kategori'] ?? '');
        $icon = sanitize($_POST['icon'] ?? 'fa-coffee');
        $deskripsi = sanitize($_POST['deskripsi'] ?? '');

        $stmt = $pdo->prepare("UPDATE kategori SET nama_kategori = :n, icon = :i, deskripsi = :d WHERE id_kategori = :id");
        $stmt->execute([':n' => $nama_kategori, ':i' => $icon, ':d' => $deskripsi, ':id' => $id_kategori]);
        set_flash_message('success', 'Data kategori berhasil diperbarui.');
        header("Location: kategori.php");
        exit();

    } elseif ($action === 'delete') {
        $id_kategori = (int)($_POST['id_kategori'] ?? 0);
        
        // Check if category is referenced in menu
        $chk = $pdo->prepare("SELECT COUNT(*) as count FROM menu WHERE id_kategori = :id");
        $chk->execute([':id' => $id_kategori]);
        if ($chk->fetch()['count'] > 0) {
            set_flash_message('danger', 'Kategori ini tidak dapat dihapus karena memiliki item menu terhubung.');
        } else {
            $stmt = $pdo->prepare("DELETE FROM kategori WHERE id_kategori = :id");
            $stmt->execute([':id' => $id_kategori]);
            set_flash_message('success', 'Kategori berhasil dihapus.');
        }
        header("Location: kategori.php");
        exit();
    }
}

// Fetch categories with total menu count
$sql = "
    SELECT k.*, COUNT(m.id_menu) as total_menu
    FROM kategori k
    LEFT JOIN menu m ON k.id_kategori = m.id_kategori
    GROUP BY k.id_kategori
    ORDER BY k.id_kategori DESC
";
$categories = $pdo->query($sql)->fetchAll();

// Count Total Categories & Total Menu
$totalCatCount = count($categories);
$totalMenuCountStmt = $pdo->query("SELECT COUNT(id_menu) as total FROM menu");
$totalMenuCount = $totalMenuCountStmt->fetch()['total'] ?? 0;

include_once 'includes/header.php';
?>

<!-- Hero Header Section -->
<div class="hero-page-header d-flex justify-content-between align-items-center">
    <div>
        <h2 class="hero-title"><i class="fa-solid fa-tags text-orange me-2"></i>DATA KATEGORI</h2>
        <p class="hero-subtitle">Kelola kategori menu Warkop Palugada.</p>
    </div>
    <button class="btn btn-orange shadow" data-bs-toggle="modal" data-bs-target="#modalAddCategory">
        <i class="fa-solid fa-plus me-2"></i> Tambah Kategori
    </button>
</div>

<!-- Summary Statistic Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
        <div class="stat-card">
            <div class="stat-icon orange"><i class="fa-solid fa-layer-group"></i></div>
            <div class="stat-info">
                <div class="stat-label">Total Kategori</div>
                <h4 class="stat-value"><?= number_format($totalCatCount) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fa-solid fa-utensils"></i></div>
            <div class="stat-info">
                <div class="stat-label">Total Menu</div>
                <h4 class="stat-value"><?= number_format($totalMenuCount) ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Category Premium Cards Grid -->
<?php if (empty($categories)): ?>
    <div class="card-custom text-center py-5">
        <div class="card-body-custom">
            <i class="fa-solid fa-tags fa-3x mb-3 opacity-25 text-muted"></i>
            <h5 class="fw-bold text-white mb-1">Belum ada data</h5>
            <p class="text-muted small mb-3">Silakan tambahkan kategori menu pertama Anda.</p>
            <button class="btn btn-sm btn-orange" data-bs-toggle="modal" data-bs-target="#modalAddCategory">
                <i class="fa-solid fa-plus me-1"></i> Tambah Kategori
            </button>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($categories as $cat): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="category-card">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="category-card-icon">
                                <i class="fa-solid <?= sanitize($cat['icon']) ?>"></i>
                            </div>
                            <span class="badge bg-dark border border-secondary text-orange fw-bold">
                                <?= $cat['total_menu'] ?> Menu
                            </span>
                        </div>
                        <h5 class="fw-bold text-white mb-2"><?= sanitize($cat['nama_kategori']) ?></h5>
                        <p class="text-muted small mb-3"><?= sanitize($cat['deskripsi'] ?: 'Tidak ada deskripsi.') ?></p>
                    </div>
                    <div class="pt-3 border-top border-secondary border-opacity-25 d-flex justify-content-end gap-2">
                        <button class="btn btn-sm btn-outline-custom" 
                                data-bs-toggle="modal" 
                                data-bs-target="#modalEditCategory<?= $cat['id_kategori'] ?>">
                            <i class="fa-solid fa-pen-to-square text-warning me-1"></i> Edit
                        </button>
                        <form action="kategori.php" method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus kategori ini?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id_kategori" value="<?= $cat['id_kategori'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-custom text-danger">
                                <i class="fa-solid fa-trash-can me-1"></i> Hapus
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Modal Edit Category -->
            <div class="modal fade" id="modalEditCategory<?= $cat['id_kategori'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
                        <div class="modal-header border-secondary">
                            <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-orange me-2"></i>Edit Kategori</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form action="kategori.php" method="POST">
                            <div class="modal-body">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id_kategori" value="<?= $cat['id_kategori'] ?>">

                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">NAMA KATEGORI</label>
                                    <input type="text" name="nama_kategori" class="form-control form-control-custom" value="<?= sanitize($cat['nama_kategori']) ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">ICON KATEGORI (FontAwesome)</label>
                                    <input type="text" name="icon" class="form-control form-control-custom" value="<?= sanitize($cat['icon']) ?>" placeholder="e.g. fa-coffee, fa-bowl-food, fa-glass-water">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">DESKRIPSI</label>
                                    <textarea name="deskripsi" class="form-control form-control-custom" rows="3"><?= sanitize($cat['deskripsi']) ?></textarea>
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

<!-- Modal Add Category -->
<div class="modal fade" id="modalAddCategory" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus text-orange me-2"></i>Tambah Kategori</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="kategori.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">NAMA KATEGORI</label>
                        <input type="text" name="nama_kategori" class="form-control form-control-custom" placeholder="e.g. Minuman" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">ICON KATEGORI (FontAwesome)</label>
                        <input type="text" name="icon" class="form-control form-control-custom" value="fa-coffee" placeholder="e.g. fa-coffee">
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">DESKRIPSI</label>
                        <textarea name="deskripsi" class="form-control form-control-custom" rows="3" placeholder="Aneka minuman kopi, non kopi, dan lainnya..."></textarea>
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

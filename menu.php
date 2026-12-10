<?php
require_once 'koneksi.php';
check_login();

$pageTitle = "Data Menu";

// Handle Actions (ADD MENU, EDIT MENU, DELETE MENU, ADD RESEP, DELETE RESEP)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $photoUrl = trim($_POST['foto_url'] ?? '');
    if ($photoUrl !== '' && (!filter_var($photoUrl, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $photoUrl) || strlen($photoUrl)>255)) {
        set_flash_message('danger', 'Masukkan URL gambar langsung HTTP atau HTTPS, maksimal 255 karakter.');
        header('Location: menu.php'); exit;
    }

    if ($action === 'add_menu') {
        $nama_menu = sanitize($_POST['nama_menu'] ?? '');
        $id_kategori = (int)($_POST['id_kategori'] ?? 0);
        $harga = (float)($_POST['harga'] ?? 0);
        $stok = (int)($_POST['stok'] ?? 50);
        $deskripsi = sanitize($_POST['deskripsi'] ?? '');
        $fotoName = $photoUrl ?: null;

        // Image Upload Processing
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['foto']['tmp_name'];
            $fileName = $_FILES['foto']['name'];
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($fileExt, $allowed)) {
                $newFileName = 'menu_' . time() . '_' . rand(100, 999) . '.' . $fileExt;
                $targetDir = 'assets/images/';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                if (move_uploaded_file($fileTmp, $targetDir . $newFileName)) {
                    $fotoName = $newFileName;
                }
            }
        }

        if (empty($nama_menu) || $id_kategori <= 0) {
            set_flash_message('danger', 'Nama Menu dan Kategori wajib diisi.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO menu (id_kategori, nama_menu, harga, stok, foto, deskripsi) VALUES (:k, :n, :h, :s, :f, :d)");
            $stmt->execute([
                ':k' => $id_kategori,
                ':n' => $nama_menu,
                ':h' => $harga,
                ':s' => $stok,
                ':f' => $fotoName,
                ':d' => $deskripsi
            ]);
            set_flash_message('success', 'Menu baru berhasil ditambahkan.');
        }
        header("Location: menu.php");
        exit();

    } elseif ($action === 'edit_menu') {
        $id_menu = (int)($_POST['id_menu'] ?? 0);
        $nama_menu = sanitize($_POST['nama_menu'] ?? '');
        $id_kategori = (int)($_POST['id_kategori'] ?? 0);
        $harga = (float)($_POST['harga'] ?? 0);
        $stok = (int)($_POST['stok'] ?? 50);
        $deskripsi = sanitize($_POST['deskripsi'] ?? '');

        // Check if new image uploaded
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['foto']['tmp_name'];
            $fileName = $_FILES['foto']['name'];
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($fileExt, $allowed)) {
                $newFileName = 'menu_' . time() . '_' . rand(100, 999) . '.' . $fileExt;
                $targetDir = 'assets/images/';
                if (move_uploaded_file($fileTmp, $targetDir . $newFileName)) {
                    $stmt = $pdo->prepare("UPDATE menu SET id_kategori = :k, nama_menu = :n, harga = :h, stok = :s, foto = :f, deskripsi = :d WHERE id_menu = :id");
                    $stmt->execute([
                        ':k' => $id_kategori,
                        ':n' => $nama_menu,
                        ':h' => $harga,
                        ':s' => $stok,
                        ':f' => $newFileName,
                        ':d' => $deskripsi,
                        ':id' => $id_menu
                    ]);
                    set_flash_message('success', 'Menu dan foto produk berhasil diperbarui.');
                    header("Location: menu.php");
                    exit();
                }
            }
        }

        if ($photoUrl !== '') {
            $stmt = $pdo->prepare("UPDATE menu SET id_kategori=?, nama_menu=?, harga=?, stok=?, foto=?, deskripsi=? WHERE id_menu=?");
            $stmt->execute([$id_kategori,$nama_menu,$harga,$stok,$photoUrl,$deskripsi,$id_menu]);
            set_flash_message('success','Menu dan URL foto diperbarui.');
            header('Location: menu.php'); exit;
        }
        $stmt = $pdo->prepare("UPDATE menu SET id_kategori = :k, nama_menu = :n, harga = :h, stok = :s, deskripsi = :d WHERE id_menu = :id");
        $stmt->execute([
            ':k' => $id_kategori,
            ':n' => $nama_menu,
            ':h' => $harga,
            ':s' => $stok,
            ':d' => $deskripsi,
            ':id' => $id_menu
        ]);
        set_flash_message('success', 'Data menu berhasil diperbarui.');
        header("Location: menu.php");
        exit();

    } elseif ($action === 'delete_menu') {
        $id_menu = (int)($_POST['id_menu'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM menu WHERE id_menu = :id");
        $stmt->execute([':id' => $id_menu]);
        set_flash_message('success', 'Menu berhasil dihapus.');
        header("Location: menu.php");
        exit();

    } elseif ($action === 'add_resep') {
        $id_menu = (int)($_POST['id_menu'] ?? 0);
        $id_bahan = (int)($_POST['id_bahan'] ?? 0);
        $jumlah = (float)($_POST['jumlah'] ?? 1);

        if ($id_menu > 0 && $id_bahan > 0 && $jumlah > 0) {
            $stmt = $pdo->prepare("INSERT INTO resep_menu (id_menu, id_bahan, jumlah) VALUES (:m, :b, :j)");
            $stmt->execute([':m' => $id_menu, ':b' => $id_bahan, ':j' => $jumlah]);
            set_flash_message('success', 'Bahan resep berhasil ditambahkan.');
        }
        header("Location: menu.php?modal_resep=" . $id_menu);
        exit();

    } elseif ($action === 'delete_resep') {
        $id_resep = (int)($_POST['id_resep'] ?? 0);
        $id_menu = (int)($_POST['id_menu'] ?? 0);

        $stmt = $pdo->prepare("DELETE FROM resep_menu WHERE id_resep = :id");
        $stmt->execute([':id' => $id_resep]);
        set_flash_message('success', 'Bahan resep berhasil dihapus.');
        header("Location: menu.php?modal_resep=" . $id_menu);
        exit();
    }
}

// Fetch categories
$categories = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC")->fetchAll();

// Fetch raw materials
$rawMaterials = $pdo->query("SELECT * FROM bahan ORDER BY nama_bahan ASC")->fetchAll();

// Fetch menu list with categories
$sql = "
    SELECT m.*, k.nama_kategori 
    FROM menu m 
    JOIN kategori k ON m.id_kategori = k.id_kategori 
    ORDER BY m.id_menu DESC
";
$menus = $pdo->query($sql)->fetchAll();

// Counts for Summary Cards
$totalMenuCount = count($menus);
$totalCatCount = count($categories);
$savedProductsCount = $totalMenuCount;

include_once 'includes/header.php';
?>

<!-- Hero Header Section -->
<div class="hero-page-header d-flex justify-content-between align-items-center">
    <div>
        <h2 class="hero-title"><i class="fa-solid fa-utensils text-orange me-2"></i>DATA MENU</h2>
        <p class="hero-subtitle">Kelola menu Warkop Palugada.</p>
    </div>
    <button class="btn btn-orange shadow" data-bs-toggle="modal" data-bs-target="#modalAddMenu">
        <i class="fa-solid fa-plus me-2"></i> Tambah Menu
    </button>
</div>

<!-- Summary Statistic Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="stat-card">
            <div class="stat-icon orange"><i class="fa-solid fa-utensils"></i></div>
            <div class="stat-info">
                <div class="stat-label">Total Menu</div>
                <h4 class="stat-value"><?= number_format($totalMenuCount) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fa-solid fa-layer-group"></i></div>
            <div class="stat-info">
                <div class="stat-label">Total Kategori</div>
                <h4 class="stat-value"><?= number_format($totalCatCount) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="stat-card">
            <div class="stat-icon green"><i class="fa-solid fa-box-archive"></i></div>
            <div class="stat-info">
                <div class="stat-label">Produk Tersimpan</div>
                <h4 class="stat-value"><?= number_format($savedProductsCount) ?></h4>
            </div>
        </div>
    </div>
</div>

<div class="catalog-tools"><div class="category-tabs" id="catTabs"><button type="button" class="selected" data-cat="">Semua</button><?php foreach($categories as $cat): ?><button type="button" data-cat="<?= $cat['id_kategori'] ?>"><?= sanitize($cat['nama_kategori']) ?></button><?php endforeach; ?></div><div class="tools-row"><input type="search" class="form-control" id="catalogSearch" placeholder="Cari nama menu…" aria-label="Cari nama menu"><button type="button" class="btn btn-outline-custom" id="layoutSwitch">Tampilan daftar</button></div></div><p id="catalogEmpty" hidden>Menu tidak ditemukan.</p>
<?php if (empty($menus)): ?>
    <div class="card-custom text-center py-5">
        <div class="card-body-custom">
            <i class="fa-solid fa-mug-hot fa-3x mb-3 opacity-25 text-muted"></i>
            <h5 class="fw-bold text-white mb-1">Belum ada data</h5>
            <p class="text-muted small mb-3">Silakan tambahkan produk menu Warkop Palugada.</p>
            <button class="btn btn-sm btn-orange" data-bs-toggle="modal" data-bs-target="#modalAddMenu">
                <i class="fa-solid fa-plus me-1"></i> Tambah Menu
            </button>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($menus as $m): ?>
            <div class="col-12 col-sm-6 col-md-4 col-xl-3 menu-entry" data-cat="<?= $m['id_kategori'] ?>" data-name="<?= sanitize($m['nama_menu']) ?>">
                <div class="product-card">
                    <img src="<?= sanitize(menu_photo_url($m['foto'])) ?>" onerror="this.onerror=null;this.src='assets/images/logo.png'" class="product-card-img" alt="<?= sanitize($m['nama_menu']) ?>" loading="lazy">
                    <div class="p-3 d-flex flex-column flex-grow-1 justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="fw-bold text-white mb-0 lh-base"><?= sanitize($m['nama_menu']) ?></h6>
                            </div>
                            <span class="badge bg-dark border border-secondary text-muted mb-2"><?= sanitize($m['nama_kategori']) ?></span>
                            <span class="badge <?= $m['stok']<=0?'bg-danger':($m['stok']<=5?'bg-warning text-dark':'bg-success') ?>"><?= $m['stok']<=0?'Habis':($m['stok']<=5?'Stok Menipis':'Tersedia') ?></span><p class="text-muted small mb-3 text-truncate"><?= sanitize($m['deskripsi'] ?: '-') ?></p>
                        </div>
                        <div>
                            <div class="fw-bold text-orange fs-5 mb-3"><?= format_rupiah($m['harga']) ?></div>
                            <div class="d-flex gap-1">
                                <button class="btn btn-sm btn-outline-warning flex-fill" 
                                        title="Atur Resep"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#modalResepMenu<?= $m['id_menu'] ?>">
                                    <i class="fa-solid fa-boxes-stacked"></i> Resep
                                </button>
                                <button class="btn btn-sm btn-outline-custom flex-fill" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#modalEditMenu<?= $m['id_menu'] ?>">
                                    <i class="fa-solid fa-pen-to-square text-warning"></i> Edit
                                </button>
                                <form action="menu.php" method="POST" class="d-inline" onsubmit="return confirm('Hapus menu ini?');">
                                    <input type="hidden" name="action" value="delete_menu">
                                    <input type="hidden" name="id_menu" value="<?= $m['id_menu'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-custom text-danger">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Edit Menu -->
            <div class="modal fade" id="modalEditMenu<?= $m['id_menu'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
                        <div class="modal-header border-secondary">
                            <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-orange me-2"></i>Edit Menu</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form action="menu.php" method="POST" enctype="multipart/form-data">
                            <div class="modal-body">
                                <input type="hidden" name="action" value="edit_menu"><input type="hidden" name="stok" value="<?= (int)$m['stok'] ?>">
                                <input type="hidden" name="id_menu" value="<?= $m['id_menu'] ?>">

                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">NAMA MENU</label>
                                    <input type="text" name="nama_menu" class="form-control form-control-custom" value="<?= sanitize($m['nama_menu']) ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">KATEGORI</label>
                                    <select name="id_kategori" class="form-select form-select-custom" required>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= $cat['id_kategori'] ?>" <?= $cat['id_kategori'] == $m['id_kategori'] ? 'selected' : '' ?>>
                                                <?= sanitize($cat['nama_kategori']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">HARGA (RP)</label>
                                    <input type="number" name="harga" class="form-control form-control-custom" value="<?= $m['harga'] ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">DESKRIPSI</label>
                                    <textarea name="deskripsi" class="form-control form-control-custom" rows="2"><?= sanitize($m['deskripsi']) ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">FOTO MENU (Ganti jika perlu)</label>
                                    <input type="file" name="foto" class="form-control form-control-custom" accept="image/jpeg,image/png,image/webp"><small class="text-muted">Seret foto ke pemilih berkas, atau tempel URL gambar langsung.</small><input type="url" maxlength="255" name="foto_url" class="form-control form-control-custom mt-2" aria-label="URL gambar" placeholder="https://…"><img hidden class="photo-preview mt-2" alt="Pratinjau foto">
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

            <!-- Modal Resep Menu -->
            <?php
            $stmtResep = $pdo->prepare("
                SELECT r.*, b.nama_bahan, b.satuan 
                FROM resep_menu r 
                JOIN bahan b ON r.id_bahan = b.id_bahan 
                WHERE r.id_menu = :id
            ");
            $stmtResep->execute([':id' => $m['id_menu']]);
            $resepList = $stmtResep->fetchAll();
            $costs = array_column($rawMaterials,'harga_beli','id_bahan');
            $hpp = 0; foreach ($resepList as $line) $hpp += $line['jumlah'] * $costs[$line['id_bahan']];

            ?>
            <div class="modal fade" id="modalResepMenu<?= $m['id_menu'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
                        <div class="modal-header border-secondary">
                            <h5 class="modal-title fw-bold">
                                <i class="fa-solid fa-boxes-stacked text-orange me-2"></i>Resep Bahan Baku: <span class="text-orange"><?= sanitize($m['nama_menu']) ?></span>
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="table-responsive mb-4">
                                <table class="table table-custom">
                                    <thead>
                                        <tr>
                                            <th>Bahan Baku</th>
                                            <th>Takaran per Porsi</th>
                                            <th width="100" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($resepList)): ?>
                                            <tr>
                                                <td colspan="3" class="text-center text-muted py-3">Belum ada resep bahan baku.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($resepList as $rsp): ?>
                                                <tr>
                                                    <td class="fw-bold text-white"><?= sanitize($rsp['nama_bahan']) ?></td>
                                                    <td><span class="badge bg-dark border border-secondary text-orange fs-6 fw-bold"><?= number_format($rsp['jumlah'], 2) ?> <?= sanitize($rsp['satuan']) ?></span></td>
                                                    <td class="text-center">
                                                        <form action="menu.php" method="POST" onsubmit="return confirm('Hapus resep ini?');">
                                                            <input type="hidden" name="action" value="delete_resep">
                                                            <input type="hidden" name="id_resep" value="<?= $rsp['id_resep'] ?>">
                                                            <input type="hidden" name="id_menu" value="<?= $m['id_menu'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                                <i class="fa-solid fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="hpp"><label class="d-block mb-2">Simulasi harga jual (Rp)<input type="number" class="form-control margin-price" min="1" step="100" value="<?= (float)$m['harga'] ?>" data-hpp="<?= (float)$hpp ?>"></label>HPP per porsi <strong><?= format_rupiah($hpp) ?></strong> · Margin kotor <strong class="margin-result"><?= $m['harga']>0 ? number_format(100*($m['harga']-$hpp)/$m['harga'],1,',','.') . '%' : '—' ?></strong></div>
                            <form action="menu.php" method="POST" class="card p-3 bg-dark border-secondary">
                                <input type="hidden" name="action" value="add_resep">
                                <input type="hidden" name="id_menu" value="<?= $m['id_menu'] ?>">
                                <h6 class="fw-bold text-white mb-2"><i class="fa-solid fa-plus me-1 text-orange"></i>Tambah Komponen Bahan</h6>
                                <div class="row g-2 align-items-end">
                                    <div class="col-6">
                                        <label class="form-label text-muted small">Pilih Bahan Baku</label>
                                        <select name="id_bahan" class="form-select form-select-custom" required>
                                            <option value="">-- Pilih Bahan --</option>
                                            <?php foreach ($rawMaterials as $bhn): ?>
                                                <option value="<?= $bhn['id_bahan'] ?>">
                                                    <?= sanitize($bhn['nama_bahan']) ?> (<?= $bhn['satuan'] ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label text-muted small">Takaran</label>
                                        <input type="number" step="0.01" name="jumlah" class="form-control form-control-custom" placeholder="e.g. 1 / 20" required>
                                    </div>
                                    <div class="col-2">
                                        <button type="submit" class="btn btn-orange w-100"><i class="fa-solid fa-check"></i> Simpan</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer border-secondary">
                            <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Selesai</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal Add Menu -->
<div class="modal fade" id="modalAddMenu" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus text-orange me-2"></i>Tambah Menu</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="menu.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_menu">

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">UPLOAD FOTO MENU</label>
                        <input type="file" name="foto" class="form-control form-control-custom" accept="image/jpeg,image/png,image/webp"><small class="text-muted">Seret foto ke pemilih berkas, atau tempel URL gambar langsung.</small><input type="url" maxlength="255" name="foto_url" class="form-control form-control-custom mt-2" aria-label="URL gambar" placeholder="https://…"><img hidden class="photo-preview mt-2" alt="Pratinjau foto">
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">NAMA MENU</label>
                        <input type="text" name="nama_menu" class="form-control form-control-custom" placeholder="e.g. Es Kopi Susu Gula Aren" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">KATEGORI</label>
                        <select name="id_kategori" class="form-select form-select-custom" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id_kategori'] ?>"><?= sanitize($cat['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">HARGA (RP)</label>
                        <input type="number" name="harga" class="form-control form-control-custom" placeholder="e.g. 16000" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">DESKRIPSI</label>
                        <textarea name="deskripsi" class="form-control form-control-custom" rows="2" placeholder="Komposisi atau rasa menu..."></textarea>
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

<?php if (isset($_GET['modal_resep'])): ?>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const resepModal = new bootstrap.Modal(document.getElementById('modalResepMenu<?= (int)$_GET['modal_resep'] ?>'));
        if (resepModal) resepModal.show();
    });
    </script>
<?php endif; ?>

<?php include_once 'includes/footer.php'; ?>

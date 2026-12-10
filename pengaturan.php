<?php
require_once 'koneksi.php';
check_admin();

$activeTab = $_GET['tab'] ?? 'profil';
if (!in_array($activeTab, ['profil', 'qris'])) {
    $activeTab = 'profil';
}

$pageTitle = ($activeTab === 'qris') ? "QRIS Pembayaran" : "Profil Warkop";

$settings = get_settings($pdo);

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_profil') {
        $nama_merchant = sanitize($_POST['nama_merchant'] ?? 'Warkop Palugada');
        $alamat_warkop = sanitize($_POST['alamat_warkop'] ?? '');
        $no_telepon = sanitize($_POST['no_telepon'] ?? '');

        $stmt = $pdo->prepare("
            UPDATE pengaturan 
            SET nama_merchant = :m, alamat_warkop = :a, no_telepon = :t 
            WHERE id_setting = :id
        ");
        $stmt->execute([
            ':m' => $nama_merchant,
            ':a' => $alamat_warkop,
            ':t' => $no_telepon,
            ':id' => $settings['id_setting'] ?? 1
        ]);

        set_flash_message('success', 'Profil Warkop Palugada berhasil diperbarui.');
        header("Location: pengaturan.php?tab=profil");
        exit();

    } elseif ($action === 'upload_qris') {
        if (isset($_FILES['foto_qris']) && $_FILES['foto_qris']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['foto_qris']['tmp_name'];
            $fileName = $_FILES['foto_qris']['name'];
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
            if (in_array($fileExt, $allowed)) {
                $newFileName = 'qris_' . time() . '.' . $fileExt;
                $targetDir = 'assets/images/';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                if (move_uploaded_file($fileTmp, $targetDir . $newFileName)) {
                    $stmt = $pdo->prepare("UPDATE pengaturan SET foto_qris = :q, status_qris = 'Aktif' WHERE id_setting = :id");
                    $stmt->execute([':q' => $newFileName, ':id' => $settings['id_setting'] ?? 1]);
                    set_flash_message('success', 'QRIS Pembayaran berhasil diunggah!');
                }
            } else {
                set_flash_message('danger', 'Format file tidak didukung. Gunakan PNG, JPG, WEBP, atau SVG.');
            }
        } else {
            set_flash_message('danger', 'Silakan pilih gambar QRIS terlebih dahulu.');
        }
        header("Location: pengaturan.php?tab=qris");
        exit();

    } elseif ($action === 'delete_qris') {
        $stmt = $pdo->prepare("UPDATE pengaturan SET foto_qris = NULL WHERE id_setting = :id");
        $stmt->execute([':id' => $settings['id_setting'] ?? 1]);
        set_flash_message('success', 'Gambar QRIS pembayaran berhasil dihapus.');
        header("Location: pengaturan.php?tab=qris");
        exit();
    }
}

// Refresh settings
$settings = get_settings($pdo);

include_once 'includes/header.php';
?>

<!-- Hero Header Section -->
<div class="hero-page-header d-flex justify-content-between align-items-center">
    <div>
        <?php if ($activeTab === 'qris'): ?>
            <h2 class="hero-title"><i class="fa-solid fa-qrcode text-orange me-2"></i>QRIS Pembayaran</h2>
            <p class="hero-subtitle">Kelola QRIS pembayaran Warkop Palugada.</p>
        <?php else: ?>
            <h2 class="hero-title"><i class="fa-solid fa-store text-orange me-2"></i>Profil Warkop</h2>
            <p class="hero-subtitle">Kelola informasi identitas &amp; profil usaha Warkop Palugada.</p>
        <?php endif; ?>
    </div>
    <div class="d-flex gap-2">
        <a href="pengaturan.php?tab=profil" class="btn <?= $activeTab === 'profil' ? 'btn-orange' : 'btn-outline-custom' ?>">
            <i class="fa-solid fa-store me-1"></i> Profil Warkop
        </a>
        <a href="pengaturan.php?tab=qris" class="btn <?= $activeTab === 'qris' ? 'btn-orange' : 'btn-outline-custom' ?>">
            <i class="fa-solid fa-qrcode me-1"></i> QRIS Pembayaran
        </a>
    </div>
</div>

<?php if ($activeTab === 'qris'): ?>
    <!-- QRIS MANAGEMENT TAB -->
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card-custom text-center">
                <div class="card-header-custom justify-content-center">
                    <h5 class="card-title-custom"><i class="fa-solid fa-qrcode text-orange me-2"></i>QRIS Pembayaran Warkop</h5>
                </div>
                <div class="card-body-custom p-4">
                    <?php if (empty($settings['foto_qris']) || !file_exists('assets/images/' . $settings['foto_qris'])): ?>
                        <!-- Before Upload State -->
                        <div class="p-5 bg-dark rounded border border-secondary my-3">
                            <i class="fa-solid fa-qrcode fa-5x mb-3 text-orange opacity-75"></i>
                            <h5 class="fw-bold text-white mb-2">QRIS Belum Tersedia</h5>
                            <p class="text-muted small mb-4">Upload QRIS pembayaran Warkop Palugada untuk transaksi digital kasir.</p>

                            <button class="btn btn-orange px-4 py-2 fw-bold" data-bs-toggle="modal" data-bs-target="#modalUploadQRIS">
                                <i class="fa-solid fa-cloud-arrow-up me-2"></i> Upload QRIS
                            </button>
                        </div>
                    <?php else: ?>
                        <!-- After Upload Preview State -->
                        <div class="p-4 bg-white rounded shadow-sm d-inline-block border border-secondary my-3">
                            <img src="assets/images/<?= sanitize($settings['foto_qris']) ?>" alt="QRIS Warkop Palugada" style="max-width: 260px; height: auto;" class="rounded">
                            <div class="mt-3 text-dark">
                                <small class="text-muted uppercase fw-bold d-block">Nama Merchant</small>
                                <h5 class="fw-bold text-dark mb-0"><?= sanitize($settings['nama_merchant']) ?></h5>
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-center gap-3">
                            <button class="btn btn-orange px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#modalUploadQRIS">
                                <i class="fa-solid fa-rotate me-2"></i> Ganti QRIS
                            </button>
                            <form action="pengaturan.php?tab=qris" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus gambar QRIS ini?');">
                                <input type="hidden" name="action" value="delete_qris">
                                <button type="submit" class="btn btn-outline-custom text-danger px-4 fw-bold">
                                    <i class="fa-solid fa-trash-can me-2"></i> Hapus QRIS
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Upload QRIS -->
    <div class="modal fade" id="modalUploadQRIS" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-cloud-arrow-up text-orange me-2"></i>Upload QRIS Pembayaran</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="pengaturan.php?tab=qris" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="upload_qris">

                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">PILIH FILE GAMBAR QRIS (PNG / JPG / WEBP / SVG)</label>
                            <input type="file" name="foto_qris" class="form-control form-control-custom" accept="image/*" required>
                            <small class="text-muted mt-2 d-block">Unggah kode QRIS resmi Warkop Palugada dari Penyedia Jasa Pembayaran.</small>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-orange">Simpan QRIS</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- PROFIL WARKOP TAB -->
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-7">
            <div class="card-custom">
                <div class="card-header-custom">
                    <h5 class="card-title-custom"><i class="fa-solid fa-store text-orange me-2"></i>Informasi Profil Warkop</h5>
                </div>
                <div class="card-body-custom">
                    <form action="pengaturan.php?tab=profil" method="POST">
                        <input type="hidden" name="action" value="save_profil">

                        <div class="mb-4">
                            <label class="form-label text-muted small fw-bold">NAMA WARKOP / MERCHANT</label>
                            <input type="text" name="nama_merchant" class="form-control form-control-custom" value="<?= sanitize($settings['nama_merchant']) ?>" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label text-muted small fw-bold">ALAMAT LENGKAP WARKOP</label>
                            <textarea name="alamat_warkop" class="form-control form-control-custom" rows="3" placeholder="e.g. Jl. Street Coffee No. 26, Jakarta"><?= sanitize($settings['alamat_warkop']) ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label text-muted small fw-bold">NO. TELEPON / WHATSAPP</label>
                            <input type="text" name="no_telepon" class="form-control form-control-custom" value="<?= sanitize($settings['no_telepon']) ?>" placeholder="e.g. 0812-3456-7890">
                        </div>

                        <button type="submit" class="btn btn-orange px-4 py-2 fw-bold">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Simpan Profil
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<section class="card-custom p-3 my-4"><h3 class="h5">Galeri identitas warkop</h3><div class="brand-gallery"><?php foreach (['logo.png','signboard-ngopi.jpg','signboard-buka.jpg','signboard-nongkrong.png','signboard-murah.png','login-bg.jpg'] as $asset): ?><img src="assets/images/<?= $asset ?>" alt="<?= sanitize(pathinfo($asset,PATHINFO_FILENAME)) ?>"><?php endforeach; ?></div></section>
<?php include_once 'includes/footer.php'; ?>

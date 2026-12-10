<?php
require_once 'koneksi.php';
check_login();

$pageTitle = "Kasir POS System";

$settings = get_settings($pdo);

// Handle POS Order Checkout Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkout') {
    $cartDataJson = $_POST['cart_data'] ?? '[]';
    $cartItems = json_decode($cartDataJson, true);

    $metode_pembayaran = $_POST['metode_pembayaran'] ?? 'Cash';
    $bayar = (float)($_POST['bayar'] ?? 0);
    $catatan = sanitize($_POST['catatan'] ?? '');

    if (empty($cartItems) || !is_array($cartItems)) {
        set_flash_message('danger', 'Keranjang belanja masih kosong!');
        header("Location: kasir.php");
        exit();
    }

    try {
        $pdo->beginTransaction();

        // 1. Calculate Grand Total
        $grandTotal = 0;
        foreach ($cartItems as $item) {
            $grandTotal += ($item['price'] * $item['qty']);
        }

        if ($metode_pembayaran === 'Cash' && $bayar < $grandTotal) {
            throw new Exception("Jumlah pembayaran cash kurang dari total transaksi.");
        }

        $kembalian = ($metode_pembayaran === 'Cash') ? ($bayar - $grandTotal) : 0;
        if ($metode_pembayaran === 'QRIS') {
            $bayar = $grandTotal;
        }

        // 2. Generate Unique Transaction Code
        $kode_transaksi = generate_kode_transaksi($pdo);

        // 3. Insert Transaksi Record
        $stmtTrx = $pdo->prepare("
            INSERT INTO transaksi (kode_transaksi, id_user, tanggal, total, bayar, kembalian, metode_pembayaran, status, catatan)
            VALUES (:kode, :user, NOW(), :total, :bayar, :kembalian, :metode, 'Selesai', :catatan)
        ");
        $stmtTrx->execute([
            ':kode' => $kode_transaksi,
            ':user' => $_SESSION['user_id'],
            ':total' => $grandTotal,
            ':bayar' => $bayar,
            ':kembalian' => $kembalian,
            ':metode' => $metode_pembayaran,
            ':catatan' => $catatan
        ]);
        $id_transaksi = $pdo->lastInsertId();

        // 4. Insert Detail & Deduct Menu + Recipe Ingredients
        $stmtDetail = $pdo->prepare("
            INSERT INTO transaksi_detail (id_transaksi, id_menu, jumlah, harga, subtotal)
            VALUES (:id_trx, :id_menu, :qty, :harga, :subtotal)
        ");

        $stmtDeductMenu = $pdo->prepare("UPDATE menu SET stok = GREATEST(0, stok - :qty) WHERE id_menu = :id_menu");
        
        $stmtGetResep = $pdo->prepare("SELECT id_bahan, jumlah FROM resep_menu WHERE id_menu = :id_menu");
        $stmtDeductBahan = $pdo->prepare("UPDATE bahan SET stok = GREATEST(0, stok - :jumlah_potong) WHERE id_bahan = :id_bahan");

        foreach ($cartItems as $item) {
            $id_menu = (int)$item['id'];
            $qty = (int)$item['qty'];
            $harga = (float)$item['price'];
            $subtotal = $harga * $qty;

            // Insert Detail
            $stmtDetail->execute([
                ':id_trx' => $id_transaksi,
                ':id_menu' => $id_menu,
                ':qty' => $qty,
                ':harga' => $harga,
                ':subtotal' => $subtotal
            ]);

            // Deduct Menu Stock
            $stmtDeductMenu->execute([
                ':qty' => $qty,
                ':id_menu' => $id_menu
            ]);

            // Deduct Raw Material Stock based on Recipe Formula
            $stmtGetResep->execute([':id_menu' => $id_menu]);
            $resepBahan = $stmtGetResep->fetchAll();

            foreach ($resepBahan as $rsp) {
                $totalBahanPotong = (float)$rsp['jumlah'] * $qty;
                $stmtDeductBahan->execute([
                    ':jumlah_potong' => $totalBahanPotong,
                    ':id_bahan' => $rsp['id_bahan']
                ]);
            }
        }

        $pdo->commit();

        set_flash_message('success', 'Transaksi ' . $kode_transaksi . ' berhasil diproses! Stok menu &amp; bahan baku otomatis diperbarui.');
        header("Location: kasir.php?print_trx=" . $id_transaksi);
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        set_flash_message('danger', 'Gagal memproses transaksi: ' . $e->getMessage());
        header("Location: kasir.php");
        exit();
    }
}

// Fetch Active Categories
$categories = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC")->fetchAll();

// Fetch Active Menu Items
$menus = $pdo->query("
    SELECT m.*, k.nama_kategori 
    FROM menu m 
    JOIN kategori k ON m.id_kategori = k.id_kategori 
    ORDER BY m.nama_menu ASC
")->fetchAll();

$recipeAvailability = $pdo->query('SELECT r.id_menu,r.id_bahan,r.jumlah,b.nama_bahan,b.stok FROM resep_menu r JOIN bahan b ON b.id_bahan=r.id_bahan')->fetchAll();
include_once 'includes/header.php';
?>

<div class="row g-4">
    <!-- LEFT SIDE: MENU SELECTION GRID -->
    <div class="col-12 col-lg-7 col-xl-8">
        <a class="btn btn-orange d-lg-none mb-2" href="#pesanan">Lihat keranjang</a>
        <div class="card-custom mb-3">
            <div class="card-body-custom py-3">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-6">
                        <div class="input-group">
                            <span class="input-group-text border-secondary text-muted" style="background: #16161c;"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <input type="text" id="search-menu-input" class="form-control form-control-custom" placeholder="Cari menu warkop..." onkeyup="filterMenu()">
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <select id="filter-kategori" class="form-select form-select-custom" onchange="filterMenu()">
                            <option value="all">-- Semua Kategori --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id_kategori'] ?>"><?= sanitize($cat['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Menu Cards Grid -->
        <div class="row g-3" id="pos-menu-grid">
            <?php if (empty($menus)): ?>
                <div class="col-12 text-center text-muted py-5 my-4">
                    <i class="fa-solid fa-utensils fa-3x mb-3 opacity-25"></i>
                    <h5 class="fw-bold text-white mb-1">Belum ada menu</h5>
                    <p class="small text-muted mb-3">Silahkan tambahkan produk pada menu Master Data.</p>
                    <a href="menu.php" class="btn btn-sm btn-orange"><i class="fa-solid fa-plus me-1"></i> Tambah Menu Produk</a>
                </div>
            <?php else: ?>
                <?php foreach ($menus as $m): ?>
                    <div class="col-6 col-sm-4 col-md-4 col-xl-3 pos-menu-col" 
                         data-kategori="<?= $m['id_kategori'] ?>" 
                         data-nama="<?= sanitize($m['nama_menu']) ?>">
                        <div class="pos-menu-card" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click()}" onclick="addToCart(<?= $m['id_menu'] ?>, <?= sanitize(json_encode($m['nama_menu'])) ?>, <?= $m['harga'] ?>, <?= $m['stok'] ?>)">
                            <img src="<?= sanitize(menu_photo_url($m['foto'])) ?>" onerror="this.onerror=null;this.src='assets/images/logo.png'" class="pos-menu-img" alt="<?= sanitize($m['nama_menu']) ?>" loading="lazy">
                            <div class="pos-menu-body">
                                <div>
                                    <h6 class="pos-menu-title"><?= sanitize($m['nama_menu']) ?></h6>
                                    <small class="badge bg-dark border border-secondary text-muted mb-2"><?= sanitize($m['nama_kategori']) ?></small>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <span class="pos-menu-price"><?= format_rupiah($m['harga']) ?></span>
                                    <span class="pos-menu-stock badge <?= $m['stok'] > 0 ? 'bg-secondary' : 'bg-danger' ?>">
                                        Stok: <?= $m['stok'] ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- RIGHT SIDE: POS SHOPPING CART PANEL -->
    <div class="col-12 col-lg-5 col-xl-4">
        <div class="pos-cart-panel shadow-lg" id="pesanan">
            <div class="pos-cart-header">
                <div>
                    <h5 class="fw-bold text-white mb-0">
                        <i class="fa-solid fa-basket-shopping text-orange me-2"></i>Pesanan Pelanggan
                    </h5>
                    <small class="text-muted">Total item: <span id="cart-count" class="text-orange fw-bold">0</span></small>
                </div>
                <button class="btn btn-sm btn-outline-danger" onclick="clearCart()" title="Kosongkan Keranjang">
                    <i class="fa-solid fa-rotate-left me-1"></i> Reset
                </button>
            </div>

            <!-- Cart Items Container -->
            <div class="pos-cart-items" id="cart-items-container">
                <!-- Dynamic Cart Items Rendered via JavaScript -->
            </div>

            <!-- Cart Summary & Checkout -->
            <div class="pos-cart-footer">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Subtotal:</span>
                    <span class="fw-bold text-white" id="cart-subtotal-amount">Rp 0</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold text-white fs-5">TOTAL PEMBAYARAN:</span>
                    <span class="fw-bold text-orange fs-4" id="cart-total-amount">Rp 0</span>
                </div>
                <button id="btn-checkout" class="btn btn-orange w-100 py-3 fw-bold fs-6 shadow text-uppercase" onclick="openPaymentModal()" disabled>
                    <i class="fa-solid fa-credit-card me-2"></i> BAYAR / CHECKOUT
                </button>
            </div>
        </div>
    </div>
</div>

<!-- CHECKOUT PAYMENT MODAL -->
<div class="modal fade" id="modalCheckout" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-receipt text-orange me-2"></i>Konfirmasi &amp; Pembayaran POS
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="kasir.php" method="POST" id="form-checkout">
                <div class="modal-body">
                    <input type="hidden" name="action" value="checkout">
                    <input type="hidden" name="cart_data" id="input-cart-data">

                    <div class="row g-4">
                        <!-- Left Modal Info -->
                        <div class="col-12 col-md-5 border-end border-secondary">
                            <h6 class="fw-bold text-orange mb-3"><i class="fa-solid fa-circle-info me-2"></i>Detail Transaksi</h6>
                            
                            <div class="mb-2 d-flex justify-content-between">
                                <span class="text-muted">Kode Trx:</span>
                                <span class="fw-bold text-white"><?= generate_kode_transaksi($pdo) ?></span>
                            </div>
                            <div class="mb-2 d-flex justify-content-between">
                                <span class="text-muted">Tanggal:</span>
                                <span class="text-white"><?= date('d/m/Y H:i') ?></span>
                            </div>
                            <div class="mb-3 d-flex justify-content-between">
                                <span class="text-muted">Kasir Bertugas:</span>
                                <span class="text-white fw-bold"><?= sanitize($_SESSION['nama_lengkap']) ?></span>
                            </div>

                            <hr class="border-secondary mb-3">

                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold">CATATAN PESANAN / MEJA</label>
                                <textarea name="catatan" class="form-control form-control-custom" rows="2" placeholder="e.g. Meja 04 / Takeaway..."></textarea>
                            </div>

                            <div class="bg-dark p-3 rounded border border-secondary text-center">
                                <small class="text-muted d-block uppercase fw-bold mb-1">TOTAL PEMBAYARAN</small>
                                <h3 class="fw-bold text-orange mb-0" id="modal-grand-total">Rp 0</h3>
                            </div>
                        </div>

                        <!-- Right Modal Payment Options -->
                        <div class="col-12 col-md-7">
                            <h6 class="fw-bold text-orange mb-3"><i class="fa-solid fa-wallet me-2"></i>Metode Pembayaran</h6>

                            <div class="d-flex gap-3 mb-4">
                                <div class="form-check form-check-inline flex-fill">
                                    <input class="form-check-input" type="radio" name="metode_pembayaran" id="payMethodCash" value="Cash" checked onclick="togglePaymentMethod('Cash')">
                                    <label class="form-check-label fw-bold text-white cursor-pointer" for="payMethodCash">
                                        <i class="fa-solid fa-money-bill-wave text-success me-1"></i> Cash (Tunai)
                                    </label>
                                </div>
                                <div class="form-check form-check-inline flex-fill">
                                    <input class="form-check-input" type="radio" name="metode_pembayaran" id="payMethodQRIS" value="QRIS" onclick="togglePaymentMethod('QRIS')">
                                    <label class="form-check-label fw-bold text-white cursor-pointer" for="payMethodQRIS">
                                        <i class="fa-solid fa-qrcode text-primary me-1"></i> QRIS (Digital)
                                    </label>
                                </div>
                            </div>

                            <!-- CASH SECTION -->
                            <div id="section-cash-payment">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">UANG CUSTOMER (RP)</label>
                                    <input type="number" name="bayar" id="input-bayar-cash" class="form-control form-control-custom form-control-lg fw-bold text-success" placeholder="Masukkan nominal uang" oninput="calculateChange()"><div class="quick-cash"><?php foreach ([20000,50000,100000] as $cash): ?><button type="button" class="btn btn-sm btn-outline-custom" onclick="document.getElementById('input-bayar-cash').value=<?= $cash ?>;calculateChange()"><?= format_rupiah($cash) ?></button><?php endforeach; ?></div>
                                </div>

                                <div class="p-3 bg-dark rounded border border-secondary d-flex justify-content-between align-items-center">
                                    <span class="text-white fw-bold">KEMBALIAN:</span>
                                    <span class="fs-4 fw-bold text-success" id="val-kembalian">Rp 0</span>
                                </div>
                            </div>

                            <!-- QRIS SECTION -->
                            <div id="section-qris-payment" style="display: none;">
                                <div class="text-center p-3 bg-dark rounded border border-secondary">
                                    <h6 class="fw-bold text-orange mb-3"><i class="fa-solid fa-qrcode me-2"></i>QRIS PAYMENT</h6>

                                    <?php if (!empty($settings['foto_qris']) && file_exists('assets/images/' . $settings['foto_qris']) && $settings['status_qris'] === 'Aktif'): ?>
                                        <div class="p-3 bg-white rounded d-inline-block shadow mb-2">
                                            <img src="assets/images/<?= sanitize($settings['foto_qris']) ?>" alt="QRIS Merchant Warkop Palugada" style="max-height: 220px; width: auto;" class="rounded">
                                            <div class="fw-bold text-dark mt-2 fs-6"><?= sanitize($settings['nama_merchant']) ?></div>
                                            <small class="text-muted">Scan QRIS ini untuk pembayaran digital</small>
                                        </div>
                                    <?php else: ?>
                                        <div class="py-4 px-3 text-muted">
                                            <i class="fa-solid fa-circle-exclamation fa-3x mb-2 text-warning"></i>
                                            <h6 class="fw-bold text-white">QRIS belum tersedia</h6>
                                            <small class="text-muted">Administrator belum mengunggah gambar QRIS di Pengaturan Sistem.</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btn-submit-order" class="btn btn-orange px-4 fw-bold">
                        <i class="fa-solid fa-check-circle me-2"></i> SELESAIKAN TRANSAKSI
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- PRINT RECEIPT MODAL PREVIEW -->
<?php if (isset($_GET['print_trx'])): ?>
    <?php
    $printId = (int)$_GET['print_trx'];
    $stmtPrint = $pdo->prepare("SELECT t.*, u.nama_lengkap FROM transaksi t JOIN users u ON t.id_user = u.id_user WHERE t.id_transaksi = :id");
    $stmtPrint->execute([':id' => $printId]);
    $trxPrint = $stmtPrint->fetch();

    if ($trxPrint):
        $stmtDetailPrint = $pdo->prepare("SELECT td.*, m.nama_menu FROM transaksi_detail td JOIN menu m ON td.id_menu = m.id_menu WHERE td.id_transaksi = :id");
        $stmtDetailPrint->execute([':id' => $printId]);
        $itemsPrint = $stmtDetailPrint->fetchAll();
    ?>
    <div class="modal fade" id="modalPrintStruk" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-print text-orange me-2"></i>Cetak Struk Transaksi</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-center">
                    <!-- Thermal Receipt Template -->
                    <div id="printable-receipt" class="thermal-receipt">
                        <div class="fw-bold fs-5">WARKOP PALUGADA</div>
                        <div class="small">EST 2026 - Street Coffee System</div>
                        <div class="dashed-line"></div>
                        <div class="text-start">
                            No: <?= sanitize($trxPrint['kode_transaksi']) ?><br>
                            Tgl: <?= date('d/m/Y H:i', strtotime($trxPrint['tanggal'])) ?><br>
                            Kasir: <?= sanitize($trxPrint['nama_lengkap']) ?>
                        </div>
                        <div class="dashed-line"></div>
                        <table class="w-100 text-start" style="font-size: 12px;">
                            <?php foreach ($itemsPrint as $it): ?>
                                <tr>
                                    <td colspan="2" class="fw-bold"><?= sanitize($it['nama_menu']) ?></td>
                                </tr>
                                <tr>
                                    <td><?= $it['jumlah'] ?> x <?= number_format($it['harga'], 0, ',', '.') ?></td>
                                    <td class="text-end"><?= number_format($it['subtotal'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                        <div class="dashed-line"></div>
                        <div class="d-flex justify-content-between fw-bold">
                            <span>TOTAL:</span>
                            <span>Rp <?= number_format($trxPrint['total'], 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Bayar (<?= $trxPrint['metode_pembayaran'] ?>):</span>
                            <span>Rp <?= number_format($trxPrint['bayar'], 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Kembali:</span>
                            <span>Rp <?= number_format($trxPrint['kembalian'], 0, ',', '.') ?></span>
                        </div>
                        <div class="dashed-line"></div>
                        <?php if (!empty($trxPrint['catatan'])): ?><p><?= sanitize(htmlspecialchars_decode($trxPrint['catatan'],ENT_QUOTES)) ?></p><?php endif; ?><div class="small mt-2">Terima Kasih Atas Kunjungan Anda!</div>
                        <div class="small">Nongkrong Asyik di Warkop Palugada</div>
                    </div>
                </div>
                <div class="modal-footer border-secondary justify-content-center">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-orange px-4" onclick="printThermalReceipt()">
                        <i class="fa-solid fa-print me-2"></i> Cetak Struk POS
                    </button>
                </div>
            </div>
        </div>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const modalPrint = new bootstrap.Modal(document.getElementById('modalPrintStruk'));
        modalPrint.show();
    });
    </script>
    <?php endif; ?>
<?php endif; ?>

<script>
const recipeAvailability = <?= json_encode($recipeAvailability,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
function hasIngredients(menuId, extra) {
    const demand = new Map();
    for (const recipe of recipeAvailability) {
        const id = Number(recipe.id_menu);
        const qty = (cart.find(item=>item.id===id)?.qty || 0) + (id===menuId ? extra : 0);
        const needed = (demand.get(recipe.id_bahan) || 0) + qty * Number(recipe.jumlah);
        if (needed > Number(recipe.stok) + 0.000001) {
            alert('Stok bahan tidak cukup: '+recipe.nama_bahan);
            return false;
        }
        demand.set(recipe.id_bahan,needed);
    }
    return true;
}
document.getElementById('form-checkout')?.addEventListener('submit', function(e) {
    if (!hasIngredients(0,0)) { e.preventDefault(); return; }
    const notes = cart.filter(item=>item.note.trim()).map(item=>item.name+' — '+item.note.trim());
    if(notes.length) this.elements.catatan.value=[this.elements.catatan.value,...notes].filter(Boolean).join(' | ');
    document.getElementById('input-cart-data').value = JSON.stringify(cart);
});
</script>

<?php include_once 'includes/footer.php'; ?>

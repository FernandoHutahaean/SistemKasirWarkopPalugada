<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_warkop_palugada_v2');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Ensure `pengaturan` table exists
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'pengaturan'")->fetch();
    if (!$tableCheck) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS pengaturan (
                id_setting INT AUTO_INCREMENT PRIMARY KEY,
                nama_merchant VARCHAR(100) DEFAULT 'Warkop Palugada',
                foto_qris VARCHAR(255) DEFAULT NULL,
                status_qris ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
                alamat_warkop TEXT,
                no_telepon VARCHAR(30)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            INSERT INTO pengaturan (id_setting, nama_merchant, foto_qris, status_qris, alamat_warkop, no_telepon) VALUES
            (1, 'Warkop Palugada', NULL, 'Aktif', 'Jl. Street Coffee No. 26, Jakarta', '0812-3456-7890');
        ");
    }

} catch (PDOException $e) {
    die("<div style='background:#121215; color:#ff4d4d; padding:20px; font-family:sans-serif; border:1px solid #ff1a1a; margin:30px; border-radius:8px;'>
            <h3>Koneksi Database Gagal</h3>
            <p>" . htmlspecialchars($e->getMessage()) . "</p>
            <p>Pastikan MySQL XAMPP aktif dan database <b>db_warkop_palugada_v2</b> telah di-import dari <code>database.sql</code>.</p>
         </div>");
}

function check_login() {
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        header("Location: login.php?msg=pls_login");
        exit();
    }
}

function check_admin() {
    check_login();
    if (strtolower($_SESSION['role']) !== 'admin') {
        set_flash_message('danger', 'Akses ditolak. Halaman ini hanya untuk Administrator.');
        header("Location: dashboard.php");
        exit();
    }
}

function format_rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function sanitize($data) {
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

function set_flash_message($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function display_flash_message() {
    if (isset($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'];
        $message = $_SESSION['flash']['message'];
        unset($_SESSION['flash']);

        $alertClass = 'alert-info';
        if ($type === 'success') $alertClass = 'alert-success';
        if ($type === 'danger' || $type === 'error') $alertClass = 'alert-danger';
        if ($type === 'warning') $alertClass = 'alert-warning';

        echo '<div class="alert ' . $alertClass . ' alert-dismissible fade show alert-custom shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-circle-info me-2"></i>' . $message . '
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
    }
}

function generate_kode_transaksi($pdo) {
    $prefix = 'PLG-' . date('Ymd') . '-';
    $stmt = $pdo->prepare("SELECT kode_transaksi FROM transaksi WHERE kode_transaksi LIKE :prefix ORDER BY id_transaksi DESC LIMIT 1");
    $stmt->execute([':prefix' => $prefix . '%']);
    $lastRecord = $stmt->fetch();

    if ($lastRecord) {
        $lastNum = (int)substr($lastRecord['kode_transaksi'], -4);
        $nextNum = str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);
    } else {
        $nextNum = '0001';
    }
    return $prefix . $nextNum;
}

function get_settings($pdo) {
    $stmt = $pdo->query("SELECT * FROM pengaturan LIMIT 1");
    $settings = $stmt->fetch();
    if (!$settings) {
        return [
            'id_setting' => 1,
            'nama_merchant' => 'Warkop Palugada',
            'foto_qris' => null,
            'status_qris' => 'Aktif',
            'alamat_warkop' => 'Jl. Street Coffee No. 26, Jakarta',
            'no_telepon' => '0812-3456-7890'
        ];
    }
    return $settings;
}

function menu_photo_url($value) {
    if (!$value) return 'assets/images/logo.png';
    if (filter_var($value, FILTER_VALIDATE_URL) && preg_match('~^https?://~i', $value)) return $value;
    $rel = 'assets/images/' . $value;
    $abs = __DIR__ . '/' . $rel;
    if (is_file($abs)) {
        return $rel . '?v=' . filemtime($abs);
    }
    return $rel;
}

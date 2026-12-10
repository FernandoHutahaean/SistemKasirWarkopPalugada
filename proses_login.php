<?php
require_once 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit();
}

$username = sanitize($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    set_flash_message('danger', 'Username dan password wajib diisi.');
    header("Location: login.php");
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username LIMIT 1");
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();

    if ($user) {
        if ($user['status'] !== 'Aktif') {
            set_flash_message('danger', 'Akun Anda sedang nonaktif. Silakan hubungi Administrator.');
            header("Location: login.php");
            exit();
        }

        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role'] = $user['role'];

            set_flash_message('success', 'Selamat datang kembali, ' . sanitize($user['nama_lengkap']) . '!');
            header("Location: dashboard.php");
            exit();
        }
    }

    set_flash_message('danger', 'Username atau password yang Anda masukkan salah.');
    header("Location: login.php");
    exit();

} catch (PDOException $e) {
    set_flash_message('danger', 'Terjadi kesalahan sistem database: ' . $e->getMessage());
    header("Location: login.php");
    exit();
}

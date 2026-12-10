<?php
require_once 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LOGIN - WARKOP PALUGADA POS SYSTEM</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="login-bg">

<aside class="login-show"><div><img src="assets/images/signboard-nongkrong.png" alt="Nongkrongnya di sini aja"><h1>Warkop<br>Palugada<span>.</span></h1><p>Ngopi · Makan · Nongkrong</p><img src="assets/images/signboard-murah.png" alt="Murah, enak, bikin balik lagi"></div></aside><div class="login-card text-center">
    <img src="assets/images/logo.png" alt="Warkop Palugada Logo" class="login-logo mb-3">
    
    <h2 class="fw-bold text-white mb-1" style="font-family: 'Oswald', sans-serif; letter-spacing: 2px;">LOGIN</h2>
    <p class="text-muted small mb-4">Masuk ke Sistem Admin Warkop Palugada</p>

    <?php display_flash_message(); ?>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'pls_login'): ?>
        <div class="alert alert-warning alert-custom text-start mb-4" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> Silakan login terlebih dahulu untuk mengakses sistem.
        </div>
    <?php endif; ?>

    <form action="proses_login.php" method="POST" class="text-start">
        <div class="mb-3">
            <label for="username" class="form-label text-muted small fw-bold">USERNAME</label>
            <div class="input-group">
                <span class="input-group-text border-secondary text-muted" style="background: #16161c;"><i class="fa-solid fa-user"></i></span>
                <input type="text" name="username" id="username" class="form-control form-control-custom" placeholder="Masukkan username" required autofocus>
            </div>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label text-muted small fw-bold">PASSWORD</label>
            <div class="input-group">
                <span class="input-group-text border-secondary text-muted" style="background: #16161c;"><i class="fa-solid fa-lock"></i></span>
                <input type="password" name="password" id="password" class="form-control form-control-custom" placeholder="Masukkan password" required><button type="button" class="btn btn-outline-custom" onclick="const p=document.getElementById('password');p.type=p.type==='password'?'text':'password';this.textContent=p.type==='password'?'Lihat':'Tutup'">Lihat</button>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4 fs-7">
            <div class="form-check">
                <input class="form-check-input bg-dark border-secondary" type="checkbox" name="remember" id="remember">
                <label class="form-check-label text-muted small" for="remember">
                    Ingat Saya
                </label>
            </div>
            <a href="#" class="text-orange small text-decoration-none" onclick="alert('Silakan hubungi Administrator utama untuk me-reset password akun Anda.'); return false;">
                Lupa Password?
            </a>
        </div>

        <button type="submit" class="btn btn-orange w-100 py-3 fw-bold shadow-lg text-uppercase" style="font-size: 1rem; letter-spacing: 1px;">
            MASUK <i class="fa-solid fa-arrow-right ms-2"></i>
        </button>
    </form>

    <div class="mt-4 pt-3 border-top border-secondary border-opacity-25">
        <small class="text-muted">Akun uji · admin / admin123</small>
        <div class="small text-muted mt-1" style="font-size: 0.75rem;">Tempat ngopi, makan, ngobrol &amp; nongkrong.</div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

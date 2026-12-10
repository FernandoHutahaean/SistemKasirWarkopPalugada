<?php
require_once 'koneksi.php';
check_admin();

$pageTitle = "Data User";

// Handle Actions (ADD, EDIT, DELETE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $nama_lengkap = sanitize($_POST['nama_lengkap'] ?? '');
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'Kasir';
        $status = $_POST['status'] ?? 'Aktif';

        if (empty($nama_lengkap) || empty($username) || empty($password)) {
            set_flash_message('danger', 'Semua field wajib diisi.');
        } else {
            // Check username uniqueness
            $chk = $pdo->prepare("SELECT id_user FROM users WHERE username = :u");
            $chk->execute([':u' => $username]);
            if ($chk->fetch()) {
                set_flash_message('danger', 'Username sudah terdaftar. Gunakan username lain.');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (nama_lengkap, username, password, role, status) VALUES (:n, :u, :p, :r, :s)");
                $stmt->execute([
                    ':n' => $nama_lengkap,
                    ':u' => $username,
                    ':p' => $hash,
                    ':r' => $role,
                    ':s' => $status
                ]);
                set_flash_message('success', 'User baru berhasil ditambahkan.');
            }
        }
        header("Location: user.php");
        exit();

    } elseif ($action === 'edit') {
        $id_user = (int)($_POST['id_user'] ?? 0);
        $nama_lengkap = sanitize($_POST['nama_lengkap'] ?? '');
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'Kasir';
        $status = $_POST['status'] ?? 'Aktif';

        // Username check excluding current user
        $chk = $pdo->prepare("SELECT id_user FROM users WHERE username = :u AND id_user != :id");
        $chk->execute([':u' => $username, ':id' => $id_user]);
        if ($chk->fetch()) {
            set_flash_message('danger', 'Username telah dipakai oleh pengguna lain.');
        } else {
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = :n, username = :u, password = :p, role = :r, status = :s WHERE id_user = :id");
                $stmt->execute([
                    ':n' => $nama_lengkap,
                    ':u' => $username,
                    ':p' => $hash,
                    ':r' => $role,
                    ':s' => $status,
                    ':id' => $id_user
                ]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = :n, username = :u, role = :r, status = :s WHERE id_user = :id");
                $stmt->execute([
                    ':n' => $nama_lengkap,
                    ':u' => $username,
                    ':r' => $role,
                    ':s' => $status,
                    ':id' => $id_user
                ]);
            }
            set_flash_message('success', 'Data user berhasil diperbarui.');
        }
        header("Location: user.php");
        exit();

    } elseif ($action === 'delete') {
        $id_user = (int)($_POST['id_user'] ?? 0);
        if ($id_user === (int)$_SESSION['user_id']) {
            set_flash_message('danger', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id_user = :id");
            $stmt->execute([':id' => $id_user]);
            set_flash_message('success', 'User berhasil dihapus.');
        }
        header("Location: user.php");
        exit();
    }
}

// Fetch all users
$stmtUsers = $pdo->prepare("SELECT * FROM users ORDER BY id_user DESC");
$stmtUsers->execute();
$users = $stmtUsers->fetchAll();

include_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-users-gear text-orange me-2"></i>Manajemen Data User</h3>
        <p class="text-muted mb-0">Kelola pengguna sistem, peran akun (Admin/Kasir), password, dan status aktif.</p>
    </div>
    <button class="btn btn-orange shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAddUser">
        <i class="fa-solid fa-user-plus me-2"></i> Tambah User Baru
    </button>
</div>

<div class="row g-3 mb-4"><div class="col-6"><div class="stat-card"><div><div class="stat-label">Jumlah pengguna</div><strong class="stat-value"><?= count($users) ?></strong></div></div></div><div class="col-6"><div class="stat-card"><div><div class="stat-label">Akun aktif</div><strong class="stat-value"><?= count(array_filter($users, function($u){return $u['status']==='Aktif';})) ?></strong></div></div></div></div><div class="card-custom">
    <div class="card-header-custom">
        <h5 class="card-title-custom">Daftar Pengguna Sistem</h5>
        <span class="badge badge-custom badge-admin"><?= count($users) ?> Pengguna</span>
    </div>
    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th width="60">No</th>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Dibuat Pada</th>
                        <th width="150" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada pengguna</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $index => $u): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td class="fw-bold text-white"><?= sanitize($u['nama_lengkap']) ?></td>
                                <td><code class="text-orange">@<?= sanitize($u['username']) ?></code></td>
                                <td>
                                    <?php if ($u['role'] === 'Admin'): ?>
                                        <span class="badge badge-custom badge-admin"><i class="fa-solid fa-user-shield me-1"></i> Admin</span>
                                    <?php else: ?>
                                        <span class="badge badge-custom badge-kasir"><i class="fa-solid fa-cash-register me-1"></i> Kasir</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($u['status'] === 'Aktif'): ?>
                                        <span class="badge badge-custom badge-aktif"><i class="fa-solid fa-circle-check me-1"></i> Aktif</span>
                                    <?php else: ?>
                                        <span class="badge badge-custom badge-nonaktif"><i class="fa-solid fa-circle-xmark me-1"></i> Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($u['created_at'])) ?></td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-custom me-1" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalEditUser<?= $u['id_user'] ?>">
                                        <i class="fa-solid fa-pen-to-square text-warning"></i>
                                    </button>
                                    <?php if ($u['id_user'] != $_SESSION['user_id']): ?>
                                        <form action="user.php" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus user ini?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_user" value="<?= $u['id_user'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-custom">
                                                <i class="fa-solid fa-trash-can text-danger"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <!-- Modal Edit User -->
                            <div class="modal fade" id="modalEditUser<?= $u['id_user'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
                                        <div class="modal-header border-secondary">
                                            <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-pen text-orange me-2"></i>Edit Data User</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <form action="user.php" method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="action" value="edit">
                                                <input type="hidden" name="id_user" value="<?= $u['id_user'] ?>">

                                                <div class="mb-3">
                                                    <label class="form-label text-muted small fw-bold">NAMA LENGKAP</label>
                                                    <input type="text" name="nama_lengkap" class="form-control form-control-custom" value="<?= sanitize($u['nama_lengkap']) ?>" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label text-muted small fw-bold">USERNAME</label>
                                                    <input type="text" name="username" class="form-control form-control-custom" value="<?= sanitize($u['username']) ?>" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label text-muted small fw-bold">PASSWORD (Kosongkan jika tidak diubah)</label>
                                                    <input type="password" name="password" class="form-control form-control-custom" placeholder="••••••••">
                                                </div>

                                                <div class="row">
                                                    <div class="col-6 mb-3">
                                                        <label class="form-label text-muted small fw-bold">ROLE</label>
                                                        <select name="role" class="form-select form-select-custom">
                                                            <option value="Admin" <?= $u['role'] === 'Admin' ? 'selected' : '' ?>>Admin</option>
                                                            <option value="Kasir" <?= $u['role'] === 'Kasir' ? 'selected' : '' ?>>Kasir</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-6 mb-3">
                                                        <label class="form-label text-muted small fw-bold">STATUS</label>
                                                        <select name="status" class="form-select form-select-custom">
                                                            <option value="Aktif" <?= $u['status'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                                                            <option value="Nonaktif" <?= $u['status'] === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                                                        </select>
                                                    </div>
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
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Add User -->
<div class="modal fade" id="modalAddUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background: var(--card-bg); border: 1px solid var(--card-border); color: #fff;">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-plus text-orange me-2"></i>Tambah User Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="user.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">NAMA LENGKAP</label>
                        <input type="text" name="nama_lengkap" class="form-control form-control-custom" placeholder="e.g. Andi Pratama" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">USERNAME</label>
                        <input type="text" name="username" class="form-control form-control-custom" placeholder="e.g. andi" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">PASSWORD</label>
                        <input type="password" name="password" class="form-control form-control-custom" placeholder="Masukkan password" required>
                    </div>

                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label text-muted small fw-bold">ROLE</label>
                            <select name="role" class="form-select form-select-custom">
                                <option value="Kasir" selected>Kasir</option>
                                <option value="Admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label text-muted small fw-bold">STATUS</label>
                            <select name="status" class="form-select form-select-custom">
                                <option value="Aktif" selected>Aktif</option>
                                <option value="Nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-orange">Tambah User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>

<?php
if (!isset($connect)) {
    header('Location: ../dashboard.php');
    exit;
}

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Token keamanan tidak valid.');
        header('Location: dashboard.php?p=users');
        exit;
    }

    $action = $_POST['user_action'] ?? '';

    if ($action === 'create') {
        $username = trim($_POST['username'] ?? '');
        $nama     = trim($_POST['nama_lengkap'] ?? '');
        $nim      = trim($_POST['nim'] ?? '');
        $hp       = trim($_POST['no_hp'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $gender   = $_POST['jenis_kelamin'] ?? 'laki-laki';
        $alamat   = trim($_POST['alamat'] ?? '');
        $newLevel = filter_input(INPUT_POST, 'level', FILTER_VALIDATE_INT);
        $password = $_POST['password'] ?? '';

        if (!is_super_admin() && $newLevel === 3) {
            $newLevel = 2;
        }

        if ($username === '' || $nama === '' || $nim === '' || $hp === '' || $email === '' || $alamat === '' || strlen($password) < 6 || !in_array($newLevel, [1, 2, 3], true)) {
            set_flash('warning', 'Lengkapi semua data user dan pastikan password minimal 6 karakter.');
            header('Location: dashboard.php?p=users');
            exit;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $connect->prepare(
            'INSERT INTO `user` (level, username, nama_lengkap, nim, no_hp, email, jenis_kelamin, alamat, password, aktif, hapus)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0)'
        );
        $stmt->bind_param('issssssss', $newLevel, $username, $nama, $nim, $hp, $email, $gender, $alamat, $hash);
        $ok = $stmt->execute();
        set_flash($ok ? 'success' : 'danger', $ok ? 'User baru berhasil dibuat.' : 'Gagal membuat user (username/NIM/email mungkin sudah terdaftar).');
    } elseif ($action === 'toggle_active') {
        $targetId = (int) ($_POST['id'] ?? 0);
        if ($targetId === (int) $_SESSION['user_id']) {
            set_flash('warning', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        } else {
            $stmt = $connect->prepare('UPDATE `user` SET aktif = IF(aktif = 1, 0, 1) WHERE id = ? AND hapus = 0');
            $stmt->bind_param('i', $targetId);
            $stmt->execute();
            set_flash('success', 'Status aktif user berhasil diubah.');
        }
    } elseif ($action === 'change_level') {
        $targetId = (int) ($_POST['id'] ?? 0);
        $newLevel = filter_input(INPUT_POST, 'level', FILTER_VALIDATE_INT);
        if (!in_array($newLevel, [1, 2, 3], true) || (!is_super_admin() && $newLevel === 3)) {
            set_flash('danger', 'Level akses tidak valid atau tidak diizinkan.');
        } elseif ($targetId === (int) $_SESSION['user_id']) {
            set_flash('warning', 'Anda tidak dapat mengubah level akun Anda sendiri.');
        } else {
            $stmt = $connect->prepare('UPDATE `user` SET level = ? WHERE id = ? AND hapus = 0');
            $stmt->bind_param('ii', $newLevel, $targetId);
            $stmt->execute();
            set_flash('success', 'Level akses user berhasil diperbarui.');
        }
    } elseif ($action === 'delete') {
        $targetId = (int) ($_POST['id'] ?? 0);
        if ($targetId === (int) $_SESSION['user_id']) {
            set_flash('warning', 'Anda tidak dapat menghapus akun Anda sendiri.');
        } else {
            $stmt = $connect->prepare('UPDATE `user` SET hapus = 1, aktif = 0 WHERE id = ?');
            $stmt->bind_param('i', $targetId);
            $stmt->execute();
            set_flash('success', 'User berhasil dihapus.');
        }
    }

    header('Location: dashboard.php?p=users');
    exit;
}

$users = $connect->query('SELECT id, level, username, nama_lengkap, nim, no_hp, email, aktif, log FROM `user` WHERE hapus = 0 ORDER BY level DESC, id DESC');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-1">Manajemen User</h2>
        <p class="text-muted small mb-0">Kelola akun pengguna aktif, level akses, dan status akun.</p>
    </div>
    <button type="button" class="btn btn-primary" data-open-dialog="addUserDialog">
        <i class="bi bi-person-plus me-1"></i>Tambah User
    </button>
</div>

<div class="app-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h3 class="h6 fw-bold mb-0" id="users-table-title">Daftar Pengguna</h3>
        <span class="badge bg-primary-subtle text-primary-emphasis"><?php echo $users ? $users->num_rows : 0; ?> User</span>
    </div>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="users-table-title">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Nama Lengkap</th>
                    <th>NIM</th>
                    <th>Email</th>
                    <th>Level</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users && $users->num_rows > 0): ?>
                    <?php while ($u = $users->fetch_assoc()): ?>
                        <?php $isSelf = ((int) $u['id'] === (int) $_SESSION['user_id']); ?>
                        <tr>
                            <td class="fw-semibold"><?php echo e($u['username']); ?> <?php echo $isSelf ? '<span class="badge bg-info-subtle text-info-emphasis">Anda</span>' : ''; ?></td>
                            <td><?php echo e($u['nama_lengkap']); ?></td>
                            <td><?php echo e($u['nim']); ?></td>
                            <td><?php echo e($u['email']); ?></td>
                            <td>
                                <?php if (!$isSelf && ((int) $u['level'] !== 3 || is_super_admin())): ?>
                                    <form method="post" action="dashboard.php?p=users" class="d-inline-flex gap-1">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="user_action" value="change_level">
                                        <input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
                                        <select name="level" class="form-select form-select-sm" style="width: auto;" aria-label="Level <?php echo e($u['username']); ?>">
                                            <option value="1" <?php echo (int) $u['level'] === 1 ? 'selected' : ''; ?>>User</option>
                                            <option value="2" <?php echo (int) $u['level'] === 2 ? 'selected' : ''; ?>>Admin</option>
                                            <?php if (is_super_admin()): ?>
                                                <option value="3" <?php echo (int) $u['level'] === 3 ? 'selected' : ''; ?>>Super Admin</option>
                                            <?php endif; ?>
                                        </select>
                                        <button type="submit" class="btn btn-outline-secondary btn-sm" title="Simpan level">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge bg-dark"><?php echo e(level_label((int) $u['level'])); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int) $u['aktif'] === 1): ?>
                                    <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if (!$isSelf && ((int) $u['level'] !== 3 || is_super_admin())): ?>
                                    <form method="post" action="dashboard.php?p=users" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="user_action" value="toggle_active">
                                        <input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
                                        <button type="submit" class="btn btn-outline-warning btn-sm" title="Ubah status aktif">
                                            <i class="bi bi-power"></i>
                                        </button>
                                    </form>
                                    <form method="post" action="dashboard.php?p=users" class="d-inline" onsubmit="return confirm('Hapus user <?php echo e(addslashes($u['username'])); ?>?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="user_action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus user">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Tidak ada pengguna.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<dialog id="addUserDialog" class="app-dialog" closedby="any" aria-labelledby="add-user-title">
    <div class="app-dialog-header">
        <h2 id="add-user-title">Tambah User Baru</h2>
        <button type="button" class="btn-close" data-close-dialog aria-label="Tutup"></button>
    </div>
    <form method="post" action="dashboard.php?p=users">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="user_action" value="create">
        <div class="app-dialog-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="u-username" class="form-label small fw-semibold">Username *</label>
                    <input type="text" class="form-control" id="u-username" name="username" required autofocus>
                </div>
                <div class="col-md-6">
                    <label for="u-level" class="form-label small fw-semibold">Level Akses *</label>
                    <select class="form-select" id="u-level" name="level" required>
                        <option value="1">User</option>
                        <option value="2">Admin</option>
                        <?php if (is_super_admin()): ?>
                            <option value="3">Super Admin</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-12">
                    <label for="u-nama" class="form-label small fw-semibold">Nama Lengkap *</label>
                    <input type="text" class="form-control" id="u-nama" name="nama_lengkap" required>
                </div>
                <div class="col-md-6">
                    <label for="u-nim" class="form-label small fw-semibold">NIM / ID *</label>
                    <input type="text" class="form-control" id="u-nim" name="nim" required>
                </div>
                <div class="col-md-6">
                    <label for="u-hp" class="form-label small fw-semibold">No. HP *</label>
                    <input type="tel" class="form-control" id="u-hp" name="no_hp" required>
                </div>
                <div class="col-md-6">
                    <label for="u-email" class="form-label small fw-semibold">Email *</label>
                    <input type="email" class="form-control" id="u-email" name="email" required>
                </div>
                <div class="col-md-6">
                    <label for="u-gender" class="form-label small fw-semibold">Jenis Kelamin *</label>
                    <select class="form-select" id="u-gender" name="jenis_kelamin" required>
                        <option value="laki-laki">Laki-laki</option>
                        <option value="perempuan">Perempuan</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="u-alamat" class="form-label small fw-semibold">Alamat *</label>
                    <textarea class="form-control" id="u-alamat" name="alamat" rows="2" required></textarea>
                </div>
                <div class="col-12">
                    <label for="u-password" class="form-label small fw-semibold">Password (min. 6 karakter) *</label>
                    <input type="password" class="form-control" id="u-password" name="password" minlength="6" required>
                </div>
            </div>
        </div>
        <div class="app-dialog-footer">
            <button type="button" class="btn btn-light border" data-close-dialog>Batal</button>
            <button type="submit" class="btn btn-primary">Buat Akun</button>
        </div>
    </form>
</dialog>

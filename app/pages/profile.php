<?php
if (!isset($connect)) {
    header('Location: ../dashboard.php');
    exit;
}

$uid = (int) ($_SESSION['user_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Token keamanan tidak valid.');
        header('Location: dashboard.php?p=profile');
        exit;
    }

    $action = $_POST['profile_action'] ?? '';
    if ($action === 'update_photo') {
        if (!isset($_FILES['foto']) || $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE) {
            set_flash('warning', 'Silakan pilih file foto terlebih dahulu.');
            header('Location: dashboard.php?p=profile');
            exit;
        }

        $file = $_FILES['foto'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $msg = in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Ukuran file foto terlalu besar (maksimal 2 MB).'
                : 'Gagal mengunggah file foto. Silakan coba lagi.';
            set_flash('danger', $msg);
            header('Location: dashboard.php?p=profile');
            exit;
        }

        $maxSize = 2 * 1024 * 1024; // 2 MB
        if ($file['size'] > $maxSize) {
            set_flash('warning', 'Ukuran foto maksimal 2 MB.');
            header('Location: dashboard.php?p=profile');
            exit;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ];

        if (!isset($allowedMimes[$mimeType])) {
            set_flash('warning', 'Format foto harus JPG, PNG, WEBP, atau GIF.');
            header('Location: dashboard.php?p=profile');
            exit;
        }

        $uploadDir = dirname(__DIR__, 2) . '/assets/images/profiles';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
            set_flash('danger', 'Gagal membuat direktori penyimpanan foto.');
            header('Location: dashboard.php?p=profile');
            exit;
        }

        $newFilename = 'user_' . $uid . '_' . bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mimeType];
        $destPath    = $uploadDir . '/' . $newFilename;
        $dbFotoPath  = '../assets/images/profiles/' . $newFilename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            set_flash('danger', 'Gagal menyimpan file foto ke server.');
            header('Location: dashboard.php?p=profile');
            exit;
        }

        // Ambil path foto lama untuk dibersihkan jika berasal dari folder profiles
        $oldStmt = $connect->prepare('SELECT foto FROM `user` WHERE id = ? LIMIT 1');
        $oldFoto = '';
        if ($oldStmt) {
            $oldStmt->bind_param('i', $uid);
            $oldStmt->execute();
            $oldRow = $oldStmt->get_result()->fetch_assoc();
            $oldFoto = $oldRow['foto'] ?? '';
        }

        $stmt = $connect->prepare('UPDATE `user` SET foto = ? WHERE id = ? AND aktif = 1 AND hapus = 0');
        $stmt->bind_param('si', $dbFotoPath, $uid);
        if ($stmt->execute()) {
            $_SESSION['foto'] = $dbFotoPath;
            if (str_starts_with($oldFoto, '../assets/images/profiles/')) {
                $oldFile = $uploadDir . '/' . basename($oldFoto);
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }
            set_flash('success', 'Foto profil berhasil diperbarui.');
        } else {
            @unlink($destPath);
            set_flash('danger', 'Gagal menyimpan foto profil ke database.');
        }
    } elseif ($action === 'update_info') {
        $nama   = trim($_POST['nama_lengkap'] ?? '');
        $hp     = trim($_POST['no_hp'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        if ($nama === '' || $hp === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $alamat === '') {
            set_flash('warning', 'Pastikan nama, nomor HP, email valid, dan alamat terisi.');
            header('Location: dashboard.php?p=profile');
            exit;
        }

        $stmt = $connect->prepare('UPDATE `user` SET nama_lengkap = ?, no_hp = ?, email = ?, alamat = ? WHERE id = ?');
        $stmt->bind_param('ssssi', $nama, $hp, $email, $alamat, $uid);
        $ok = $stmt->execute();
        set_flash($ok ? 'success' : 'danger', $ok ? 'Profil berhasil diperbarui.' : 'Gagal memperbarui profil (email mungkin sudah digunakan).');
    } elseif ($action === 'change_password') {
        $oldPass = $_POST['old_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (strlen($newPass) < 6 || $newPass !== $confirm) {
            set_flash('warning', 'Password baru minimal 6 karakter dan konfirmasi harus sama.');
            header('Location: dashboard.php?p=profile');
            exit;
        }

        $q = $connect->prepare('SELECT password FROM `user` WHERE id = ? LIMIT 1');
        $q->bind_param('i', $uid);
        $q->execute();
        $row = $q->get_result()->fetch_assoc();

        if (!$row || (!password_verify($oldPass, $row['password']) && !hash_equals($row['password'], $oldPass))) {
            set_flash('danger', 'Password lama tidak sesuai.');
            header('Location: dashboard.php?p=profile');
            exit;
        }

        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $upd = $connect->prepare('UPDATE `user` SET password = ? WHERE id = ?');
        $upd->bind_param('si', $newHash, $uid);
        $upd->execute();
        set_flash('success', 'Password berhasil diubah.');
    }

    header('Location: dashboard.php?p=profile');
    exit;
}

$userStmt = $connect->prepare('SELECT username, level, nama_lengkap, nim, no_hp, email, jenis_kelamin, alamat, foto FROM `user` WHERE id = ? LIMIT 1');
$userStmt->bind_param('i', $uid);
$userStmt->execute();
$u = $userStmt->get_result()->fetch_assoc();
?>

<div class="row g-4">
    <div class="col-12 col-lg-4">
        <div class="app-card p-4 text-center">
            <img id="profilePhotoPreview" src="<?php echo e(!empty($u['foto']) ? $u['foto'] : BASE_URL . '/assets/images/default.jpg'); ?>" alt="Foto Profil" class="profile-photo-lg mb-3">
            <h2 class="h5 fw-bold mb-1"><?php echo e($u['nama_lengkap']); ?></h2>
            <p class="text-muted small mb-2">@<?php echo e($u['username']); ?></p>
            <span class="badge bg-primary"><?php echo e(level_label((int) $u['level'])); ?></span>

            <form method="post" action="dashboard.php?p=profile" enctype="multipart/form-data" class="mt-3 text-start">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="profile_action" value="update_photo">
                <label for="prof-foto" class="form-label small fw-semibold mb-1">Ubah Foto Profil</label>
                <input type="file" class="form-control form-control-sm mb-2" id="prof-foto" name="foto" accept="image/jpeg,image/png,image/webp,image/gif" required>
                <div class="d-grid">
                    <button type="submit" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-camera me-1"></i>Simpan Foto
                    </button>
                </div>
                <div class="form-text" style="font-size: 0.72rem;">Format: JPG, PNG, WEBP, GIF. Maks. 2 MB.</div>
            </form>

            <hr class="my-3">
            <div class="text-start small">
                <div class="mb-2"><span class="text-muted d-block">NIM / ID</span><strong><?php echo e($u['nim']); ?></strong></div>
                <div class="mb-2"><span class="text-muted d-block">Jenis Kelamin</span><strong><?php echo e(ucfirst($u['jenis_kelamin'])); ?></strong></div>
                <div><span class="text-muted d-block">Email</span><strong><?php echo e($u['email']); ?></strong></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="app-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3">Informasi Pribadi</h3>
            <form method="post" action="dashboard.php?p=profile">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="profile_action" value="update_info">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="prof-nama" class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" class="form-control" id="prof-nama" name="nama_lengkap" value="<?php echo e($u['nama_lengkap']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="prof-hp" class="form-label small fw-semibold">No. HP</label>
                        <input type="tel" class="form-control" id="prof-hp" name="no_hp" value="<?php echo e($u['no_hp']); ?>" required>
                    </div>
                    <div class="col-12">
                        <label for="prof-email" class="form-label small fw-semibold">Email</label>
                        <input type="email" class="form-control" id="prof-email" name="email" value="<?php echo e($u['email']); ?>" required>
                    </div>
                    <div class="col-12">
                        <label for="prof-alamat" class="form-label small fw-semibold">Alamat</label>
                        <textarea class="form-control" id="prof-alamat" name="alamat" rows="2" required><?php echo e($u['alamat']); ?></textarea>
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="app-card p-4">
            <h3 class="h6 fw-bold mb-3">Keamanan &amp; Ganti Password</h3>
            <form method="post" action="dashboard.php?p=profile">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="profile_action" value="change_password">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="prof-old-pass" class="form-label small fw-semibold">Password Lama</label>
                        <input type="password" class="form-control" id="prof-old-pass" name="old_password" autocomplete="current-password" required>
                    </div>
                    <div class="col-md-6">
                        <label for="prof-new-pass" class="form-label small fw-semibold">Password Baru</label>
                        <input type="password" class="form-control" id="prof-new-pass" name="new_password" autocomplete="new-password" minlength="6" required>
                    </div>
                    <div class="col-md-6">
                        <label for="prof-conf-pass" class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                        <input type="password" class="form-control" id="prof-conf-pass" name="confirm_password" autocomplete="new-password" minlength="6" required>
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-outline-primary">Ubah Password</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('prof-foto')?.addEventListener('change', function (e) {
    const file = e.target.files?.[0];
    if (!file) return;
    const preview = document.getElementById('profilePhotoPreview');
    if (preview) {
        preview.src = URL.createObjectURL(file);
    }
});
</script>

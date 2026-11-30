<?php
if (!isset($connect)) {
    header('Location: ../dashboard.php');
    exit;
}

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $registrationId = filter_input(INPUT_POST, 'registration_id', FILTER_VALIDATE_INT);
    $action         = $_POST['verification_action'] ?? '';

    if (
        !verify_csrf($_POST['csrf_token'] ?? '')
        || !$registrationId
        || !in_array($action, ['verify', 'reject'], true)
    ) {
        set_flash('danger', 'Permintaan verifikasi tidak valid.');
        header('Location: dashboard.php?p=user_verification');
        exit;
    }

    if ($action === 'verify') {
        if (!$connect->begin_transaction()) {
            set_flash('danger', 'Gagal memulai transaksi verifikasi.');
            header('Location: dashboard.php?p=user_verification');
            exit;
        }

        $registration = $connect->prepare('SELECT username, nama_lengkap, nim, no_hp, email, jenis_kelamin, alamat, password, foto FROM `registrasi` WHERE id = ? FOR UPDATE');
        $registration->bind_param('i', $registrationId);
        $registration->execute();
        $pendingUser = $registration->get_result()->fetch_assoc();

        if (!$pendingUser) {
            $connect->rollback();
            set_flash('warning', 'Data pendaftaran sudah diproses atau tidak ditemukan.');
            header('Location: dashboard.php?p=user_verification');
            exit;
        }

        $level = 1;
        $aktif = 1;
        $hapus = 0;
        $foto  = !empty($pendingUser['foto']) ? $pendingUser['foto'] : '../assets/images/default.jpg';

        $insertUser = $connect->prepare('INSERT INTO `user` (level, username, nama_lengkap, nim, no_hp, email, jenis_kelamin, alamat, password, foto, aktif, hapus) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $insertUser->bind_param(
            'isssssssssii',
            $level,
            $pendingUser['username'],
            $pendingUser['nama_lengkap'],
            $pendingUser['nim'],
            $pendingUser['no_hp'],
            $pendingUser['email'],
            $pendingUser['jenis_kelamin'],
            $pendingUser['alamat'],
            $pendingUser['password'],
            $foto,
            $aktif,
            $hapus
        );

        if (!$insertUser->execute()) {
            $connect->rollback();
            set_flash('danger', 'Gagal memindahkan data registrasi ke tabel user.');
            header('Location: dashboard.php?p=user_verification');
            exit;
        }

        $deleteReg = $connect->prepare('DELETE FROM `registrasi` WHERE id = ?');
        $deleteReg->bind_param('i', $registrationId);
        if (!$deleteReg->execute() || $deleteReg->affected_rows !== 1) {
            $connect->rollback();
            set_flash('danger', 'Gagal membersihkan antrean registrasi.');
            header('Location: dashboard.php?p=user_verification');
            exit;
        }

        $connect->commit();
        set_flash('success', 'Akun "' . $pendingUser['username'] . '" berhasil diverifikasi dan diaktifkan.');
    } else {
        $deleteReg = $connect->prepare('DELETE FROM `registrasi` WHERE id = ?');
        $deleteReg->bind_param('i', $registrationId);
        $deleteReg->execute();
        if ($deleteReg->affected_rows === 1) {
            set_flash('success', 'Pendaftaran berhasil ditolak dan dihapus.');
        } else {
            set_flash('warning', 'Data pendaftaran tidak ditemukan.');
        }
    }

    header('Location: dashboard.php?p=user_verification');
    exit;
}

$result = $connect->query('SELECT id, username, nama_lengkap, nim, no_hp, email, jenis_kelamin, alamat, foto, log FROM `registrasi` ORDER BY id DESC');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-1">Verifikasi User Registrasi</h2>
        <p class="text-muted small mb-0">Setujui pendaftaran baru untuk mengaktifkan akun atau tolak untuk menghapusnya.</p>
    </div>
</div>

<div class="app-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h3 class="h6 fw-bold mb-0" id="verif-table-title">Pendaftaran Menunggu Verifikasi</h3>
        <span class="badge bg-primary-subtle text-primary-emphasis"><?php echo $result ? $result->num_rows : 0; ?> Data</span>
    </div>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="verif-table-title">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Username</th>
                    <th>Nama Lengkap</th>
                    <th>NIM</th>
                    <th>No. HP</th>
                    <th>Email</th>
                    <th>Jenis Kelamin</th>
                    <th>Alamat</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <?php
                            $fotoFile = !empty($row['foto']) ? basename($row['foto']) : 'default.jpg';
                            $fotoPath = file_exists(__DIR__ . '/../../assets/images/' . $fotoFile)
                                ? '../assets/images/' . rawurlencode($fotoFile)
                                : '../assets/images/default.jpg';
                        ?>
                        <tr>
                            <td>
                                <img src="<?php echo e($fotoPath); ?>" alt="Foto <?php echo e($row['nama_lengkap']); ?>" width="40" height="40" class="rounded-circle border" style="object-fit: cover;">
                            </td>
                            <td class="fw-semibold"><?php echo e($row['username']); ?></td>
                            <td><?php echo e($row['nama_lengkap']); ?></td>
                            <td><?php echo e($row['nim']); ?></td>
                            <td><?php echo e($row['no_hp']); ?></td>
                            <td><?php echo e($row['email']); ?></td>
                            <td><?php echo e(ucfirst($row['jenis_kelamin'])); ?></td>
                            <td><?php echo e($row['alamat']); ?></td>
                            <td class="text-end text-nowrap">
                                <form method="post" action="dashboard.php?p=user_verification" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="registration_id" value="<?php echo (int) $row['id']; ?>">
                                    <button type="submit" name="verification_action" value="verify" class="btn btn-success btn-sm">
                                        <i class="bi bi-check-lg me-1"></i>Verifikasi
                                    </button>
                                    <button type="submit" name="verification_action" value="reject" class="btn btn-outline-danger btn-sm" onclick="return confirm('Tolak pendaftaran user ini?');">
                                        <i class="bi bi-x-lg me-1"></i>Tolak
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Tidak ada pendaftaran yang menunggu verifikasi.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

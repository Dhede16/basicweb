<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['username'])) {
    header('Location: ../public/index.php?status=warning&msg=' . urlencode('Silakan login terlebih dahulu!'));
    exit;
}

if (!in_array((int) ($_SESSION['level'] ?? 0), [2, 3], true)) {
    header('Location: dashboard.php');
    exit;
}

if (!isset($connect)) {
    require_once __DIR__ . '/../../config/database.php';
}

if (empty($_SESSION['verification_csrf_token'])) {
    $_SESSION['verification_csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $registrationId = filter_input(INPUT_POST, 'registration_id', FILTER_VALIDATE_INT);
    $action = $_POST['verification_action'] ?? '';

    if (
        !is_string($token)
        || !hash_equals($_SESSION['verification_csrf_token'], $token)
        || !$registrationId
        || !in_array($action, ['verify', 'reject'], true)
    ) {
        header('Location: dashboard.php?p=user_verification&notice=invalid');
        exit;
    }

    if ($action === 'verify') {
        if (!$connect->begin_transaction()) {
            error_log('Gagal memulai transaksi verifikasi user: ' . $connect->error);
            header('Location: dashboard.php?p=user_verification&notice=failed');
            exit;
        }

        $registration = $connect->prepare('SELECT username, nama_lengkap, nim, no_hp, email, jenis_kelamin, alamat, password, foto FROM `registrasi` WHERE id = ? FOR UPDATE');
        if (!$registration) {
            error_log('Gagal menyiapkan data registrasi: ' . $connect->error);
            $connect->rollback();
            header('Location: dashboard.php?p=user_verification&notice=failed');
            exit;
        }

        $registration->bind_param('i', $registrationId);
        if (!$registration->execute()) {
            error_log('Gagal mengambil data registrasi: ' . $registration->error);
            $connect->rollback();
            header('Location: dashboard.php?p=user_verification&notice=failed');
            exit;
        }

        $pendingUser = $registration->get_result()->fetch_assoc();
        if (!$pendingUser) {
            $connect->rollback();
            header('Location: dashboard.php?p=user_verification&notice=not_found');
            exit;
        }

        $level = 1;
        $aktif = 1;
        $hapus = 0;
        $foto = !empty($pendingUser['foto']) ? $pendingUser['foto'] : '../assets/images/default.jpg';
        $insertUser = $connect->prepare('INSERT INTO `user` (level, username, nama_lengkap, nim, no_hp, email, jenis_kelamin, alamat, password, foto, aktif, hapus) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$insertUser) {
            error_log('Gagal menyiapkan pemindahan data registrasi ke user: ' . $connect->error);
            $connect->rollback();
            header('Location: dashboard.php?p=user_verification&notice=failed');
            exit;
        }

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
            error_log('Gagal memindahkan registrasi ke user: ' . $insertUser->error);
            $connect->rollback();
            header('Location: dashboard.php?p=user_verification&notice=failed');
            exit;
        }

        $deleteRegistration = $connect->prepare('DELETE FROM `registrasi` WHERE id = ?');
        if (!$deleteRegistration) {
            error_log('Gagal menyiapkan penghapusan data registrasi: ' . $connect->error);
            $connect->rollback();
            header('Location: dashboard.php?p=user_verification&notice=failed');
            exit;
        }

        $deleteRegistration->bind_param('i', $registrationId);
        if (!$deleteRegistration->execute() || $deleteRegistration->affected_rows !== 1) {
            error_log('Gagal menghapus data registrasi setelah persetujuan: ' . $deleteRegistration->error);
            $connect->rollback();
            header('Location: dashboard.php?p=user_verification&notice=failed');
            exit;
        }

        if (!$connect->commit()) {
            error_log('Gagal menyelesaikan transaksi verifikasi user: ' . $connect->error);
            $connect->rollback();
            header('Location: dashboard.php?p=user_verification&notice=failed');
            exit;
        }

        $notice = 'verified';
    } else {
        $deleteRegistration = $connect->prepare('DELETE FROM `registrasi` WHERE id = ?');
        if (!$deleteRegistration) {
            error_log('Gagal menyiapkan penolakan registrasi: ' . $connect->error);
            header('Location: dashboard.php?p=user_verification&notice=failed');
            exit;
        }

        $deleteRegistration->bind_param('i', $registrationId);
        if (!$deleteRegistration->execute()) {
            error_log('Gagal menghapus registrasi yang ditolak: ' . $deleteRegistration->error);
            header('Location: dashboard.php?p=user_verification&notice=failed');
            exit;
        }

        $notice = $deleteRegistration->affected_rows === 1 ? 'rejected' : 'not_found';
    }

    header('Location: dashboard.php?p=user_verification&notice=' . $notice);
    exit;
}

$result = $connect->query('SELECT id, username, nama_lengkap, nim, no_hp, email, jenis_kelamin, alamat, foto FROM `registrasi` ORDER BY id DESC');
if (!$result) {
    error_log('Gagal mengambil daftar user untuk verifikasi: ' . $connect->error);
}

$notices = [
    'verified' => ['success', 'Akun berhasil diverifikasi.'],
    'rejected' => ['success', 'Pendaftaran berhasil ditolak.'],
    'invalid' => ['danger', 'Permintaan tidak valid. Silakan coba kembali.'],
    'failed' => ['danger', 'Aksi tidak dapat diproses. Silakan coba kembali.'],
    'not_found' => ['warning', 'Data sudah diproses atau tidak ditemukan.'],
];
$notice = $notices[$_GET['notice'] ?? ''] ?? null;
?>

<div>
    <h3>Verifikasi User Registrasi</h3>
    <hr>
    <p>Setujui pendaftaran untuk mengaktifkan akun atau tolak untuk menghapusnya dari daftar verifikasi.</p>
</div>

<?php if ($notice): ?>
    <div class="alert alert-<?php echo htmlspecialchars($notice[0], ENT_QUOTES, 'UTF-8'); ?>" role="alert">
        <?php echo htmlspecialchars($notice[1], ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>

<div class="container-fluid px-0 mt-3">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Pendaftaran Menunggu Verifikasi</h5>
            <span class="badge bg-primary"><?php echo $result ? $result->num_rows : 0; ?> Data</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover table-bordered mb-0 align-middle text-nowrap">
                    <thead class="table-dark text-center align-middle">
                        <tr>
                            <th>Foto</th>
                            <th>Username</th>
                            <th>Nama Lengkap</th>
                            <th>NIM</th>
                            <th>No. HP</th>
                            <th>Email</th>
                            <th>Jenis Kelamin</th>
                            <th>Alamat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <?php
                                    $foto_file = !empty($row['foto']) ? basename($row['foto']) : 'default.jpg';
                                    $foto_path = file_exists(__DIR__ . '/../../assets/images/' . $foto_file)
                                        ? '../assets/images/' . rawurlencode($foto_file)
                                        : '../assets/images/default.jpg';
                                ?>
                                <tr>
                                    <td class="text-center">
                                        <img src="<?php echo htmlspecialchars($foto_path, ENT_QUOTES, 'UTF-8'); ?>" alt="Foto User" width="45" height="45" class="rounded-circle border" style="object-fit: cover;">
                                    </td>
                                    <td><?php echo htmlspecialchars($row['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['nama_lengkap'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['nim'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['no_hp'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['jenis_kelamin'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['alamat'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        <form method="post" action="dashboard.php?p=user_verification" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['verification_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="registration_id" value="<?php echo (int) $row['id']; ?>">
                                            <button type="submit" name="verification_action" value="verify" class="btn btn-success btn-sm">Verifikasi</button>
                                            <button type="submit" name="verification_action" value="reject" class="btn btn-danger btn-sm" onclick="return confirm('Tolak pendaftaran user ini?');">Tolak</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php elseif ($result): ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">Tidak ada pendaftaran yang menunggu verifikasi.</td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center text-danger py-4">Daftar user gagal dimuat.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

// Logout handler
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
    header('Location: ../../public/index.php?status=success&msg=' . urlencode('Anda telah berhasil logout.'));
    exit;
}

// Registrasi akun baru
if (isset($_POST['action']) && $_POST['action'] === 'register') {
    $nama             = trim($_POST['nama'] ?? '');
    $nim              = trim($_POST['nim'] ?? '');
    $no_hp            = trim($_POST['no_hp'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $gender           = $_POST['gender'] ?? '';
    $alamat           = trim($_POST['alamat'] ?? '');
    $username         = trim($_POST['uname'] ?? '');
    $password         = $_POST['psw'] ?? '';
    $password_confirm = $_POST['psw_confirm'] ?? '';

    if ($nama === '' || $nim === '' || $no_hp === '' || $email === '' || $gender === '' || $alamat === '' || $username === '' || $password === '') {
        header('Location: ../../public/index.php?status=warning&msg=' . urlencode('Semua field registrasi harus diisi!'));
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9]{10,15}$/', $no_hp)) {
        header('Location: ../../public/index.php?status=warning&msg=' . urlencode('Format email atau nomor HP tidak valid!'));
        exit;
    }

    if (!in_array($gender, ['laki-laki', 'perempuan'], true)) {
        header('Location: ../../public/index.php?status=warning&msg=' . urlencode('Jenis kelamin tidak valid!'));
        exit;
    }

    if (strlen($password) < 6) {
        header('Location: ../../public/index.php?status=warning&msg=' . urlencode('Password minimal 6 karakter!'));
        exit;
    }

    if ($password !== $password_confirm) {
        header('Location: ../../public/index.php?status=warning&msg=' . urlencode('Konfirmasi password tidak sama!'));
        exit;
    }

    $check = $connect->prepare(
        'SELECT id FROM `user` WHERE username = ? OR nim = ? OR email = ?
         UNION ALL
         SELECT id FROM `registrasi` WHERE username = ? OR nim = ? OR email = ?
         LIMIT 1'
    );
    if (!$check) {
        error_log('Gagal menyiapkan pemeriksaan data registrasi: ' . $connect->error);
        header('Location: ../../public/index.php?status=error&msg=' . urlencode('Registrasi gagal diproses. Silakan coba kembali.'));
        exit;
    }
    $check->bind_param('ssssss', $username, $nim, $email, $username, $nim, $email);
    if (!$check->execute()) {
        error_log('Gagal memeriksa duplikasi data registrasi: ' . $check->error);
        header('Location: ../../public/index.php?status=error&msg=' . urlencode('Registrasi gagal diproses. Silakan coba kembali.'));
        exit;
    }
    $existing = $check->get_result();

    if ($existing->num_rows > 0) {
        header('Location: ../../public/index.php?status=error&msg=' . urlencode('Username, NIM, atau email sudah terdaftar!'));
        exit;
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $insert = $connect->prepare('INSERT INTO `registrasi` (username, nama_lengkap, nim, no_hp, email, jenis_kelamin, alamat, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$insert) {
        error_log('Gagal menyiapkan penyimpanan registrasi: ' . $connect->error);
        header('Location: ../../public/index.php?status=error&msg=' . urlencode('Registrasi gagal disimpan ke database.'));
        exit;
    }
    $insert->bind_param('ssssssss', $username, $nama, $nim, $no_hp, $email, $gender, $alamat, $hashedPassword);

    if ($insert->execute()) {
        header('Location: ../../public/index.php?status=success&msg=' . urlencode('Registrasi berhasil! Akun Anda menunggu verifikasi admin.'));
    } else {
        error_log('Gagal menyimpan registrasi: ' . $insert->error);
        header('Location: ../../public/index.php?status=error&msg=' . urlencode('Registrasi gagal disimpan ke database.'));
    }
    exit;
}

// Login handler
if (isset($_POST['submit'])) {
    if (empty($_POST['role']) || empty($_POST['user']) || empty($_POST['psw'])) {
        header('Location: ../../public/index.php?status=warning&msg=' . urlencode('Semua field harus diisi!'));
        exit;
    }

    $level    = filter_var($_POST['role'], FILTER_VALIDATE_INT);
    $username = trim($_POST['user']);
    $password = $_POST['psw'];

    if (!in_array($level, [1, 2, 3], true)) {
        header('Location: ../../public/index.php?status=warning&msg=' . urlencode('Level akses tidak valid!'));
        exit;
    }

    $login = $connect->prepare('SELECT id, level, username, nama_lengkap, nim, email, foto, password FROM `user` WHERE level = ? AND username = ? AND aktif = 1 AND hapus = 0 LIMIT 1');
    if (!$login) {
        error_log('Gagal menyiapkan query login: ' . $connect->error);
        header('Location: ../../public/index.php?status=error&msg=' . urlencode('Terjadi kesalahan sistem. Silakan coba kembali.'));
        exit;
    }
    $login->bind_param('is', $level, $username);
    $login->execute();
    $result = $login->get_result();
    $row    = $result->fetch_assoc();

    $validPassword = false;
    if ($row) {
        if (password_verify($password, $row['password'])) {
            $validPassword = true;
        } elseif (hash_equals($row['password'], $password)) {
            // Kompatibilitas password lama (plain text) -> otomatis upgrade ke bcrypt
            $validPassword = true;
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $rehash = $connect->prepare('UPDATE `user` SET password = ? WHERE id = ?');
            if ($rehash) {
                $rehash->bind_param('si', $newHash, $row['id']);
                $rehash->execute();
            }
        }
    }

    if ($row && $validPassword) {
        session_regenerate_id(true);
        $_SESSION['user_id']  = (int) $row['id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['level']    = (int) $row['level'];
        $_SESSION['nama']     = $row['nama_lengkap'];
        $_SESSION['nim']      = $row['nim'];
        $_SESSION['email']    = $row['email'];
        $_SESSION['foto']     = $row['foto'];

        header('Location: ../../app/dashboard.php');
        exit;
    }

    header('Location: ../../public/index.php?status=error&msg=' . urlencode('Username, password, atau level akses salah / akun belum diverifikasi!'));
    exit;
}

header('Location: ../../public/index.php');
exit;

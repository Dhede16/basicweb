<?php
    session_start();
    include __DIR__ . '/../../config/database.php';

    if (isset($_POST['action']) && $_POST['action'] === 'register') {
        $nama     = trim($_POST['nama']        ?? '');
        $nim      = trim($_POST['nim']         ?? '');
        $no_hp    = trim($_POST['no_hp']       ?? '');
        $email    = trim($_POST['email']       ?? '');
        $gender   =      $_POST['gender']      ?? '';
        $alamat   = trim($_POST['alamat']      ?? '');
        $username = trim($_POST['uname']       ?? '');
        $password =      $_POST['psw']         ?? '';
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

        $insert = $connect->prepare('INSERT INTO `registrasi` (username, nama_lengkap, nim, no_hp, email, jenis_kelamin, alamat, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$insert) {
            error_log('Gagal menyiapkan penyimpanan registrasi: ' . $connect->error);
            header('Location: ../../public/index.php?status=error&msg=' . urlencode('Registrasi gagal disimpan ke database.'));
            exit;
        }
        $insert->bind_param('ssssssss', $username, $nama, $nim, $no_hp, $email, $gender, $alamat, $password);

        if ($insert->execute()) {
            header('Location: ../../public/index.php?status=success&msg=' . urlencode('Registrasi berhasil. Akun menunggu verifikasi admin.'));
        } else {
            error_log('Gagal menyimpan registrasi: ' . $insert->error);
            header('Location: ../../public/index.php?status=error&msg=' . urlencode('Registrasi gagal disimpan ke database.'));
        }
        exit;
    }

    if (isset($_POST['submit'])) {
        if (empty($_POST['role']) || empty($_POST['user']) || empty($_POST['psw'])) {
            header('Location: ../../public/index.php?status=warning&msg=' . urlencode('Semua field harus diisi!'));
            exit;
        }

        $level    = filter_var($_POST['role'], FILTER_VALIDATE_INT);
        $username = trim($_POST['user']);
        $password =      $_POST['psw'];

        if (!in_array($level, [1, 2, 3], true)) {
            header('Location: ../../public/index.php?status=warning&msg=' . urlencode('Level akses tidak valid!'));
            exit;
        }

        $login = $connect->prepare('SELECT id, level, username, password FROM `user` WHERE level = ? AND username = ? AND aktif = 1 AND hapus = 0');
        $login->bind_param('is', $level, $username);
        $login->execute();
        $result = $login->get_result();
        $row    = $result->fetch_assoc();

        if ($row && hash_equals($row['password'], $password)) {
            $_SESSION['username'] = $username;
            $_SESSION['level']    = $row['level'];
            $_SESSION['user_id']  = $row['id'];
            header('Location: ../../app/dashboard.php');
            exit;
        } else {
            header('Location: ../../public/index.php?status=error&msg=' . urlencode('Username atau password salah atau akun belum diverifikasi!'));
            exit;
        }
    }

?>
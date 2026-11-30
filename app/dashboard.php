<?php

  session_start();
  require_once __DIR__ . '/../config/database.php';

  if (!isset($_SESSION['username'])) {
      header('Location: ../public/index.php?status=warning&msg=' . urlencode('Silakan login terlebih dahulu!'));
      exit;
  }

  // Fungsi kecil untuk mencegah XSS saat menampilkan data
  function e($text) {
      return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
  }

  $get = [
    'user'  => $_SESSION['username'] ?? '',
    'level' => $_SESSION['level'] ?? '',
    'nim'   => $_SESSION['nim'] ?? '',
    'nama'  => $_SESSION['nama'] ?? '',
    'email' => $_SESSION['email'] ?? '',
    'foto'  => $_SESSION['foto'] ?? ''
  ];

  // Ambil data profil terbaru dari database
  $username = $_SESSION['username'];
  $level    = (int) ($_SESSION['level'] ?? 0);
  $profile  = $connect->prepare('SELECT username, level, nim, nama_lengkap, email, foto FROM `user` WHERE level = ? AND username = ?');
  $profile->bind_param('is', $level, $username);
  $profile->execute();
  $result = $profile->get_result();

  if ($row = $result->fetch_assoc()) {
      $get['user']  = $row['username'];
      $get['level'] = $row['level'];
      $get['nim']   = $row['nim'];
      $get['nama']  = $row['nama_lengkap'];
      $get['email'] = $row['email'];
      $get['foto']  = $row['foto'];
  }

  if (empty($get['foto'])) {
      $get['foto'] = '../assets/images/default.jpg';
  }

  // Halaman yang diminta (hanya huruf, angka, underscore)
  $p = $_GET['p'] ?? '';

?>

<!DOCTYPE html>
<html lang="id">
<head>
  <title>Dashboard | Sistem Inventory PT Adalah Pokoknya</title>

  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

  <style>
    body { background-color: #f4f6f9; }

    /* Header perusahaan */
    .company-header { background: #fff; border-bottom: 3px solid #0d6efd; }
    .company-header img { object-fit: contain; }

    /* Foto profil bulat */
    .profile-photo {
      width: 140px;
      height: 140px;
      object-fit: cover;
      border: 4px solid #e9ecef;
    }

    .card { border: none; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08); }
  </style>
</head>
<body class="d-flex flex-column min-vh-100">

<!-- Header perusahaan -->
<header class="company-header py-3">
  <div class="container">
    <div class="row align-items-center text-center text-md-start">
      <div class="col-md-2 text-center">
        <img src="../assets/images/pertamina.png" alt="Logo Perusahaan" height="100">
      </div>

      <div class="col-md-8">
        <h3 class="fw-bold mb-1">PT Adalah Pokoknya</h3>
        <p class="mb-0 text-muted">Jl. Ciptomangun Kusumo No. 23</p>
        <p class="mb-0 text-muted small">
          Telp. 085651371755 &bull; Fax. 087678765454 &bull; Email: prabowo99@gmail.com
        </p>
      </div>

      <div class="col-md-2 text-center">
        <img src="../assets/images/maskot.jpg" alt="Maskot" height="100" class="rounded">
      </div>
    </div>
  </div>
</header>

<!-- Navbar -->
<nav class="navbar navbar-expand-md bg-dark navbar-dark sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="dashboard.php"><i class="bi bi-box-seam me-1"></i> Inventory</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="menuUtama">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link <?php echo $p === '' ? 'active' : ''; ?>" href="dashboard.php">
            <i class="bi bi-house-door"></i> Home
          </a>
        </li>

        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
            <i class="bi bi-people"></i> Manajemen User
          </a>
          <ul class="dropdown-menu">
            <?php if (in_array($level, [2, 3], true)): ?>
              <li><a class="dropdown-item" href="dashboard.php?p=user_verification">Verifikasi User</a></li>
            <?php endif; ?>
            <li><a class="dropdown-item" href="#">Supplier</a></li>
            <li><a class="dropdown-item" href="#">Customer</a></li>
            <li><a class="dropdown-item" href="#">User</a></li>
          </ul>
        </li>

        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
            <i class="bi bi-database"></i> Manajemen Data
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="#">Kategori Barang</a></li>
            <li><a class="dropdown-item" href="#">Data Barang</a></li>
          </ul>
        </li>

        <li class="nav-item">
          <a class="nav-link disabled" href="#"><i class="bi bi-eye"></i> View</a>
        </li>
        <li class="nav-item">
          <a class="nav-link disabled" href="#"><i class="bi bi-file-earmark-text"></i> Laporan</a>
        </li>
      </ul>

      <span class="navbar-text me-3 small">
        <i class="bi bi-person-circle"></i> <?php echo e($get['user']); ?>
      </span>
      <a href="../public/index.php" class="btn btn-outline-light btn-sm">
        <i class="bi bi-box-arrow-right"></i> Logout
      </a>
    </div>
  </div>
</nav>

<!-- Konten -->
<main class="container my-4 flex-grow-1">
  <div class="row g-4">

    <!-- Sidebar profil -->
    <aside class="col-md-4">
      <div class="card">
        <div class="card-body text-center">
          <img src="<?php echo e($get['foto']); ?>" alt="Foto profil" class="profile-photo rounded-circle mb-3">
          <h5 class="mb-0"><?php echo e($get['nama']); ?></h5>
          <p class="text-muted"><?php echo e($get['user']); ?></p>
          <span class="badge bg-primary">Level <?php echo e($get['level']); ?></span>
        </div>

        <ul class="list-group list-group-flush">
          <li class="list-group-item">
            <small class="text-muted d-block">NIM</small>
            <?php echo e($get['nim']); ?>
          </li>
          <li class="list-group-item">
            <small class="text-muted d-block">Email</small>
            <?php echo e($get['email']); ?>
          </li>
        </ul>
      </div>
    </aside>

    <!-- Konten utama -->
    <section class="col-md-8">
      <div class="card">
        <div class="card-body">
          <?php
            $pages_dir = __DIR__ . '/pages';

            if ($p === '') {
              // Halaman awal
              if (file_exists(__DIR__ . '/home.php')) {
                include __DIR__ . '/home.php';
              } else {
                echo '<h4>Selamat Datang, ' . e($get['nama']) . '</h4>';
                echo '<p class="text-muted mb-0">Selamat datang di Sistem Inventory PT Adalah Pokoknya.</p>';
              }
            } elseif (preg_match('/^[a-zA-Z0-9_]+$/', $p) && file_exists($pages_dir . '/' . $p . '.php')) {
              // Hanya file di folder pages yang boleh di-include
              include $pages_dir . '/' . $p . '.php';
            } else {
              echo '<div class="alert alert-warning mb-0">Halaman tidak ditemukan.</div>';
            }
          ?>
        </div>
      </div>
    </section>

  </div>
</main>

<!-- Footer -->
<footer class="bg-dark text-white text-center py-3 mt-auto">
  <small>&copy; <?php echo date('Y'); ?> PT Adalah Pokoknya. Seluruh hak cipta dilindungi.</small>
</footer>

</body>
</html>
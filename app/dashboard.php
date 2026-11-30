<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/database.php';

require_login();

$username = $_SESSION['username'];
$level    = (int) ($_SESSION['level'] ?? 1);
$userId   = (int) ($_SESSION['user_id'] ?? 0);

// Ambil data profil terbaru dari database
$get = [
    'id'    => $userId,
    'user'  => $username,
    'level' => $level,
    'nim'   => $_SESSION['nim'] ?? '-',
    'nama'  => $_SESSION['nama'] ?? $username,
    'email' => $_SESSION['email'] ?? '-',
    'foto'  => resolve_user_photo($_SESSION['foto'] ?? null),
];

$profileStmt = $connect->prepare('SELECT id, username, level, nim, nama_lengkap, email, foto FROM `user` WHERE username = ? AND aktif = 1 AND hapus = 0 LIMIT 1');
if ($profileStmt) {
    $profileStmt->bind_param('s', $username);
    $profileStmt->execute();
    if ($row = $profileStmt->get_result()->fetch_assoc()) {
        $get['id']    = (int) $row['id'];
        $get['user']  = $row['username'];
        $get['level'] = (int) $row['level'];
        $get['nim']   = $row['nim'];
        $get['nama']  = $row['nama_lengkap'];
        $get['email'] = $row['email'];
        $get['foto']  = resolve_user_photo($row['foto'] ?? null);

        $_SESSION['user_id'] = $get['id'];
        $_SESSION['level']   = $get['level'];
        $_SESSION['nama']    = $get['nama'];
        $_SESSION['foto']    = $get['foto'];
        $level = $get['level'];
    }
}

// Hitung jumlah pendaftaran pending untuk badge sidebar
$pendingCount = 0;
if (is_admin()) {
    $pendingRes = $connect->query('SELECT COUNT(*) AS total FROM `registrasi`');
    if ($pendingRes && $pendingRow = $pendingRes->fetch_assoc()) {
        $pendingCount = (int) $pendingRow['total'];
    }
}

$p = $_GET['p'] ?? '';
$allowedPages = [
    ''                   => 'Dashboard',
    'items'              => 'Data Barang',
    'categories'         => 'Kategori Barang',
    'stock_transactions' => 'Transaksi Stok',
    'reports'            => 'Laporan Inventory',
    'suppliers'          => 'Data Supplier',
    'customers'          => 'Data Customer',
    'users'              => 'Manajemen User',
    'user_verification'  => 'Verifikasi User',
    'profile'            => 'Profil Saya',
];

$pageTitle = $allowedPages[$p] ?? 'Halaman Tidak Ditemukan';

$csrfToken = csrf_token();

// Render halaman target lebih dulu agar header('Location: ...') pada handler POST
// berjalan sebelum output HTML dimulai.
ob_start();
$pagesDir = __DIR__ . '/pages';
if ($p === '') {
    include __DIR__ . '/home.php';
} elseif (array_key_exists($p, $allowedPages) && preg_match('/^[a-zA-Z0-9_]+$/', $p) && file_exists($pagesDir . '/' . $p . '.php')) {
    include $pagesDir . '/' . $p . '.php';
} else {
    echo '<div class="app-card p-4 text-center">';
    echo '<i class="bi bi-exclamation-triangle fs-1 text-warning"></i>';
    echo '<h2 class="h5 mt-2">Halaman Tidak Ditemukan</h2>';
    echo '<p class="text-muted">Halaman yang Anda minta tidak tersedia.</p>';
    echo '<a href="dashboard.php" class="btn btn-primary btn-sm">Kembali ke Dashboard</a>';
    echo '</div>';
}
$pageContent = ob_get_clean();

// Tangkap flash message jika ada
$flash = get_flash();

// Helper render menu sidebar (dipakai di desktop & offcanvas mobile)
function render_sidebar_nav(string $currentPage, int $level, int $pendingCount): void
{
    $isAdmin = in_array($level, [2, 3], true);
    $navLink = function (string $slug, string $icon, string $label, ?int $badge = null) use ($currentPage) {
        $href = $slug === '' ? 'dashboard.php' : 'dashboard.php?p=' . urlencode($slug);
        $aria = $currentPage === $slug ? ' aria-current="page"' : '';
        $badgeHtml = ($badge !== null && $badge > 0)
            ? '<span class="badge rounded-pill bg-warning text-dark">' . $badge . '</span>'
            : '';
        return '<li><a class="sidebar-link" href="' . $href . '"' . $aria . '>'
            . '<span class="sidebar-link-main"><i class="bi ' . $icon . '" aria-hidden="true"></i><span>' . e($label) . '</span></span>'
            . $badgeHtml
            . '</a></li>';
    };
    ?>
    <nav class="sidebar-nav" aria-label="Navigasi Utama">
        <div class="sidebar-section">Utama</div>
        <ul class="sidebar-list">
            <?php echo $navLink('', 'bi-grid-1x2-fill', 'Dashboard'); ?>
        </ul>

        <div class="sidebar-section">Inventory</div>
        <ul class="sidebar-list">
            <?php echo $navLink('items', 'bi-box-seam', 'Data Barang'); ?>
            <?php echo $navLink('categories', 'bi-tags', 'Kategori Barang'); ?>
            <?php echo $navLink('stock_transactions', 'bi-arrow-left-right', 'Transaksi Stok'); ?>
            <?php echo $navLink('reports', 'bi-file-earmark-bar-graph', 'Laporan'); ?>
        </ul>

        <div class="sidebar-section">Mitra &amp; Pengguna</div>
        <ul class="sidebar-list">
            <?php echo $navLink('suppliers', 'bi-truck', 'Supplier'); ?>
            <?php echo $navLink('customers', 'bi-building', 'Customer'); ?>
            <?php if ($isAdmin): ?>
                <?php echo $navLink('users', 'bi-people', 'Manajemen User'); ?>
                <?php echo $navLink('user_verification', 'bi-person-check', 'Verifikasi User', $pendingCount); ?>
            <?php endif; ?>
        </ul>

        <div class="sidebar-section">Akun</div>
        <ul class="sidebar-list">
            <?php echo $navLink('profile', 'bi-person-circle', 'Profil Saya'); ?>
            <li>
                <a class="sidebar-link text-danger-emphasis" href="controllers/AuthController.php?action=logout">
                    <span class="sidebar-link-main"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span>Logout</span></span>
                </a>
            </li>
        </ul>
    </nav>
    <?php
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> | Sistem Inventory PT Adalah Pokoknya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/dashboard.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/dashboard.css'); ?>">
</head>
<body>
<div class="app-layout">
    <!-- Sidebar Desktop -->
    <aside class="app-sidebar desktop-only" id="desktopSidebar">
        <a href="dashboard.php" class="sidebar-brand">
            <div class="sidebar-brand-icon" aria-hidden="true">
                <i class="bi bi-box-seam-fill"></i>
            </div>
            <div class="sidebar-brand-text">
                <strong>PT Adalah Pokoknya</strong>
                <span>Sistem Inventory</span>
            </div>
        </a>

        <?php render_sidebar_nav($p, $level, $pendingCount); ?>

        <div class="sidebar-user-card">
            <img src="<?php echo e($get['foto']); ?>" alt="Foto <?php echo e($get['nama']); ?>">
            <div class="min-w-0">
                <div class="text-white fw-semibold small text-truncate"><?php echo e($get['nama']); ?></div>
                <div class="text-secondary small" style="font-size: 0.72rem;"><?php echo e(level_label($level)); ?></div>
            </div>
        </div>
    </aside>

    <!-- Tombol Panah Hide/Unhide Sidebar Desktop -->
    <button class="sidebar-edge-toggle d-none d-lg-inline-flex" type="button" id="toggleDesktopSidebar" aria-controls="desktopSidebar" aria-expanded="true" aria-label="Sembunyikan menu navigasi" title="Sembunyikan / Tampilkan Menu">
        <i class="bi bi-chevron-left" aria-hidden="true"></i>
    </button>

    <!-- Offcanvas Sidebar Mobile -->
    <div class="offcanvas offcanvas-start text-bg-dark" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel" style="background-color: #0f172a; width: 270px;">
        <div class="offcanvas-header border-bottom border-secondary-subtle">
            <h5 class="offcanvas-title fs-6 fw-bold" id="mobileSidebarLabel">
                <i class="bi bi-box-seam-fill text-primary me-2"></i>PT Adalah Pokoknya
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column">
            <?php render_sidebar_nav($p, $level, $pendingCount); ?>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="app-main-wrap">
        <header class="app-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar" aria-label="Buka menu navigasi">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="company-pill">
                    <img src="<?php echo BASE_URL; ?>/assets/images/pertamina.png" alt="Logo Perusahaan" class="d-none d-sm-block">
                    <div>
                        <h1 class="h6 fw-bold mb-0"><?php echo e($pageTitle); ?></h1>
                        <div class="text-muted small d-none d-md-block">Jl. Ciptomangun Kusumo No. 23 &bull; Telp. 085651371755</div>
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle px-2 py-1 d-none sm-inline-block d-sm-inline-block">
                    <i class="bi bi-shield-check me-1"></i><?php echo e(level_label($level)); ?>
                </span>
                <a href="dashboard.php?p=profile" class="btn btn-light btn-sm border d-flex align-items-center gap-2">
                    <img src="<?php echo e($get['foto']); ?>" alt="Foto <?php echo e($get['nama']); ?>" width="22" height="22" class="rounded-circle object-fit-cover">
                    <span class="d-none d-sm-inline"><?php echo e($get['user']); ?></span>
                </a>
                <a href="controllers/AuthController.php?action=logout" class="btn btn-outline-danger btn-sm" title="Keluar dari sistem">
                    <i class="bi bi-box-arrow-right"></i>
                    <span class="d-none d-md-inline ms-1">Logout</span>
                </a>
            </div>
        </header>

        <main class="app-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show d-flex align-items-center gap-2" role="status" aria-live="polite">
                    <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                    <div><?php echo e($flash['message']); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>

            <?php echo $pageContent; ?>
        </main>

        <footer class="app-footer bg-white border-top text-muted text-center py-3 px-3 small mt-auto">
            &copy; <?php echo date('Y'); ?> <strong>PT Adalah Pokoknya</strong>. Sistem Manajemen Inventory.
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Inisialisasi fallback light-dismiss untuk semua <dialog closedby="any">
    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const outside = (e, dialog) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        document.querySelectorAll('dialog[closedby="any"]').forEach((dialog) => {
            let pressedOutside = false;
            dialog.addEventListener('pointerdown', (e) => { pressedOutside = outside(e, dialog); });
            dialog.addEventListener('pointerup', (e) => {
                if (pressedOutside && outside(e, dialog)) dialog.close();
            });
        });
    }

    // Toggle hide/unhide sidebar desktop (default awal: unhide)
    const appLayout = document.querySelector('.app-layout');
    const toggleSidebarBtn = document.getElementById('toggleDesktopSidebar');
    const desktopSidebar = document.getElementById('desktopSidebar');
    if (appLayout && toggleSidebarBtn && desktopSidebar) {
        toggleSidebarBtn.addEventListener('click', () => {
            const isHidden = appLayout.classList.toggle('sidebar-hidden');
            toggleSidebarBtn.setAttribute('aria-expanded', String(!isHidden));
            toggleSidebarBtn.setAttribute(
                'aria-label',
                isHidden ? 'Tampilkan menu navigasi' : 'Sembunyikan menu navigasi'
            );
            desktopSidebar.inert = isHidden;
        });
    }

    // Binding deklaratif tombol buka/tutup dialog
    document.querySelectorAll('[data-open-dialog]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const dlg = document.getElementById(btn.dataset.openDialog);
            dlg?.showModal();
        });
    });
    document.querySelectorAll('[data-close-dialog]').forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.closest('dialog')?.close();
        });
    });
});
</script>
</body>
</html>

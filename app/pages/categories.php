<?php
if (!isset($connect)) {
    header('Location: ../dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_admin()) {
        set_flash('danger', 'Hanya Admin atau Super Admin yang dapat mengubah kategori.');
        header('Location: dashboard.php?p=categories');
        exit;
    }

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Token keamanan tidak valid.');
        header('Location: dashboard.php?p=categories');
        exit;
    }

    $action = $_POST['cat_action'] ?? '';
    if ($action === 'create' || $action === 'update') {
        $id   = (int) ($_POST['id'] ?? 0);
        $kode = trim($_POST['kode_kategori'] ?? '');
        $nama = trim($_POST['nama_kategori'] ?? '');
        $desk = trim($_POST['deskripsi'] ?? '');

        if ($kode === '' || $nama === '') {
            set_flash('warning', 'Kode dan nama kategori wajib diisi.');
            header('Location: dashboard.php?p=categories');
            exit;
        }

        if ($action === 'create') {
            $stmt = $connect->prepare('INSERT INTO `kategori` (kode_kategori, nama_kategori, deskripsi) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $kode, $nama, $desk);
            $ok = $stmt->execute();
            set_flash($ok ? 'success' : 'danger', $ok ? 'Kategori berhasil ditambahkan.' : 'Gagal menambah kategori (kode mungkin sudah ada).');
        } else {
            $stmt = $connect->prepare('UPDATE `kategori` SET kode_kategori = ?, nama_kategori = ?, deskripsi = ? WHERE id = ?');
            $stmt->bind_param('sssi', $kode, $nama, $desk, $id);
            $ok = $stmt->execute();
            set_flash($ok ? 'success' : 'danger', $ok ? 'Kategori berhasil diperbarui.' : 'Gagal memperbarui kategori.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $connect->prepare('DELETE FROM `kategori` WHERE id = ?');
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute() && $stmt->affected_rows > 0;
        set_flash($ok ? 'success' : 'danger', $ok ? 'Kategori berhasil dihapus.' : 'Gagal menghapus kategori.');
    }

    header('Location: dashboard.php?p=categories');
    exit;
}

$categories = $connect->query(
    'SELECT k.*, COUNT(b.id) AS total_barang
     FROM `kategori` k
     LEFT JOIN `barang` b ON b.kategori_id = k.id
     GROUP BY k.id
     ORDER BY k.id DESC'
);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-1">Kategori Barang</h2>
        <p class="text-muted small mb-0">Pengelompokan barang untuk memudahkan pelacakan dan pelaporan.</p>
    </div>
    <?php if (is_admin()): ?>
        <button type="button" class="btn btn-primary" id="btnAddCat">
            <i class="bi bi-plus-lg me-1"></i>Tambah Kategori
        </button>
    <?php endif; ?>
</div>

<div class="app-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h3 class="h6 fw-bold mb-0" id="cat-table-title">Daftar Kategori</h3>
        <span class="badge bg-primary-subtle text-primary-emphasis"><?php echo $categories ? $categories->num_rows : 0; ?> Kategori</span>
    </div>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="cat-table-title">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th>Jumlah Barang</th>
                    <?php if (is_admin()): ?>
                        <th class="text-end">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($categories && $categories->num_rows > 0): ?>
                    <?php while ($row = $categories->fetch_assoc()): ?>
                        <tr>
                            <td><code><?php echo e($row['kode_kategori']); ?></code></td>
                            <td class="fw-semibold"><?php echo e($row['nama_kategori']); ?></td>
                            <td class="text-muted"><?php echo e($row['deskripsi'] ?: '-'); ?></td>
                            <td><span class="badge bg-secondary-subtle text-secondary-emphasis"><?php echo (int) $row['total_barang']; ?> Item</span></td>
                            <?php if (is_admin()): ?>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-outline-primary btn-sm btn-edit-cat" data-cat='<?php echo e(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT)); ?>' aria-label="Edit <?php echo e($row['nama_kategori']); ?>">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <form method="post" action="dashboard.php?p=categories" class="d-inline" onsubmit="return confirm('Hapus kategori ini?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="cat_action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Hapus <?php echo e($row['nama_kategori']); ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?php echo is_admin() ? 5 : 4; ?>" class="text-center text-muted py-4">Belum ada kategori barang.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (is_admin()): ?>
<dialog id="catDialog" class="app-dialog" closedby="any" aria-labelledby="cat-dialog-title">
    <div class="app-dialog-header">
        <h2 id="cat-dialog-title">Tambah Kategori</h2>
        <button type="button" class="btn-close" data-close-dialog aria-label="Tutup"></button>
    </div>
    <form method="post" action="dashboard.php?p=categories" id="catForm">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="cat_action" id="cat-action" value="create">
        <input type="hidden" name="id" id="cat-id" value="0">

        <div class="app-dialog-body">
            <div class="mb-3">
                <label for="cat-kode" class="form-label small fw-semibold">Kode Kategori *</label>
                <input type="text" class="form-control" id="cat-kode" name="kode_kategori" placeholder="KAT-005" required autofocus>
            </div>
            <div class="mb-3">
                <label for="cat-nama" class="form-label small fw-semibold">Nama Kategori *</label>
                <input type="text" class="form-control" id="cat-nama" name="nama_kategori" required>
            </div>
            <div class="mb-0">
                <label for="cat-desk" class="form-label small fw-semibold">Deskripsi</label>
                <textarea class="form-control" id="cat-desk" name="deskripsi" rows="3"></textarea>
            </div>
        </div>

        <div class="app-dialog-footer">
            <button type="button" class="btn btn-light border" data-close-dialog>Batal</button>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const dlg = document.getElementById('catDialog');
    const title = document.getElementById('cat-dialog-title');
    const form = document.getElementById('catForm');

    document.getElementById('btnAddCat')?.addEventListener('click', () => {
        form.reset();
        title.textContent = 'Tambah Kategori';
        document.getElementById('cat-action').value = 'create';
        document.getElementById('cat-id').value = '0';
        dlg.showModal();
    });

    document.querySelectorAll('.btn-edit-cat').forEach((btn) => {
        btn.addEventListener('click', () => {
            const d = JSON.parse(btn.dataset.cat);
            title.textContent = 'Edit Kategori';
            document.getElementById('cat-action').value = 'update';
            document.getElementById('cat-id').value = d.id;
            document.getElementById('cat-kode').value = d.kode_kategori;
            document.getElementById('cat-nama').value = d.nama_kategori;
            document.getElementById('cat-desk').value = d.deskripsi || '';
            dlg.showModal();
        });
    });
});
</script>
<?php endif; ?>

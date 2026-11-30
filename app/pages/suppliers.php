<?php
if (!isset($connect)) {
    header('Location: ../dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_admin()) {
        set_flash('danger', 'Hanya Admin atau Super Admin yang dapat mengubah data supplier.');
        header('Location: dashboard.php?p=suppliers');
        exit;
    }

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Token keamanan tidak valid.');
        header('Location: dashboard.php?p=suppliers');
        exit;
    }

    $action = $_POST['sup_action'] ?? '';
    if ($action === 'create' || $action === 'update') {
        $id     = (int) ($_POST['id'] ?? 0);
        $kode   = trim($_POST['kode_supplier'] ?? '');
        $nama   = trim($_POST['nama_supplier'] ?? '');
        $kontak = trim($_POST['kontak_person'] ?? '');
        $hp     = trim($_POST['no_hp'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        if ($kode === '' || $nama === '' || $kontak === '' || $hp === '' || $alamat === '') {
            set_flash('warning', 'Semua field bertanda * wajib diisi.');
            header('Location: dashboard.php?p=suppliers');
            exit;
        }

        if ($action === 'create') {
            $stmt = $connect->prepare('INSERT INTO `supplier` (kode_supplier, nama_supplier, kontak_person, no_hp, email, alamat) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssss', $kode, $nama, $kontak, $hp, $email, $alamat);
            $ok = $stmt->execute();
            set_flash($ok ? 'success' : 'danger', $ok ? 'Supplier berhasil ditambahkan.' : 'Gagal menambah supplier (kode mungkin sudah ada).');
        } else {
            $stmt = $connect->prepare('UPDATE `supplier` SET kode_supplier = ?, nama_supplier = ?, kontak_person = ?, no_hp = ?, email = ?, alamat = ? WHERE id = ?');
            $stmt->bind_param('ssssssi', $kode, $nama, $kontak, $hp, $email, $alamat, $id);
            $ok = $stmt->execute();
            set_flash($ok ? 'success' : 'danger', $ok ? 'Data supplier berhasil diperbarui.' : 'Gagal memperbarui supplier.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $connect->prepare('DELETE FROM `supplier` WHERE id = ?');
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute() && $stmt->affected_rows > 0;
        set_flash($ok ? 'success' : 'danger', $ok ? 'Supplier berhasil dihapus.' : 'Gagal menghapus supplier.');
    }

    header('Location: dashboard.php?p=suppliers');
    exit;
}

$suppliers = $connect->query('SELECT * FROM `supplier` ORDER BY id DESC');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-1">Data Supplier</h2>
        <p class="text-muted small mb-0">Daftar pemasok barang dan kontak penanggung jawab.</p>
    </div>
    <?php if (is_admin()): ?>
        <button type="button" class="btn btn-primary" id="btnAddSup">
            <i class="bi bi-plus-lg me-1"></i>Tambah Supplier
        </button>
    <?php endif; ?>
</div>

<div class="app-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h3 class="h6 fw-bold mb-0" id="sup-table-title">Daftar Supplier</h3>
        <span class="badge bg-primary-subtle text-primary-emphasis"><?php echo $suppliers ? $suppliers->num_rows : 0; ?> Supplier</span>
    </div>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="sup-table-title">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Supplier</th>
                    <th>Kontak Person</th>
                    <th>No. HP</th>
                    <th>Email</th>
                    <th>Alamat</th>
                    <?php if (is_admin()): ?>
                        <th class="text-end">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($suppliers && $suppliers->num_rows > 0): ?>
                    <?php while ($row = $suppliers->fetch_assoc()): ?>
                        <tr>
                            <td><code><?php echo e($row['kode_supplier']); ?></code></td>
                            <td class="fw-semibold"><?php echo e($row['nama_supplier']); ?></td>
                            <td><?php echo e($row['kontak_person']); ?></td>
                            <td><?php echo e($row['no_hp']); ?></td>
                            <td><?php echo e($row['email'] ?: '-'); ?></td>
                            <td><?php echo e($row['alamat']); ?></td>
                            <?php if (is_admin()): ?>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-outline-primary btn-sm btn-edit-sup" data-sup='<?php echo e(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT)); ?>' aria-label="Edit <?php echo e($row['nama_supplier']); ?>">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <form method="post" action="dashboard.php?p=suppliers" class="d-inline" onsubmit="return confirm('Hapus supplier ini?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="sup_action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Hapus <?php echo e($row['nama_supplier']); ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?php echo is_admin() ? 7 : 6; ?>" class="text-center text-muted py-4">Belum ada data supplier.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (is_admin()): ?>
<dialog id="supDialog" class="app-dialog" closedby="any" aria-labelledby="sup-dialog-title">
    <div class="app-dialog-header">
        <h2 id="sup-dialog-title">Tambah Supplier</h2>
        <button type="button" class="btn-close" data-close-dialog aria-label="Tutup"></button>
    </div>
    <form method="post" action="dashboard.php?p=suppliers" id="supForm">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="sup_action" id="sup-action" value="create">
        <input type="hidden" name="id" id="sup-id" value="0">

        <div class="app-dialog-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="sup-kode" class="form-label small fw-semibold">Kode *</label>
                    <input type="text" class="form-control" id="sup-kode" name="kode_supplier" placeholder="SUP-004" required autofocus>
                </div>
                <div class="col-md-8">
                    <label for="sup-nama" class="form-label small fw-semibold">Nama Supplier *</label>
                    <input type="text" class="form-control" id="sup-nama" name="nama_supplier" required>
                </div>
                <div class="col-md-6">
                    <label for="sup-kontak" class="form-label small fw-semibold">Kontak Person *</label>
                    <input type="text" class="form-control" id="sup-kontak" name="kontak_person" required>
                </div>
                <div class="col-md-6">
                    <label for="sup-hp" class="form-label small fw-semibold">No. HP *</label>
                    <input type="tel" class="form-control" id="sup-hp" name="no_hp" required>
                </div>
                <div class="col-12">
                    <label for="sup-email" class="form-label small fw-semibold">Email</label>
                    <input type="email" class="form-control" id="sup-email" name="email">
                </div>
                <div class="col-12">
                    <label for="sup-alamat" class="form-label small fw-semibold">Alamat *</label>
                    <textarea class="form-control" id="sup-alamat" name="alamat" rows="2" required></textarea>
                </div>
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
    const dlg = document.getElementById('supDialog');
    const title = document.getElementById('sup-dialog-title');
    const form = document.getElementById('supForm');

    document.getElementById('btnAddSup')?.addEventListener('click', () => {
        form.reset();
        title.textContent = 'Tambah Supplier';
        document.getElementById('sup-action').value = 'create';
        document.getElementById('sup-id').value = '0';
        dlg.showModal();
    });

    document.querySelectorAll('.btn-edit-sup').forEach((btn) => {
        btn.addEventListener('click', () => {
            const d = JSON.parse(btn.dataset.sup);
            title.textContent = 'Edit Supplier';
            document.getElementById('sup-action').value = 'update';
            document.getElementById('sup-id').value = d.id;
            document.getElementById('sup-kode').value = d.kode_supplier;
            document.getElementById('sup-nama').value = d.nama_supplier;
            document.getElementById('sup-kontak').value = d.kontak_person;
            document.getElementById('sup-hp').value = d.no_hp;
            document.getElementById('sup-email').value = d.email || '';
            document.getElementById('sup-alamat').value = d.alamat;
            dlg.showModal();
        });
    });
});
</script>
<?php endif; ?>

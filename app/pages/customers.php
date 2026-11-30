<?php
if (!isset($connect)) {
    header('Location: ../dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_admin()) {
        set_flash('danger', 'Hanya Admin atau Super Admin yang dapat mengubah data customer.');
        header('Location: dashboard.php?p=customers');
        exit;
    }

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Token keamanan tidak valid.');
        header('Location: dashboard.php?p=customers');
        exit;
    }

    $action = $_POST['cus_action'] ?? '';
    if ($action === 'create' || $action === 'update') {
        $id     = (int) ($_POST['id'] ?? 0);
        $kode   = trim($_POST['kode_customer'] ?? '');
        $nama   = trim($_POST['nama_customer'] ?? '');
        $hp     = trim($_POST['no_hp'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        if ($kode === '' || $nama === '' || $hp === '' || $alamat === '') {
            set_flash('warning', 'Semua field bertanda * wajib diisi.');
            header('Location: dashboard.php?p=customers');
            exit;
        }

        if ($action === 'create') {
            $stmt = $connect->prepare('INSERT INTO `customer` (kode_customer, nama_customer, no_hp, email, alamat) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('sssss', $kode, $nama, $hp, $email, $alamat);
            $ok = $stmt->execute();
            set_flash($ok ? 'success' : 'danger', $ok ? 'Customer berhasil ditambahkan.' : 'Gagal menambah customer (kode mungkin sudah ada).');
        } else {
            $stmt = $connect->prepare('UPDATE `customer` SET kode_customer = ?, nama_customer = ?, no_hp = ?, email = ?, alamat = ? WHERE id = ?');
            $stmt->bind_param('sssssi', $kode, $nama, $hp, $email, $alamat, $id);
            $ok = $stmt->execute();
            set_flash($ok ? 'success' : 'danger', $ok ? 'Data customer berhasil diperbarui.' : 'Gagal memperbarui customer.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $connect->prepare('DELETE FROM `customer` WHERE id = ?');
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute() && $stmt->affected_rows > 0;
        set_flash($ok ? 'success' : 'danger', $ok ? 'Customer berhasil dihapus.' : 'Gagal menghapus customer.');
    }

    header('Location: dashboard.php?p=customers');
    exit;
}

$customers = $connect->query('SELECT * FROM `customer` ORDER BY id DESC');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-1">Data Customer</h2>
        <p class="text-muted small mb-0">Daftar divisi internal, cabang, atau mitra penerima barang.</p>
    </div>
    <?php if (is_admin()): ?>
        <button type="button" class="btn btn-primary" id="btnAddCus">
            <i class="bi bi-plus-lg me-1"></i>Tambah Customer
        </button>
    <?php endif; ?>
</div>

<div class="app-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h3 class="h6 fw-bold mb-0" id="cus-table-title">Daftar Customer</h3>
        <span class="badge bg-primary-subtle text-primary-emphasis"><?php echo $customers ? $customers->num_rows : 0; ?> Customer</span>
    </div>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="cus-table-title">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Customer</th>
                    <th>No. HP</th>
                    <th>Email</th>
                    <th>Alamat</th>
                    <?php if (is_admin()): ?>
                        <th class="text-end">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($customers && $customers->num_rows > 0): ?>
                    <?php while ($row = $customers->fetch_assoc()): ?>
                        <tr>
                            <td><code><?php echo e($row['kode_customer']); ?></code></td>
                            <td class="fw-semibold"><?php echo e($row['nama_customer']); ?></td>
                            <td><?php echo e($row['no_hp']); ?></td>
                            <td><?php echo e($row['email'] ?: '-'); ?></td>
                            <td><?php echo e($row['alamat']); ?></td>
                            <?php if (is_admin()): ?>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-outline-primary btn-sm btn-edit-cus" data-cus='<?php echo e(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT)); ?>' aria-label="Edit <?php echo e($row['nama_customer']); ?>">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <form method="post" action="dashboard.php?p=customers" class="d-inline" onsubmit="return confirm('Hapus customer ini?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="cus_action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Hapus <?php echo e($row['nama_customer']); ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?php echo is_admin() ? 6 : 5; ?>" class="text-center text-muted py-4">Belum ada data customer.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (is_admin()): ?>
<dialog id="cusDialog" class="app-dialog" closedby="any" aria-labelledby="cus-dialog-title">
    <div class="app-dialog-header">
        <h2 id="cus-dialog-title">Tambah Customer</h2>
        <button type="button" class="btn-close" data-close-dialog aria-label="Tutup"></button>
    </div>
    <form method="post" action="dashboard.php?p=customers" id="cusForm">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="cus_action" id="cus-action" value="create">
        <input type="hidden" name="id" id="cus-id" value="0">

        <div class="app-dialog-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="cus-kode" class="form-label small fw-semibold">Kode *</label>
                    <input type="text" class="form-control" id="cus-kode" name="kode_customer" placeholder="CUS-004" required autofocus>
                </div>
                <div class="col-md-8">
                    <label for="cus-nama" class="form-label small fw-semibold">Nama Customer *</label>
                    <input type="text" class="form-control" id="cus-nama" name="nama_customer" required>
                </div>
                <div class="col-md-6">
                    <label for="cus-hp" class="form-label small fw-semibold">No. HP *</label>
                    <input type="tel" class="form-control" id="cus-hp" name="no_hp" required>
                </div>
                <div class="col-md-6">
                    <label for="cus-email" class="form-label small fw-semibold">Email</label>
                    <input type="email" class="form-control" id="cus-email" name="email">
                </div>
                <div class="col-12">
                    <label for="cus-alamat" class="form-label small fw-semibold">Alamat *</label>
                    <textarea class="form-control" id="cus-alamat" name="alamat" rows="2" required></textarea>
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
    const dlg = document.getElementById('cusDialog');
    const title = document.getElementById('cus-dialog-title');
    const form = document.getElementById('cusForm');

    document.getElementById('btnAddCus')?.addEventListener('click', () => {
        form.reset();
        title.textContent = 'Tambah Customer';
        document.getElementById('cus-action').value = 'create';
        document.getElementById('cus-id').value = '0';
        dlg.showModal();
    });

    document.querySelectorAll('.btn-edit-cus').forEach((btn) => {
        btn.addEventListener('click', () => {
            const d = JSON.parse(btn.dataset.cus);
            title.textContent = 'Edit Customer';
            document.getElementById('cus-action').value = 'update';
            document.getElementById('cus-id').value = d.id;
            document.getElementById('cus-kode').value = d.kode_customer;
            document.getElementById('cus-nama').value = d.nama_customer;
            document.getElementById('cus-hp').value = d.no_hp;
            document.getElementById('cus-email').value = d.email || '';
            document.getElementById('cus-alamat').value = d.alamat;
            dlg.showModal();
        });
    });
});
</script>
<?php endif; ?>

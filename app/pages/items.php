<?php
if (!isset($connect)) {
    header('Location: ../dashboard.php');
    exit;
}

// Proses CRUD hanya untuk Admin/Super Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_admin()) {
        set_flash('danger', 'Hanya Admin atau Super Admin yang dapat mengubah data barang.');
        header('Location: dashboard.php?p=items');
        exit;
    }

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Token keamanan tidak valid.');
        header('Location: dashboard.php?p=items');
        exit;
    }

    $action = $_POST['item_action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id          = (int) ($_POST['id'] ?? 0);
        $kode        = trim($_POST['kode_barang'] ?? '');
        $nama        = trim($_POST['nama_barang'] ?? '');
        $kategoriId  = filter_input(INPUT_POST, 'kategori_id', FILTER_VALIDATE_INT) ?: null;
        $supplierId  = filter_input(INPUT_POST, 'supplier_id', FILTER_VALIDATE_INT) ?: null;
        $satuan      = trim($_POST['satuan'] ?? 'Pcs');
        $stok        = max(0, (int) ($_POST['stok'] ?? 0));
        $stokMin     = max(0, (int) ($_POST['stok_minimum'] ?? 5));
        $hargaBeli   = max(0, (float) ($_POST['harga_beli'] ?? 0));
        $hargaJual   = max(0, (float) ($_POST['harga_jual'] ?? 0));
        $lokasiRak   = trim($_POST['lokasi_rak'] ?? '');

        if ($kode === '' || $nama === '' || $satuan === '') {
            set_flash('warning', 'Kode barang, nama barang, dan satuan wajib diisi.');
            header('Location: dashboard.php?p=items');
            exit;
        }

        if ($action === 'create') {
            $stmt = $connect->prepare(
                'INSERT INTO `barang` (kode_barang, nama_barang, kategori_id, supplier_id, satuan, stok, stok_minimum, harga_beli, harga_jual, lokasi_rak)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('ssiisiidds', $kode, $nama, $kategoriId, $supplierId, $satuan, $stok, $stokMin, $hargaBeli, $hargaJual, $lokasiRak);
            if ($stmt->execute()) {
                set_flash('success', 'Barang baru berhasil ditambahkan.');
            } else {
                set_flash('danger', 'Gagal menambah barang (pastikan kode barang belum digunakan).');
            }
        } else {
            $stmt = $connect->prepare(
                'UPDATE `barang`
                 SET kode_barang = ?, nama_barang = ?, kategori_id = ?, supplier_id = ?, satuan = ?, stok = ?, stok_minimum = ?, harga_beli = ?, harga_jual = ?, lokasi_rak = ?
                 WHERE id = ?'
            );
            $stmt->bind_param('ssiisiiddsi', $kode, $nama, $kategoriId, $supplierId, $satuan, $stok, $stokMin, $hargaBeli, $hargaJual, $lokasiRak, $id);
            if ($stmt->execute()) {
                set_flash('success', 'Data barang berhasil diperbarui.');
            } else {
                set_flash('danger', 'Gagal memperbarui data barang.');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $connect->prepare('DELETE FROM `barang` WHERE id = ?');
        $stmt->bind_param('i', $id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            set_flash('success', 'Data barang berhasil dihapus.');
        } else {
            set_flash('danger', 'Gagal menghapus data barang.');
        }
    }

    header('Location: dashboard.php?p=items');
    exit;
}

// Filter & Search
$q          = trim($_GET['q'] ?? '');
$kategoriF  = filter_input(INPUT_GET, 'kategori', FILTER_VALIDATE_INT) ?: 0;
$supplierF  = filter_input(INPUT_GET, 'supplier', FILTER_VALIDATE_INT) ?: 0;

$statusConditions = [
    'aman'    => 'b.stok > b.stok_minimum',
    'menipis' => 'b.stok > 0 AND b.stok <= b.stok_minimum',
    'habis'   => 'b.stok <= 0',
];
$statusRaw = trim($_GET['status'] ?? '');
$statusF   = array_key_exists($statusRaw, $statusConditions) ? $statusRaw : '';

$priceOps = [
    'lte' => '<=',
    'gte' => '>=',
    'lt'  => '<',
    'gt'  => '>',
    'eq'  => '=',
];
$hargaBeliOp  = array_key_exists($_GET['harga_beli_op'] ?? '', $priceOps) ? $_GET['harga_beli_op'] : 'lte';
$hargaJualOp  = array_key_exists($_GET['harga_jual_op'] ?? '', $priceOps) ? $_GET['harga_jual_op'] : 'lte';
$hargaBeliRaw = trim($_GET['harga_beli'] ?? '');
$hargaJualRaw = trim($_GET['harga_jual'] ?? '');
$hargaBeliVal = ($hargaBeliRaw !== '' && is_numeric($hargaBeliRaw) && (float) $hargaBeliRaw >= 0) ? (float) $hargaBeliRaw : null;
$hargaJualVal = ($hargaJualRaw !== '' && is_numeric($hargaJualRaw) && (float) $hargaJualRaw >= 0) ? (float) $hargaJualRaw : null;

$sql = 'SELECT b.*, k.nama_kategori, s.nama_supplier
        FROM `barang` b
        LEFT JOIN `kategori` k ON k.id = b.kategori_id
        LEFT JOIN `supplier` s ON s.id = b.supplier_id
        WHERE 1=1';
$params = [];
$types  = '';

if ($q !== '') {
    $sql .= ' AND (b.kode_barang LIKE ? OR b.nama_barang LIKE ? OR b.lokasi_rak LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types   .= 'sss';
}
if ($kategoriF > 0) {
    $sql .= ' AND b.kategori_id = ?';
    $params[] = $kategoriF;
    $types   .= 'i';
}
if ($supplierF > 0) {
    $sql .= ' AND b.supplier_id = ?';
    $params[] = $supplierF;
    $types   .= 'i';
}
if ($statusF !== '') {
    $sql .= ' AND ' . $statusConditions[$statusF];
}
if ($hargaBeliVal !== null) {
    $sql .= ' AND b.harga_beli ' . $priceOps[$hargaBeliOp] . ' ?';
    $params[] = $hargaBeliVal;
    $types   .= 'd';
}
if ($hargaJualVal !== null) {
    $sql .= ' AND b.harga_jual ' . $priceOps[$hargaJualOp] . ' ?';
    $params[] = $hargaJualVal;
    $types   .= 'd';
}
$sql .= ' ORDER BY b.id DESC';

$hasFilter = $q !== '' || $kategoriF > 0 || $supplierF > 0 || $statusF !== '' || $hargaBeliVal !== null || $hargaJualVal !== null;

$stmt = $connect->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$itemsResult = $stmt->get_result();

// Data dropdown kategori & supplier
$categories = $connect->query('SELECT id, nama_kategori FROM `kategori` ORDER BY nama_kategori ASC')->fetch_all(MYSQLI_ASSOC);
$suppliers  = $connect->query('SELECT id, nama_supplier FROM `supplier` ORDER BY nama_supplier ASC')->fetch_all(MYSQLI_ASSOC);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-1">Data Barang</h2>
        <p class="text-muted small mb-0">Kelola daftar inventaris, harga, lokasi rak, dan batas stok minimum.</p>
    </div>
    <?php if (is_admin()): ?>
        <button type="button" class="btn btn-primary" id="btnAddItem">
            <i class="bi bi-plus-lg me-1"></i>Tambah Barang
        </button>
    <?php endif; ?>
</div>

<!-- Pencarian & Filter -->
<div class="app-card p-3 mb-3">
    <search>
        <form method="get" action="dashboard.php" class="row g-2 align-items-end">
            <input type="hidden" name="p" value="items">
            <div class="col-12 col-md-3">
                <label for="search-q" class="form-label small fw-semibold mb-1">Cari Barang</label>
                <input type="search" id="search-q" name="q" class="form-control" placeholder="Kode, nama barang, atau rak..." value="<?php echo e($q); ?>">
            </div>
            <div class="col-12 col-sm-4 col-md-3">
                <label for="filter-kat" class="form-label small fw-semibold mb-1">Kategori</label>
                <select id="filter-kat" name="kategori" class="form-select">
                    <option value="0">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo (int) $cat['id']; ?>" <?php echo $kategoriF === (int) $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo e($cat['nama_kategori']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-4 col-md-3">
                <label for="filter-sup" class="form-label small fw-semibold mb-1">Supplier</label>
                <select id="filter-sup" name="supplier" class="form-select">
                    <option value="0">Semua Supplier</option>
                    <?php foreach ($suppliers as $sup): ?>
                        <option value="<?php echo (int) $sup['id']; ?>" <?php echo $supplierF === (int) $sup['id'] ? 'selected' : ''; ?>>
                            <?php echo e($sup['nama_supplier']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-4 col-md-3">
                <label for="filter-status" class="form-label small fw-semibold mb-1">Status</label>
                <select id="filter-status" name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="aman" <?php echo $statusF === 'aman' ? 'selected' : ''; ?>>Aman</option>
                    <option value="menipis" <?php echo $statusF === 'menipis' ? 'selected' : ''; ?>>Menipis</option>
                    <option value="habis" <?php echo $statusF === 'habis' ? 'selected' : ''; ?>>Habis</option>
                </select>
            </div>
            <?php
            $priceFilterFields = [
                [
                    'id'     => 'filter-harga-beli',
                    'label'  => 'Harga Beli',
                    'opName' => 'harga_beli_op',
                    'opVal'  => $hargaBeliOp,
                    'name'   => 'harga_beli',
                    'val'    => $hargaBeliRaw,
                ],
                [
                    'id'     => 'filter-harga-jual',
                    'label'  => 'Harga Jual',
                    'opName' => 'harga_jual_op',
                    'opVal'  => $hargaJualOp,
                    'name'   => 'harga_jual',
                    'val'    => $hargaJualRaw,
                ],
            ];
            $opLabels = [
                'lte' => '≤ Kurang / Sama',
                'gte' => '≥ Lebih / Sama',
                'lt'  => '< Kurang dari',
                'gt'  => '> Lebih dari',
                'eq'  => '= Sama dengan',
            ];
            foreach ($priceFilterFields as $pf):
            ?>
                <div class="col-12 col-md-4">
                    <label for="<?php echo e($pf['id']); ?>" class="form-label small fw-semibold mb-1"><?php echo e($pf['label']); ?></label>
                    <div class="input-group">
                        <select name="<?php echo e($pf['opName']); ?>" class="form-select" style="max-width: 155px;" aria-label="Operator <?php echo e($pf['label']); ?>">
                            <?php foreach ($opLabels as $opKey => $opText): ?>
                                <option value="<?php echo e($opKey); ?>" <?php echo $pf['opVal'] === $opKey ? 'selected' : ''; ?>>
                                    <?php echo e($opText); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="number" id="<?php echo e($pf['id']); ?>" name="<?php echo e($pf['name']); ?>" class="form-control" min="0" step="100" placeholder="Nominal (Rp)" value="<?php echo e($pf['val']); ?>">
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-grow-1">
                    <i class="bi bi-search me-1"></i>Filter
                </button>
                <?php if ($hasFilter): ?>
                    <a href="dashboard.php?p=items" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </search>
</div>

<!-- Tabel Barang -->
<div class="app-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h3 class="h6 fw-bold mb-0" id="items-table-title">Daftar Barang</h3>
        <span class="badge bg-primary-subtle text-primary-emphasis"><?php echo $itemsResult->num_rows; ?> Item</span>
    </div>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="items-table-title">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Supplier</th>
                    <th>Stok</th>
                    <th>Harga Beli</th>
                    <th>Harga Jual</th>
                    <th>Rak</th>
                    <th>Status</th>
                    <?php if (is_admin()): ?>
                        <th class="text-end">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($itemsResult->num_rows > 0): ?>
                    <?php while ($row = $itemsResult->fetch_assoc()): ?>
                        <?php
                            $stok = (int) $row['stok'];
                            $min  = (int) $row['stok_minimum'];
                        ?>
                        <tr>
                            <td><code><?php echo e($row['kode_barang']); ?></code></td>
                            <td class="fw-semibold"><?php echo e($row['nama_barang']); ?></td>
                            <td><?php echo e($row['nama_kategori'] ?? '-'); ?></td>
                            <td><?php echo e($row['nama_supplier'] ?? '-'); ?></td>
                            <td class="fw-semibold"><?php echo $stok; ?> <?php echo e($row['satuan']); ?></td>
                            <td><?php echo e(format_rupiah($row['harga_beli'])); ?></td>
                            <td><?php echo e(format_rupiah($row['harga_jual'])); ?></td>
                            <td><?php echo e($row['lokasi_rak'] ?: '-'); ?></td>
                            <td>
                                <?php if ($stok <= 0): ?>
                                    <span class="badge bg-danger">Habis</span>
                                <?php elseif ($stok <= $min): ?>
                                    <span class="badge bg-warning text-dark">Menipis</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Aman</span>
                                <?php endif; ?>
                            </td>
                            <?php if (is_admin()): ?>
                                <td class="text-end text-nowrap">
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary btn-sm btn-edit-item"
                                        data-item='<?php echo e(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT)); ?>'
                                        aria-label="Edit <?php echo e($row['nama_barang']); ?>"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <form method="post" action="dashboard.php?p=items" class="d-inline" onsubmit="return confirm('Hapus barang <?php echo e(addslashes($row['nama_barang'])); ?>?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="item_action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Hapus <?php echo e($row['nama_barang']); ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?php echo is_admin() ? 10 : 9; ?>" class="text-center text-muted py-4">Tidak ada data barang ditemukan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (is_admin()): ?>
<!-- Dialog Tambah / Edit Barang -->
<dialog id="itemDialog" class="app-dialog" closedby="any" aria-labelledby="item-dialog-title">
    <div class="app-dialog-header">
        <h2 id="item-dialog-title">Tambah Barang</h2>
        <button type="button" class="btn-close" data-close-dialog aria-label="Tutup"></button>
    </div>
    <form method="post" action="dashboard.php?p=items" id="itemForm">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="item_action" id="item-action" value="create">
        <input type="hidden" name="id" id="item-id" value="0">

        <div class="app-dialog-body">
            <div class="row g-3">
                <div class="col-md-5">
                    <label for="item-kode" class="form-label small fw-semibold">Kode Barang *</label>
                    <input type="text" class="form-control" id="item-kode" name="kode_barang" placeholder="BRG-007" required autofocus>
                </div>
                <div class="col-md-7">
                    <label for="item-nama" class="form-label small fw-semibold">Nama Barang *</label>
                    <input type="text" class="form-control" id="item-nama" name="nama_barang" required>
                </div>
                <div class="col-md-6">
                    <label for="item-kategori" class="form-label small fw-semibold">Kategori</label>
                    <select class="form-select" id="item-kategori" name="kategori_id">
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo (int) $cat['id']; ?>"><?php echo e($cat['nama_kategori']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="item-supplier" class="form-label small fw-semibold">Supplier</label>
                    <select class="form-select" id="item-supplier" name="supplier_id">
                        <option value="">-- Pilih Supplier --</option>
                        <?php foreach ($suppliers as $sup): ?>
                            <option value="<?php echo (int) $sup['id']; ?>"><?php echo e($sup['nama_supplier']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="item-satuan" class="form-label small fw-semibold">Satuan *</label>
                    <input type="text" class="form-control" id="item-satuan" name="satuan" value="Pcs" required>
                </div>
                <div class="col-md-4">
                    <label for="item-stok" class="form-label small fw-semibold">Stok Awal *</label>
                    <input type="number" min="0" class="form-control" id="item-stok" name="stok" value="0" required>
                </div>
                <div class="col-md-4">
                    <label for="item-min" class="form-label small fw-semibold">Stok Minimum *</label>
                    <input type="number" min="0" class="form-control" id="item-min" name="stok_minimum" value="5" required>
                </div>
                <div class="col-md-4">
                    <label for="item-beli" class="form-label small fw-semibold">Harga Beli (Rp)</label>
                    <input type="number" min="0" step="100" class="form-control" id="item-beli" name="harga_beli" value="0">
                </div>
                <div class="col-md-4">
                    <label for="item-jual" class="form-label small fw-semibold">Harga Jual (Rp)</label>
                    <input type="number" min="0" step="100" class="form-control" id="item-jual" name="harga_jual" value="0">
                </div>
                <div class="col-md-4">
                    <label for="item-rak" class="form-label small fw-semibold">Lokasi Rak</label>
                    <input type="text" class="form-control" id="item-rak" name="lokasi_rak" placeholder="RAK-A1">
                </div>
            </div>
        </div>

        <div class="app-dialog-footer">
            <button type="button" class="btn btn-light border" data-close-dialog>Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Data</button>
        </div>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const dlg = document.getElementById('itemDialog');
    const title = document.getElementById('item-dialog-title');
    const form = document.getElementById('itemForm');

    document.getElementById('btnAddItem')?.addEventListener('click', () => {
        form.reset();
        title.textContent = 'Tambah Barang Baru';
        document.getElementById('item-action').value = 'create';
        document.getElementById('item-id').value = '0';
        dlg.showModal();
    });

    document.querySelectorAll('.btn-edit-item').forEach((btn) => {
        btn.addEventListener('click', () => {
            const data = JSON.parse(btn.dataset.item);
            title.textContent = 'Edit Barang';
            document.getElementById('item-action').value = 'update';
            document.getElementById('item-id').value = data.id;
            document.getElementById('item-kode').value = data.kode_barang;
            document.getElementById('item-nama').value = data.nama_barang;
            document.getElementById('item-kategori').value = data.kategori_id || '';
            document.getElementById('item-supplier').value = data.supplier_id || '';
            document.getElementById('item-satuan').value = data.satuan;
            document.getElementById('item-stok').value = data.stok;
            document.getElementById('item-min').value = data.stok_minimum;
            document.getElementById('item-beli').value = data.harga_beli;
            document.getElementById('item-jual').value = data.harga_jual;
            document.getElementById('item-rak').value = data.lokasi_rak || '';
            dlg.showModal();
        });
    });
});
</script>
<?php endif; ?>

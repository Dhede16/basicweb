<?php
if (!isset($connect)) {
    header('Location: ../dashboard.php');
    exit;
}

$kategoriFilter = filter_input(INPUT_GET, 'kategori', FILTER_VALIDATE_INT) ?: 0;
$statusFilter   = $_GET['status_stok'] ?? '';

$sql = 'SELECT b.*, k.nama_kategori, s.nama_supplier
        FROM `barang` b
        LEFT JOIN `kategori` k ON k.id = b.kategori_id
        LEFT JOIN `supplier` s ON s.id = b.supplier_id
        WHERE 1=1';
$params = [];
$types  = '';

if ($kategoriFilter > 0) {
    $sql .= ' AND b.kategori_id = ?';
    $params[] = $kategoriFilter;
    $types   .= 'i';
}
if ($statusFilter === 'menipis') {
    $sql .= ' AND b.stok > 0 AND b.stok <= b.stok_minimum';
} elseif ($statusFilter === 'habis') {
    $sql .= ' AND b.stok <= 0';
} elseif ($statusFilter === 'aman') {
    $sql .= ' AND b.stok > b.stok_minimum';
}
$sql .= ' ORDER BY b.nama_barang ASC';

$stmt = $connect->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$totalUnit  = 0;
$totalNilai = 0;
foreach ($rows as $r) {
    $totalUnit  += (int) $r['stok'];
    $totalNilai += ((int) $r['stok']) * ((float) $r['harga_beli']);
}

$categories = $connect->query('SELECT id, nama_kategori FROM `kategori` ORDER BY nama_kategori ASC')->fetch_all(MYSQLI_ASSOC);
$exportQuery = http_build_query([
    'kategori'    => $kategoriFilter,
    'status_stok' => $statusFilter,
]);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div>
        <h2 class="h4 fw-bold mb-1">Laporan Inventory</h2>
        <p class="text-muted small mb-0">Rekapitulasi stok, valuasi aset, dan status ketersediaan barang.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="export_report.php?<?php echo e($exportQuery); ?>" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV
        </a>
        <button type="button" class="btn btn-dark btn-sm" onclick="window.print()">
            <i class="bi bi-printer me-1"></i>Cetak Laporan
        </button>
    </div>
</div>

<!-- Filter -->
<div class="app-card p-3 mb-3 no-print">
    <form method="get" action="dashboard.php" class="row g-2 align-items-end">
        <input type="hidden" name="p" value="reports">
        <div class="col-md-5">
            <label for="rep-kat" class="form-label small fw-semibold mb-1">Kategori</label>
            <select id="rep-kat" name="kategori" class="form-select">
                <option value="0">Semua Kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo (int) $cat['id']; ?>" <?php echo $kategoriFilter === (int) $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo e($cat['nama_kategori']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label for="rep-status" class="form-label small fw-semibold mb-1">Status Stok</label>
            <select id="rep-status" name="status_stok" class="form-select">
                <option value="">Semua Status</option>
                <option value="aman" <?php echo $statusFilter === 'aman' ? 'selected' : ''; ?>>Stok Aman</option>
                <option value="menipis" <?php echo $statusFilter === 'menipis' ? 'selected' : ''; ?>>Stok Menipis</option>
                <option value="habis" <?php echo $statusFilter === 'habis' ? 'selected' : ''; ?>>Stok Habis</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">Terapkan</button>
            <?php if ($kategoriFilter > 0 || $statusFilter !== ''): ?>
                <a href="dashboard.php?p=reports" class="btn btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Ringkasan -->
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="app-card p-3">
            <div class="text-muted small">Jumlah Jenis Barang</div>
            <div class="h4 fw-bold mb-0"><?php echo count($rows); ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="app-card p-3">
            <div class="text-muted small">Total Unit Tersedia</div>
            <div class="h4 fw-bold mb-0"><?php echo number_format($totalUnit); ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="app-card p-3">
            <div class="text-muted small">Total Nilai Aset (Harga Beli)</div>
            <div class="h4 fw-bold mb-0 text-primary"><?php echo e(format_rupiah($totalNilai)); ?></div>
        </div>
    </div>
</div>

<!-- Tabel Laporan -->
<div class="app-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h3 class="h6 fw-bold mb-0" id="rep-table-title">Rincian Inventory PT Adalah Pokoknya</h3>
        <span class="text-muted small">Dicetak: <?php echo date('d/m/Y H:i'); ?></span>
    </div>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="rep-table-title">
        <table class="table table-bordered table-hover mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Stok</th>
                    <th>Harga Beli</th>
                    <th>Nilai Aset</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rows) > 0): ?>
                    <?php foreach ($rows as $r): ?>
                        <?php
                            $stok  = (int) $r['stok'];
                            $min   = (int) $r['stok_minimum'];
                            $nilai = $stok * ((float) $r['harga_beli']);
                        ?>
                        <tr>
                            <td><code><?php echo e($r['kode_barang']); ?></code></td>
                            <td class="fw-semibold"><?php echo e($r['nama_barang']); ?></td>
                            <td><?php echo e($r['nama_kategori'] ?? '-'); ?></td>
                            <td><?php echo $stok; ?> <?php echo e($r['satuan']); ?></td>
                            <td><?php echo e(format_rupiah($r['harga_beli'])); ?></td>
                            <td class="fw-semibold"><?php echo e(format_rupiah($nilai)); ?></td>
                            <td>
                                <?php if ($stok <= 0): ?>
                                    <span class="badge bg-danger">Habis</span>
                                <?php elseif ($stok <= $min): ?>
                                    <span class="badge bg-warning text-dark">Menipis</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Aman</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Tidak ada data untuk filter ini.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

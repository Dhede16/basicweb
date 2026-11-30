<?php
// Query KPI Dashboard
$kpi = [
    'total_barang'   => 0,
    'total_stok'     => 0,
    'nilai_aset'     => 0,
    'stok_menipis'   => 0,
    'total_supplier' => 0,
];

$kpiQuery = $connect->query(
    'SELECT
        COUNT(*) AS total_barang,
        COALESCE(SUM(stok), 0) AS total_stok,
        COALESCE(SUM(stok * harga_beli), 0) AS nilai_aset,
        SUM(CASE WHEN stok <= stok_minimum THEN 1 ELSE 0 END) AS stok_menipis
     FROM `barang`'
);
if ($kpiQuery && $r = $kpiQuery->fetch_assoc()) {
    $kpi['total_barang'] = (int) $r['total_barang'];
    $kpi['total_stok']   = (int) $r['total_stok'];
    $kpi['nilai_aset']   = (float) $r['nilai_aset'];
    $kpi['stok_menipis'] = (int) $r['stok_menipis'];
}

$supRes = $connect->query('SELECT COUNT(*) AS total FROM `supplier`');
if ($supRes && $sr = $supRes->fetch_assoc()) {
    $kpi['total_supplier'] = (int) $sr['total'];
}

// Barang dengan stok menipis atau habis
$lowStockRes = $connect->query(
    'SELECT b.kode_barang, b.nama_barang, b.stok, b.stok_minimum, b.satuan, k.nama_kategori
     FROM `barang` b
     LEFT JOIN `kategori` k ON k.id = b.kategori_id
     WHERE b.stok <= b.stok_minimum
     ORDER BY b.stok ASC
     LIMIT 6'
);

// Transaksi stok terbaru
$recentTrxRes = $connect->query(
    'SELECT t.kode_transaksi, t.tipe, t.jumlah, t.keterangan, t.tanggal, b.nama_barang, b.satuan, u.username
     FROM `transaksi_stok` t
     JOIN `barang` b ON b.id = t.barang_id
     LEFT JOIN `user` u ON u.id = t.user_id
     ORDER BY t.tanggal DESC, t.id DESC
     LIMIT 6'
);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Selamat Datang, <?php echo e($get['nama']); ?>!</h2>
        <p class="text-muted mb-0 small">Ringkasan operasional inventory PT Adalah Pokoknya hari ini.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="dashboard.php?p=stock_transactions" class="btn btn-primary btn-sm">
            <i class="bi bi-arrow-left-right me-1"></i>Catat Transaksi
        </a>
        <a href="dashboard.php?p=reports" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-file-earmark-bar-graph me-1"></i>Lihat Laporan
        </a>
    </div>
</div>

<!-- KPI Grid -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Total Jenis Barang</div>
                <div class="kpi-value"><?php echo number_format($kpi['total_barang']); ?></div>
            </div>
            <div class="kpi-icon bg-primary-subtle text-primary" aria-hidden="true">
                <i class="bi bi-box-seam"></i>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Total Unit Stok</div>
                <div class="kpi-value"><?php echo number_format($kpi['total_stok']); ?></div>
            </div>
            <div class="kpi-icon bg-success-subtle text-success" aria-hidden="true">
                <i class="bi bi-layers"></i>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Nilai Aset Inventory</div>
                <div class="kpi-value fs-5"><?php echo e(format_rupiah($kpi['nilai_aset'])); ?></div>
            </div>
            <div class="kpi-icon bg-info-subtle text-info-emphasis" aria-hidden="true">
                <i class="bi bi-cash-stack"></i>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Perlu Restock</div>
                <div class="kpi-value <?php echo $kpi['stok_menipis'] > 0 ? 'text-danger' : 'text-success'; ?>">
                    <?php echo number_format($kpi['stok_menipis']); ?>
                </div>
            </div>
            <div class="kpi-icon bg-warning-subtle text-warning-emphasis" aria-hidden="true">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Peringatan Stok Menipis -->
    <div class="col-12 col-lg-6">
        <div class="app-card h-100">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h3 class="h6 fw-bold mb-0" id="low-stock-title">
                    <i class="bi bi-exclamation-circle text-warning me-1"></i>Stok Menipis / Habis
                </h3>
                <a href="dashboard.php?p=items" class="btn btn-link btn-sm text-decoration-none p-0">Lihat semua</a>
            </div>
            <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="low-stock-title">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Stok</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($lowStockRes && $lowStockRes->num_rows > 0): ?>
                            <?php while ($item = $lowStockRes->fetch_assoc()): ?>
                                <?php $isHabis = (int) $item['stok'] <= 0; ?>
                                <tr>
                                    <td><code><?php echo e($item['kode_barang']); ?></code></td>
                                    <td>
                                        <div class="fw-semibold"><?php echo e($item['nama_barang']); ?></div>
                                        <div class="text-muted small"><?php echo e($item['nama_kategori'] ?? '-'); ?></div>
                                    </td>
                                    <td class="fw-semibold"><?php echo (int) $item['stok']; ?> <?php echo e($item['satuan']); ?></td>
                                    <td>
                                        <?php if ($isHabis): ?>
                                            <span class="badge bg-danger">Habis</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Menipis (Min <?php echo (int) $item['stok_minimum']; ?>)</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Semua stok barang dalam kondisi aman.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Transaksi Terbaru -->
    <div class="col-12 col-lg-6">
        <div class="app-card h-100">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h3 class="h6 fw-bold mb-0" id="recent-trx-title">
                    <i class="bi bi-clock-history text-primary me-1"></i>Transaksi Stok Terbaru
                </h3>
                <a href="dashboard.php?p=stock_transactions" class="btn btn-link btn-sm text-decoration-none p-0">Kelola</a>
            </div>
            <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="recent-trx-title">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Tipe</th>
                            <th>Jumlah</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recentTrxRes && $recentTrxRes->num_rows > 0): ?>
                            <?php while ($trx = $recentTrxRes->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?php echo e($trx['nama_barang']); ?></div>
                                        <div class="text-muted small"><?php echo e($trx['kode_transaksi']); ?></div>
                                    </td>
                                    <td>
                                        <?php if ($trx['tipe'] === 'masuk'): ?>
                                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Masuk</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">Keluar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-semibold">
                                        <?php echo ($trx['tipe'] === 'masuk' ? '+' : '-') . (int) $trx['jumlah']; ?> <?php echo e($trx['satuan']); ?>
                                    </td>
                                    <td class="text-muted small"><?php echo e(date('d M Y H:i', strtotime($trx['tanggal']))); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Belum ada transaksi stok.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

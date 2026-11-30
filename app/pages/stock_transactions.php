<?php
if (!isset($connect)) {
    header('Location: ../dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Token keamanan tidak valid.');
        header('Location: dashboard.php?p=stock_transactions');
        exit;
    }

    $barangId   = filter_input(INPUT_POST, 'barang_id', FILTER_VALIDATE_INT);
    $tipe       = $_POST['tipe'] ?? '';
    $jumlah     = filter_input(INPUT_POST, 'jumlah', FILTER_VALIDATE_INT);
    $keterangan = trim($_POST['keterangan'] ?? '');

    if (!$barangId || !in_array($tipe, ['masuk', 'keluar'], true) || !$jumlah || $jumlah < 1) {
        set_flash('warning', 'Pilih barang, tipe transaksi, dan jumlah minimal 1.');
        header('Location: dashboard.php?p=stock_transactions');
        exit;
    }

    $connect->begin_transaction();
    try {
        $lockStmt = $connect->prepare('SELECT stok, nama_barang FROM `barang` WHERE id = ? FOR UPDATE');
        $lockStmt->bind_param('i', $barangId);
        $lockStmt->execute();
        $item = $lockStmt->get_result()->fetch_assoc();

        if (!$item) {
            throw new RuntimeException('Barang tidak ditemukan.');
        }

        $stokSekarang = (int) $item['stok'];
        if ($tipe === 'keluar' && $stokSekarang < $jumlah) {
            throw new RuntimeException('Stok "' . $item['nama_barang'] . '" tidak mencukupi (tersedia: ' . $stokSekarang . ').');
        }

        $stokBaru = $tipe === 'masuk' ? ($stokSekarang + $jumlah) : ($stokSekarang - $jumlah);
        $updStmt = $connect->prepare('UPDATE `barang` SET stok = ? WHERE id = ?');
        $updStmt->bind_param('ii', $stokBaru, $barangId);
        $updStmt->execute();

        $kodeTrx = 'TRX-' . date('YmdHis') . '-' . random_int(10, 99);
        $uid = (int) ($_SESSION['user_id'] ?? 0) ?: null;
        $insStmt = $connect->prepare('INSERT INTO `transaksi_stok` (kode_transaksi, barang_id, tipe, jumlah, keterangan, user_id) VALUES (?, ?, ?, ?, ?, ?)');
        $insStmt->bind_param('sisisi', $kodeTrx, $barangId, $tipe, $jumlah, $keterangan, $uid);
        $insStmt->execute();

        $connect->commit();
        set_flash('success', 'Transaksi ' . $kodeTrx . ' berhasil dicatat. Stok terbaru: ' . $stokBaru . '.');
    } catch (Throwable $ex) {
        $connect->rollback();
        set_flash('danger', $ex->getMessage());
    }

    header('Location: dashboard.php?p=stock_transactions');
    exit;
}

$tipeFilter = $_GET['tipe'] ?? '';
$sql = 'SELECT t.*, b.kode_barang, b.nama_barang, b.satuan, u.username
        FROM `transaksi_stok` t
        JOIN `barang` b ON b.id = t.barang_id
        LEFT JOIN `user` u ON u.id = t.user_id';
if (in_array($tipeFilter, ['masuk', 'keluar'], true)) {
    $sql .= ' WHERE t.tipe = ?';
}
$sql .= ' ORDER BY t.tanggal DESC, t.id DESC';

$stmt = $connect->prepare($sql);
if (in_array($tipeFilter, ['masuk', 'keluar'], true)) {
    $stmt->bind_param('s', $tipeFilter);
}
$stmt->execute();
$trxList = $stmt->get_result();

$barangList = $connect->query('SELECT id, kode_barang, nama_barang, stok, satuan FROM `barang` ORDER BY nama_barang ASC')->fetch_all(MYSQLI_ASSOC);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-1">Transaksi Stok (Masuk &amp; Keluar)</h2>
        <p class="text-muted small mb-0">Catat pergerakan stok masuk dari supplier atau stok keluar operasional.</p>
    </div>
    <button type="button" class="btn btn-primary" data-open-dialog="trxDialog">
        <i class="bi bi-plus-lg me-1"></i>Catat Transaksi
    </button>
</div>

<!-- Filter Tabs -->
<div class="btn-group mb-3" role="group" aria-label="Filter tipe transaksi">
    <a href="dashboard.php?p=stock_transactions" class="btn btn-sm <?php echo $tipeFilter === '' ? 'btn-dark' : 'btn-outline-dark'; ?>">Semua</a>
    <a href="dashboard.php?p=stock_transactions&tipe=masuk" class="btn btn-sm <?php echo $tipeFilter === 'masuk' ? 'btn-success' : 'btn-outline-success'; ?>">Barang Masuk</a>
    <a href="dashboard.php?p=stock_transactions&tipe=keluar" class="btn btn-sm <?php echo $tipeFilter === 'keluar' ? 'btn-danger' : 'btn-outline-danger'; ?>">Barang Keluar</a>
</div>

<div class="app-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h3 class="h6 fw-bold mb-0" id="trx-table-title">Riwayat Transaksi Stok</h3>
        <span class="badge bg-primary-subtle text-primary-emphasis"><?php echo $trxList->num_rows; ?> Transaksi</span>
    </div>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="trx-table-title">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Barang</th>
                    <th>Tipe</th>
                    <th>Jumlah</th>
                    <th>Keterangan</th>
                    <th>Petugas</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($trxList->num_rows > 0): ?>
                    <?php while ($row = $trxList->fetch_assoc()): ?>
                        <tr>
                            <td><code><?php echo e($row['kode_transaksi']); ?></code></td>
                            <td>
                                <div class="fw-semibold"><?php echo e($row['nama_barang']); ?></div>
                                <div class="text-muted small"><?php echo e($row['kode_barang']); ?></div>
                            </td>
                            <td>
                                <?php if ($row['tipe'] === 'masuk'): ?>
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">
                                        <i class="bi bi-arrow-down-left me-1"></i>Masuk
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">
                                        <i class="bi bi-arrow-up-right me-1"></i>Keluar
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold">
                                <?php echo ($row['tipe'] === 'masuk' ? '+' : '-') . (int) $row['jumlah']; ?> <?php echo e($row['satuan']); ?>
                            </td>
                            <td><?php echo e($row['keterangan'] ?: '-'); ?></td>
                            <td><?php echo e($row['username'] ?? '-'); ?></td>
                            <td class="text-muted small"><?php echo e(date('d M Y H:i', strtotime($row['tanggal']))); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada riwayat transaksi.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<dialog id="trxDialog" class="app-dialog" closedby="any" aria-labelledby="trx-dialog-title">
    <div class="app-dialog-header">
        <h2 id="trx-dialog-title">Catat Transaksi Stok</h2>
        <button type="button" class="btn-close" data-close-dialog aria-label="Tutup"></button>
    </div>
    <form method="post" action="dashboard.php?p=stock_transactions">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <div class="app-dialog-body">
            <div class="mb-3">
                <label for="trx-barang" class="form-label small fw-semibold">Pilih Barang *</label>
                <select class="form-select" id="trx-barang" name="barang_id" required autofocus>
                    <option value="" disabled selected>-- Pilih Barang --</option>
                    <?php foreach ($barangList as $b): ?>
                        <option value="<?php echo (int) $b['id']; ?>">
                            <?php echo e($b['kode_barang'] . ' — ' . $b['nama_barang'] . ' (Stok: ' . $b['stok'] . ' ' . $b['satuan'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="trx-tipe" class="form-label small fw-semibold">Tipe Transaksi *</label>
                    <select class="form-select" id="trx-tipe" name="tipe" required>
                        <option value="masuk">Barang Masuk (+)</option>
                        <option value="keluar">Barang Keluar (-)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="trx-jumlah" class="form-label small fw-semibold">Jumlah *</label>
                    <input type="number" class="form-control" id="trx-jumlah" name="jumlah" min="1" value="1" required>
                </div>
            </div>
            <div class="mb-0">
                <label for="trx-ket" class="form-label small fw-semibold">Keterangan</label>
                <input type="text" class="form-control" id="trx-ket" name="keterangan" placeholder="Contoh: Restock dari supplier / Pengiriman ke cabang">
            </div>
        </div>
        <div class="app-dialog-footer">
            <button type="button" class="btn btn-light border" data-close-dialog>Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Transaksi</button>
        </div>
    </form>
</dialog>

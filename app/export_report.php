<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/database.php';

require_login();

$kategoriFilter = filter_input(INPUT_GET, 'kategori', FILTER_VALIDATE_INT) ?: 0;
$statusFilter   = $_GET['status_stok'] ?? '';

$sql = 'SELECT b.kode_barang, b.nama_barang, k.nama_kategori, s.nama_supplier, b.stok, b.satuan, b.stok_minimum, b.harga_beli, b.harga_jual, b.lokasi_rak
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
$result = $stmt->get_result();

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="laporan-inventory-' . date('Ymd-His') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM agar rapi di Excel
fputcsv($out, ['Kode Barang', 'Nama Barang', 'Kategori', 'Supplier', 'Stok', 'Satuan', 'Stok Minimum', 'Harga Beli', 'Harga Jual', 'Nilai Aset', 'Lokasi Rak']);

while ($row = $result->fetch_assoc()) {
    $nilai = ((int) $row['stok']) * ((float) $row['harga_beli']);
    fputcsv($out, [
        $row['kode_barang'],
        $row['nama_barang'],
        $row['nama_kategori'] ?? '-',
        $row['nama_supplier'] ?? '-',
        $row['stok'],
        $row['satuan'],
        $row['stok_minimum'],
        $row['harga_beli'],
        $row['harga_jual'],
        $nilai,
        $row['lokasi_rak'] ?? '-',
    ]);
}
fclose($out);
exit;

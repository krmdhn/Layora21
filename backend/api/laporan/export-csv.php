<?php
// backend/api/laporan/export-csv.php
// Requirements: 7.5
// CSV rows match JSON summary rows exactly

require_once __DIR__ . '/../../middleware/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/security.php';
require_once __DIR__ . '/../../helpers/csv.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Content-Type: application/json; charset=UTF-8');
    jsonError('Method tidak diizinkan.', 405);
}

$tanggalMulai   = isset($_GET['tanggal_mulai'])   ? trim($_GET['tanggal_mulai'])   : date('Y-m-d', strtotime('-30 days'));
$tanggalSelesai = isset($_GET['tanggal_selesai']) ? trim($_GET['tanggal_selesai']) : date('Y-m-d');
$jenis          = isset($_GET['jenis'])            ? trim(strtolower($_GET['jenis'])) : 'semua';

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai)) {
    header('Content-Type: application/json; charset=UTF-8');
    jsonError('Format tanggal tidak valid.', 400);
}

$pdo = getDB();

// Query total masuk per barang in date range (inclusive) — Requirements 7.5
$stmtMasuk = $pdo->prepare(
    'SELECT b.id_barang, b.nama_barang, COALESCE(SUM(bm.jumlah), 0) AS total_masuk
     FROM barang b
     LEFT JOIN barang_masuk bm
       ON bm.id_barang = b.id_barang
       AND bm.tanggal BETWEEN ? AND ?
     GROUP BY b.id_barang, b.nama_barang
     ORDER BY b.nama_barang ASC'
);
$stmtMasuk->execute([$tanggalMulai, $tanggalSelesai]);
$masukRows = $stmtMasuk->fetchAll();

// Query total keluar per barang in date range (inclusive) — Requirements 7.5
$stmtKeluar = $pdo->prepare(
    'SELECT b.id_barang, COALESCE(SUM(bk.jumlah), 0) AS total_keluar
     FROM barang b
     LEFT JOIN barang_keluar bk
       ON bk.id_barang = b.id_barang
       AND bk.tanggal BETWEEN ? AND ?
     GROUP BY b.id_barang'
);
$stmtKeluar->execute([$tanggalMulai, $tanggalSelesai]);
$keluarMap = [];
foreach ($stmtKeluar->fetchAll() as $row) {
    $keluarMap[(int) $row['id_barang']] = (int) $row['total_keluar'];
}

$rows = [];
foreach ($masukRows as $row) {
    $idBarang    = (int) $row['id_barang'];
    $totalMasuk  = (int) $row['total_masuk'];
    $totalKeluar = isset($keluarMap[$idBarang]) ? $keluarMap[$idBarang] : 0;

    if ($jenis === 'masuk' && $totalMasuk === 0) continue;
    if ($jenis === 'keluar' && $totalKeluar === 0) continue;
    if ($jenis === 'semua' && $totalMasuk === 0 && $totalKeluar === 0) continue;

    $rows[] = [$row['nama_barang'], $totalMasuk, $totalKeluar];
}

// Set custom filename with date range
$filename = 'laporan-logistik-' . $tanggalMulai . '-sd-' . $tanggalSelesai . '.csv';

// Output CSV with UTF-8 BOM for Excel compatibility
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'wb');
fwrite($output, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
fputcsv($output, ['Nama Barang', 'Total Masuk', 'Total Keluar']);
foreach ($rows as $row) {
    fputcsv($output, $row);
}
fclose($output);
exit;

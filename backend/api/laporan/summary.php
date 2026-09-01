<?php
// backend/api/laporan/summary.php
// Requirements: 7.3

require_once __DIR__ . '/../../middleware/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/security.php';

setCorsHeaders();
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Method tidak diizinkan.', 405);
}

$tanggalMulai   = isset($_GET['tanggal_mulai'])   ? trim($_GET['tanggal_mulai'])   : '';
$tanggalSelesai = isset($_GET['tanggal_selesai']) ? trim($_GET['tanggal_selesai']) : '';
$jenis          = isset($_GET['jenis'])            ? trim(strtolower($_GET['jenis'])) : 'semua';

// Default to last 30 days if no dates provided
if (!$tanggalMulai) {
    $tanggalMulai = date('Y-m-d', strtotime('-30 days'));
}
if (!$tanggalSelesai) {
    $tanggalSelesai = date('Y-m-d');
}

// Basic date format validation
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai)) {
    jsonError('Format tanggal tidak valid. Gunakan format YYYY-MM-DD.', 400);
}

$pdo = getDB();

// Query total masuk per barang in date range (inclusive) — Requirements 7.3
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

// Query total keluar per barang in date range (inclusive) — Requirements 7.3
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

// Merge and filter based on jenis
$summary = [];
foreach ($masukRows as $row) {
    $idBarang    = (int) $row['id_barang'];
    $totalMasuk  = (int) $row['total_masuk'];
    $totalKeluar = isset($keluarMap[$idBarang]) ? $keluarMap[$idBarang] : 0;

    // Filter by jenis
    if ($jenis === 'masuk' && $totalMasuk === 0) continue;
    if ($jenis === 'keluar' && $totalKeluar === 0) continue;
    // 'semua' or default: include all barang that have any transaction
    if ($jenis === 'semua' && $totalMasuk === 0 && $totalKeluar === 0) continue;

    $summary[] = [
        'nama_barang'  => $row['nama_barang'],
        'total_masuk'  => $totalMasuk,
        'total_keluar' => $totalKeluar,
    ];
}

jsonSuccess([
    'summary' => $summary,
    'periode' => [
        'mulai'    => $tanggalMulai,
        'selesai'  => $tanggalSelesai,
    ],
], 'Berhasil');

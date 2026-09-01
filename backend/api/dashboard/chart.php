<?php
// backend/api/dashboard/chart.php
// Requirements: 2.5

require_once __DIR__ . '/../../helpers/security.php';
require_once __DIR__ . '/../../middleware/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';

setCorsHeaders();
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Method tidak diizinkan.', 405);
}

$pdo = getDB();

// Build last 7 days date array (6 days ago to today)
$dates = [];
for ($i = 6; $i >= 0; $i--) {
    $dates[] = date('Y-m-d', strtotime("-$i days"));
}

// Query barang_masuk aggregated per day for last 7 days
$stmtMasuk = $pdo->prepare(
    'SELECT tanggal, SUM(jumlah) AS total
     FROM barang_masuk
     WHERE tanggal >= ? AND tanggal <= CURDATE()
     GROUP BY tanggal'
);
$stmtMasuk->execute([$dates[0]]);
$masukByDate = [];
foreach ($stmtMasuk->fetchAll() as $row) {
    $masukByDate[$row['tanggal']] = (int) $row['total'];
}

// Query barang_keluar aggregated per day for last 7 days
$stmtKeluar = $pdo->prepare(
    'SELECT tanggal, SUM(jumlah) AS total
     FROM barang_keluar
     WHERE tanggal >= ? AND tanggal <= CURDATE()
     GROUP BY tanggal'
);
$stmtKeluar->execute([$dates[0]]);
$keluarByDate = [];
foreach ($stmtKeluar->fetchAll() as $row) {
    $keluarByDate[$row['tanggal']] = (int) $row['total'];
}

// Build 7-item array with all dates (fill 0 for missing)
$chartData = [];
foreach ($dates as $date) {
    $chartData[] = [
        'tanggal' => $date,
        'masuk'   => isset($masukByDate[$date]) ? $masukByDate[$date] : 0,
        'keluar'  => isset($keluarByDate[$date]) ? $keluarByDate[$date] : 0,
    ];
}

jsonSuccess($chartData, 'Berhasil');

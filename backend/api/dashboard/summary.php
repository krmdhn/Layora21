<?php
// backend/api/dashboard/summary.php
// Requirements: 2.2, 2.5

require_once __DIR__ . '/../../../helpers/security.php';
require_once __DIR__ . '/../../../middleware/auth.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../helpers/response.php';

setCorsHeaders();
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Method tidak diizinkan.', 405);
}

$pdo = getDB();

// Total SKU (all barang)
$totalSku = (int) $pdo->query('SELECT COUNT(*) FROM barang')->fetchColumn();

// Barang masuk hari ini
$stmtMasuk = $pdo->prepare('SELECT COALESCE(SUM(jumlah), 0) FROM barang_masuk WHERE tanggal = CURDATE()');
$stmtMasuk->execute();
$masukHariIni = (int) $stmtMasuk->fetchColumn();

// Barang keluar hari ini
$stmtKeluar = $pdo->prepare('SELECT COALESCE(SUM(jumlah), 0) FROM barang_keluar WHERE tanggal = CURDATE()');
$stmtKeluar->execute();
$keluarHariIni = (int) $stmtKeluar->fetchColumn();

// Stok menipis (< 10)
$stmtMenipis = $pdo->prepare('SELECT COUNT(*) FROM barang WHERE stok < 10');
$stmtMenipis->execute();
$stokMenipis = (int) $stmtMenipis->fetchColumn();

jsonSuccess([
    'total_sku'        => $totalSku,
    'masuk_hari_ini'   => $masukHariIni,
    'keluar_hari_ini'  => $keluarHariIni,
    'stok_menipis'     => $stokMenipis,
], 'Berhasil');

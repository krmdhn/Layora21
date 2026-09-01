<?php
// backend/api/barang/delete.php
// Requirements: 3.9, 3.10, 3.11, 12.1, 12.5, 12.6, 12.7
// Usage: DELETE /api/barang/delete.php?id={id_barang}

require_once __DIR__ . '/../../../middleware/auth.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../helpers/response.php';
require_once __DIR__ . '/../../../helpers/security.php';

setCorsHeaders();
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    jsonError('Method tidak diizinkan.', 405);
}

// Get id from query string
$idBarang = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($idBarang <= 0) {
    jsonError('Parameter id tidak valid.', 400);
}

$pdo = getDB();

// Check if barang exists (Requirement 3.11)
$stmtExist = $pdo->prepare('SELECT id_barang FROM barang WHERE id_barang = ? LIMIT 1');
$stmtExist->execute([$idBarang]);
if (!$stmtExist->fetch()) {
    jsonError('Barang tidak ditemukan.', 404);
}

// Check for references in barang_masuk or barang_keluar (Requirement 3.10)
$stmtMasuk = $pdo->prepare(
    'SELECT COUNT(*) AS cnt FROM barang_masuk WHERE id_barang = ? LIMIT 1'
);
$stmtMasuk->execute([$idBarang]);
if ((int)$stmtMasuk->fetchColumn() > 0) {
    jsonError('Barang tidak dapat dihapus karena memiliki riwayat transaksi.', 409);
}

$stmtKeluar = $pdo->prepare(
    'SELECT COUNT(*) AS cnt FROM barang_keluar WHERE id_barang = ? LIMIT 1'
);
$stmtKeluar->execute([$idBarang]);
if ((int)$stmtKeluar->fetchColumn() > 0) {
    jsonError('Barang tidak dapat dihapus karena memiliki riwayat transaksi.', 409);
}

// Delete barang (Requirement 3.9)
$stmtDelete = $pdo->prepare('DELETE FROM barang WHERE id_barang = ?');
$stmtDelete->execute([$idBarang]);

jsonSuccess(null, 'Barang berhasil dihapus.');

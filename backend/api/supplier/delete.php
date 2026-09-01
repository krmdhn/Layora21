<?php
// backend/api/supplier/delete.php
// Requirements: 11.4, 11.6, 11.7, 12.1, 12.5, 12.6, 12.7
// Usage: DELETE /api/supplier/delete.php?id={id_supplier}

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
$idSupplier = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($idSupplier <= 0) {
    jsonError('Parameter id tidak valid.', 400);
}

$pdo = getDB();

// Check if supplier exists (Requirement 11.4)
$stmtExist = $pdo->prepare('SELECT id_supplier FROM supplier WHERE id_supplier = ? LIMIT 1');
$stmtExist->execute([$idSupplier]);
if (!$stmtExist->fetch()) {
    jsonError('Supplier tidak ditemukan.', 404);
}

// Check for references in barang (Requirement 11.7)
$stmtBarang = $pdo->prepare(
    'SELECT COUNT(*) FROM barang WHERE id_supplier = ? LIMIT 1'
);
$stmtBarang->execute([$idSupplier]);
if ((int)$stmtBarang->fetchColumn() > 0) {
    jsonError('Supplier tidak dapat dihapus karena memiliki data terkait.', 409);
}

// Check for references in barang_masuk (Requirement 11.7)
$stmtMasuk = $pdo->prepare(
    'SELECT COUNT(*) FROM barang_masuk WHERE id_supplier = ? LIMIT 1'
);
$stmtMasuk->execute([$idSupplier]);
if ((int)$stmtMasuk->fetchColumn() > 0) {
    jsonError('Supplier tidak dapat dihapus karena memiliki data terkait.', 409);
}

// Delete supplier (Requirement 11.6)
$stmtDelete = $pdo->prepare('DELETE FROM supplier WHERE id_supplier = ?');
$stmtDelete->execute([$idSupplier]);

jsonSuccess(null, 'Supplier berhasil dihapus.');

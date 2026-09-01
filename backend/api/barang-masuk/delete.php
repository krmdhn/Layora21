<?php
// backend/api/barang-masuk/delete.php
// Requirements: 4.7, 4.8, 4.9, 12.1, 12.5, 12.6, 12.7
// Usage: DELETE /api/barang-masuk/delete.php?id={id_masuk}
// Property 3 — Delete Masuk Reversal: after deletion stok = s - n, or HTTP 422 if s - n < 0

require_once __DIR__ . '/../../../middleware/auth.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../helpers/response.php';
require_once __DIR__ . '/../../../helpers/security.php';

setCorsHeaders();
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    jsonError('Method tidak diizinkan.', 405);
}

// Get id_masuk from query string
$idMasuk = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($idMasuk <= 0) {
    jsonError('Parameter id tidak valid.', 400);
}

$pdo = getDB();

// Fetch the transaction record to get jumlah and id_barang
$stmtFind = $pdo->prepare(
    'SELECT bm.id_masuk, bm.jumlah, bm.id_barang, b.stok
     FROM barang_masuk bm
     INNER JOIN barang b ON bm.id_barang = b.id_barang
     WHERE bm.id_masuk = ?
     LIMIT 1'
);
$stmtFind->execute([$idMasuk]);
$record = $stmtFind->fetch();

// HTTP 404 if not found
if (!$record) {
    jsonError('Transaksi barang masuk tidak ditemukan.', 404);
}

$jumlah   = (int) $record['jumlah'];
$idBarang = (int) $record['id_barang'];
$stokSaat = (int) $record['stok'];

// HTTP 422 if deletion would cause negative stock (Requirement 4.8, Property 3)
if ($stokSaat - $jumlah < 0) {
    jsonError(
        'Penghapusan tidak dapat dilakukan karena akan menyebabkan stok negatif.',
        422
    );
}

// ATOMIC TRANSACTION: DELETE barang_masuk + UPDATE stok (Requirements 4.7, 4.9, Property 3)
$pdo->beginTransaction();
try {
    // Delete the transaction record
    $pdo->prepare('DELETE FROM barang_masuk WHERE id_masuk = ?')
        ->execute([$idMasuk]);

    // Atomically decrement stok
    $pdo->prepare('UPDATE barang SET stok = stok - ? WHERE id_barang = ?')
        ->execute([$jumlah, $idBarang]);

    $pdo->commit();

    jsonSuccess(null, 'Transaksi barang masuk berhasil dihapus.');
} catch (Exception $e) {
    $pdo->rollBack();
    jsonError('Transaksi gagal. Silakan coba lagi.', 500);
}

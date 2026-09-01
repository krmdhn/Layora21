<?php
// backend/api/barang-keluar/delete.php
// Requirements: 5.8, 5.9
// Property 4 — Delete Keluar Reversal: after deletion stok = stok + jumlah

require_once __DIR__ . '/../../../middleware/auth.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../helpers/response.php';
require_once __DIR__ . '/../../../helpers/security.php';

setCorsHeaders();
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    jsonError('Method tidak diizinkan.', 405);
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    jsonError('ID tidak valid.', 400);
}

$pdo = getDB();

// ATOMIC TRANSACTION: DELETE + UPDATE stok (Property 4)
$pdo->beginTransaction();
try {
    // Fetch the record (lock it for update)
    $stmt = $pdo->prepare(
        'SELECT bk.id_keluar, bk.jumlah, bk.id_barang
         FROM barang_keluar bk
         WHERE bk.id_keluar = ?
         FOR UPDATE'
    );
    $stmt->execute([$id]);
    $record = $stmt->fetch();

    if (!$record) {
        $pdo->rollBack();
        jsonError('Transaksi barang keluar tidak ditemukan.', 404);
    }

    // Delete the outgoing record
    $pdo->prepare('DELETE FROM barang_keluar WHERE id_keluar = ?')->execute([$id]);

    // Restore stock (add back the jumlah)
    $pdo->prepare('UPDATE barang SET stok = stok + ? WHERE id_barang = ?')
        ->execute([$record['jumlah'], $record['id_barang']]);

    $pdo->commit();

    jsonSuccess(null, 'Barang keluar berhasil dihapus.');
} catch (Exception $e) {
    $pdo->rollBack();
    jsonError('Transaksi gagal. Silakan coba lagi.', 500);
}

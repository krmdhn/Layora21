<?php
// backend/api/barang/list.php
// Requirements: 3.1, 3.2, 12.1, 12.5, 12.6, 12.7

require_once __DIR__ . '/../../../middleware/auth.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../helpers/response.php';
require_once __DIR__ . '/../../../helpers/security.php';

setCorsHeaders();
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Method tidak diizinkan.', 405);
}

$pdo = getDB();

$stmt = $pdo->prepare(
    'SELECT
        b.id_barang,
        b.kode_barang,
        b.nama_barang,
        b.kategori,
        b.satuan,
        b.stok,
        b.harga,
        b.id_supplier,
        s.nama_supplier,
        b.created_at,
        b.updated_at
     FROM barang b
     LEFT JOIN supplier s ON b.id_supplier = s.id_supplier
     ORDER BY b.nama_barang ASC'
);
$stmt->execute();
$barang = $stmt->fetchAll();

jsonSuccess($barang, 'Daftar barang berhasil dimuat.');

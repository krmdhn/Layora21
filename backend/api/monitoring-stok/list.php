<?php
// backend/api/monitoring-stok/list.php
// Requirements: 6.2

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

$stmt = $pdo->query(
    'SELECT id_barang, kode_barang, nama_barang, kategori, satuan, stok
     FROM barang
     ORDER BY nama_barang ASC'
);

jsonSuccess($stmt->fetchAll(), 'Berhasil');

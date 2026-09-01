<?php
// backend/api/barang-keluar/list.php
// Requirements: 5.2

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
    'SELECT bk.id_keluar, bk.tanggal, bk.jumlah, bk.tujuan, bk.keterangan, bk.created_at,
            b.id_barang, b.kode_barang, b.nama_barang, b.satuan, b.stok
     FROM barang_keluar bk
     JOIN barang b ON bk.id_barang = b.id_barang
     ORDER BY bk.tanggal DESC, bk.created_at DESC'
);

jsonSuccess($stmt->fetchAll(), 'Berhasil');

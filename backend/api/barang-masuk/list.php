<?php
// backend/api/barang-masuk/list.php
// Requirements: 4.1, 4.2, 12.1, 12.5, 12.6, 12.7
// Usage: GET /api/barang-masuk/list.php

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
        bm.id_masuk,
        bm.tanggal,
        b.kode_barang,
        b.nama_barang,
        s.nama_supplier,
        bm.jumlah,
        bm.keterangan,
        bm.id_barang,
        bm.id_supplier,
        bm.created_at
     FROM barang_masuk bm
     INNER JOIN barang b   ON bm.id_barang   = b.id_barang
     INNER JOIN supplier s ON bm.id_supplier = s.id_supplier
     ORDER BY bm.tanggal DESC, bm.created_at DESC'
);
$stmt->execute();
$records = $stmt->fetchAll();

jsonSuccess($records, 'Daftar barang masuk berhasil dimuat.');

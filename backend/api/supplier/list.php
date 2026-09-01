<?php
// backend/api/supplier/list.php
// Requirements: 11.1, 12.1, 12.5, 12.6, 12.7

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
        id_supplier,
        nama_supplier,
        alamat,
        telepon
     FROM supplier
     ORDER BY nama_supplier ASC'
);
$stmt->execute();
$suppliers = $stmt->fetchAll();

jsonSuccess($suppliers, 'Daftar supplier berhasil dimuat.');

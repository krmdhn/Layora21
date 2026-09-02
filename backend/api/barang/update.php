<?php
// backend/api/barang/update.php
// Requirements: 3.7, 3.8, 12.1, 12.5, 12.6, 12.7
// Usage: PUT /api/barang/update.php?id={id_barang}

require_once __DIR__ . '/../../middleware/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/security.php';

setCorsHeaders();
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    jsonError('Method tidak diizinkan.', 405);
}

// Get id from query string
$idBarang = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($idBarang <= 0) {
    jsonError('Parameter id tidak valid.', 400);
}

$decoded = json_decode(file_get_contents('php://input'), true);
$data = is_array($decoded) ? $decoded : array();

// Validate required fields for update
$error = requireFields(['kode_barang', 'nama_barang', 'satuan', 'id_supplier'], $data);
if ($error) {
    jsonError("Field wajib tidak boleh kosong: $error", 400);
}

$kodeBarang = sanitizeInput((string)$data['kode_barang']);
$namaBarang = sanitizeInput((string)$data['nama_barang']);
$satuan     = sanitizeInput((string)$data['satuan']);
$idSupplier = (int)$data['id_supplier'];
$kategori   = isset($data['kategori']) ? sanitizeInput((string)$data['kategori']) : null;
$harga      = isset($data['harga']) && $data['harga'] !== '' ? (float)$data['harga'] : 0.00;
$stok       = isset($data['stok']) && $data['stok'] !== '' ? (int)$data['stok'] : 0;

// Re-check that required string fields are not empty after sanitizing
if ($kodeBarang === '') jsonError("Field wajib tidak boleh kosong: kode_barang", 400);
if ($namaBarang === '') jsonError("Field wajib tidak boleh kosong: nama_barang", 400);
if ($satuan === '')     jsonError("Field wajib tidak boleh kosong: satuan", 400);
if ($idSupplier <= 0)   jsonError("Field wajib tidak boleh kosong: id_supplier", 400);

// Validate lengths
$lenError = validateLength($kodeBarang, 20, 'kode_barang');
if ($lenError) jsonError($lenError, 400);

$lenError = validateLength($namaBarang, 100, 'nama_barang');
if ($lenError) jsonError($lenError, 400);

$lenError = validateLength($satuan, 20, 'satuan');
if ($lenError) jsonError($lenError, 400);

if ($kategori !== null) {
    $lenError = validateLength($kategori, 50, 'kategori');
    if ($lenError) jsonError($lenError, 400);
}

// Validate stok is non-negative
if ($stok < 0) {
    jsonError("Field 'stok' tidak boleh bernilai negatif.", 400);
}

$pdo = getDB();

// Check if barang exists (Requirement 3.8)
$stmtExist = $pdo->prepare('SELECT id_barang FROM barang WHERE id_barang = ? LIMIT 1');
$stmtExist->execute([$idBarang]);
if (!$stmtExist->fetch()) {
    jsonError('Barang tidak ditemukan.', 404);
}

// Check if kode_barang is used by a different barang (unique constraint)
$stmtCheck = $pdo->prepare(
    'SELECT id_barang FROM barang WHERE kode_barang = ? AND id_barang != ? LIMIT 1'
);
$stmtCheck->execute([$kodeBarang, $idBarang]);
if ($stmtCheck->fetch()) {
    jsonError('Kode barang sudah terdaftar.', 409);
}

// Check if id_supplier exists
$stmtSupplier = $pdo->prepare('SELECT id_supplier FROM supplier WHERE id_supplier = ? LIMIT 1');
$stmtSupplier->execute([$idSupplier]);
if (!$stmtSupplier->fetch()) {
    jsonError('Supplier tidak ditemukan.', 404);
}

// Update barang
$stmtUpdate = $pdo->prepare(
    'UPDATE barang
     SET kode_barang = ?, nama_barang = ?, kategori = ?, satuan = ?, stok = ?, harga = ?, id_supplier = ?
     WHERE id_barang = ?'
);
$stmtUpdate->execute([$kodeBarang, $namaBarang, $kategori, $satuan, $stok, $harga, $idSupplier, $idBarang]);

// Fetch updated record with supplier name
$stmtFetch = $pdo->prepare(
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
     WHERE b.id_barang = ?'
);
$stmtFetch->execute([$idBarang]);
$updatedBarang = $stmtFetch->fetch();

jsonSuccess($updatedBarang, 'Barang berhasil diperbarui.');

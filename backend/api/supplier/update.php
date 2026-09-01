<?php
// backend/api/supplier/update.php
// Requirements: 11.4, 11.5, 12.1, 12.5, 12.6, 12.7
// Usage: PUT /api/supplier/update.php?id={id_supplier}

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
$idSupplier = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($idSupplier <= 0) {
    jsonError('Parameter id tidak valid.', 400);
}

$decoded = json_decode(file_get_contents('php://input'), true);
$data = is_array($decoded) ? $decoded : array();

// Validate required field: nama_supplier
$error = requireFields(['nama_supplier'], $data);
if ($error) {
    jsonError("Field wajib tidak boleh kosong: $error", 400);
}

$namaSupplier = sanitizeInput((string)$data['nama_supplier']);

// Re-check after sanitizing
if ($namaSupplier === '') {
    jsonError('Field wajib tidak boleh kosong: nama_supplier', 400);
}

// Validate length: nama_supplier max 100 chars
$lenError = validateLength($namaSupplier, 100, 'nama_supplier');
if ($lenError) {
    jsonError($lenError, 400);
}

// Optional fields
$alamat  = isset($data['alamat'])  ? sanitizeInput((string)$data['alamat'])  : null;
$telepon = isset($data['telepon']) ? sanitizeInput((string)$data['telepon']) : null;

// Validate optional length: telepon max 20 chars
if ($telepon !== null && $telepon !== '') {
    $lenError = validateLength($telepon, 20, 'telepon');
    if ($lenError) {
        jsonError($lenError, 400);
    }
}

$pdo = getDB();

// Check if supplier exists (Requirement 11.4)
$stmtExist = $pdo->prepare('SELECT id_supplier FROM supplier WHERE id_supplier = ? LIMIT 1');
$stmtExist->execute([$idSupplier]);
if (!$stmtExist->fetch()) {
    jsonError('Supplier tidak ditemukan.', 404);
}

// Update supplier (Requirement 11.5)
$stmtUpdate = $pdo->prepare(
    'UPDATE supplier
     SET nama_supplier = ?, alamat = ?, telepon = ?
     WHERE id_supplier = ?'
);
$stmtUpdate->execute([$namaSupplier, $alamat, $telepon, $idSupplier]);

// Fetch updated record
$stmtFetch = $pdo->prepare(
    'SELECT id_supplier, nama_supplier, alamat, telepon
     FROM supplier
     WHERE id_supplier = ?'
);
$stmtFetch->execute([$idSupplier]);
$updatedSupplier = $stmtFetch->fetch();

jsonSuccess($updatedSupplier, 'Supplier berhasil diperbarui.');

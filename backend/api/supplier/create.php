<?php
// backend/api/supplier/create.php
// Requirements: 11.2, 11.3, 12.1, 12.5, 12.6, 12.7

require_once __DIR__ . '/../../middleware/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/security.php';

setCorsHeaders();
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method tidak diizinkan.', 405);
}

$decoded = json_decode(file_get_contents('php://input'), true);
$data = is_array($decoded) ? $decoded : array();

// Validate required field: nama_supplier (Requirement 11.2, 11.3)
$error = requireFields(['nama_supplier'], $data);
if ($error) {
    jsonError("Field wajib tidak boleh kosong: $error", 400);
}

$namaSupplier = sanitizeInput((string)$data['nama_supplier']);

// Re-check after sanitizing (trim might have made it empty)
if ($namaSupplier === '') {
    jsonError('Field wajib tidak boleh kosong: nama_supplier', 400);
}

// Validate length: nama_supplier max 100 chars (Requirement 11.3)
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

// Insert new supplier
$stmt = $pdo->prepare(
    'INSERT INTO supplier (nama_supplier, alamat, telepon)
     VALUES (?, ?, ?)'
);
$stmt->execute([$namaSupplier, $alamat, $telepon]);
$idSupplier = (int)$pdo->lastInsertId();

// Fetch created record
$stmtFetch = $pdo->prepare(
    'SELECT id_supplier, nama_supplier, alamat, telepon
     FROM supplier
     WHERE id_supplier = ?'
);
$stmtFetch->execute([$idSupplier]);
$newSupplier = $stmtFetch->fetch();

jsonSuccess($newSupplier, 'Supplier berhasil ditambahkan.', 201);

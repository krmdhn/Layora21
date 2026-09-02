<?php
// backend/api/barang-masuk/create.php
// Requirements: 4.3, 4.4, 4.5, 4.6, 4.9, 12.1, 12.5, 12.6, 12.7
// Usage: POST /api/barang-masuk/create.php
// Property 1 — Stock Non-Negativity (Barang Masuk): after atomic transaction, stok = s + n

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

// Validate required fields (Requirement 4.5)
$error = requireFields(['tanggal', 'id_barang', 'id_supplier', 'jumlah'], $data);
if ($error) {
    jsonError("Field wajib tidak boleh kosong: $error", 400);
}

// Validate jumlah range: 1 – 999999 (Requirement 4.4)
$jumlah = (int) $data['jumlah'];
if ($jumlah < 1 || $jumlah > 999999) {
    jsonError('Jumlah barang masuk harus antara 1 dan 999.999.', 400);
}

$tanggal    = sanitizeInput((string) $data['tanggal']);
$idBarang   = (int) $data['id_barang'];
$idSupplier = (int) $data['id_supplier'];
$keterangan = isset($data['keterangan']) ? sanitizeInput((string) $data['keterangan']) : '';

if ($idBarang <= 0) {
    jsonError("Field wajib tidak boleh kosong: id_barang", 400);
}
if ($idSupplier <= 0) {
    jsonError("Field wajib tidak boleh kosong: id_supplier", 400);
}

$pdo = getDB();

// Verify barang exists (Requirement 4.6)
$stmtBarang = $pdo->prepare('SELECT id_barang FROM barang WHERE id_barang = ? LIMIT 1');
$stmtBarang->execute([$idBarang]);
if (!$stmtBarang->fetch()) {
    jsonError('Barang tidak ditemukan.', 404);
}

// Verify supplier exists (Requirement 4.6)
$stmtSupplier = $pdo->prepare('SELECT id_supplier FROM supplier WHERE id_supplier = ? LIMIT 1');
$stmtSupplier->execute([$idSupplier]);
if (!$stmtSupplier->fetch()) {
    jsonError('Supplier tidak ditemukan.', 404);
}

// ATOMIC TRANSACTION: INSERT barang_masuk + UPDATE stok (Requirements 4.3, 4.9, Property 1)
$pdo->beginTransaction();
try {
    // Insert the incoming goods record
    $stmtInsert = $pdo->prepare(
        'INSERT INTO barang_masuk (tanggal, jumlah, id_barang, id_supplier, keterangan)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmtInsert->execute([$tanggal, $jumlah, $idBarang, $idSupplier, $keterangan]);
    $idMasuk = (int) $pdo->lastInsertId();

    // Atomically increment stok
    $pdo->prepare('UPDATE barang SET stok = stok + ? WHERE id_barang = ?')
        ->execute([$jumlah, $idBarang]);

    $pdo->commit();

    jsonSuccess(['id_masuk' => $idMasuk], 'Barang masuk berhasil dicatat.', 201);
} catch (Exception $e) {
    $pdo->rollBack();
    jsonError('Transaksi gagal. Silakan coba lagi.', 500);
}

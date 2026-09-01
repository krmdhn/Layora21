<?php
// backend/api/barang-keluar/create.php
// Requirements: 5.3, 5.4, 5.5, 5.6, 5.7, 12.8
// Property 2 — Stock Non-Negativity (Barang Keluar): if stok >= jumlah → success; else HTTP 422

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

// Validate required fields (Requirement 5.6)
$error = requireFields(['tanggal', 'id_barang', 'jumlah', 'tujuan'], $data);
if ($error) {
    jsonError("Field wajib tidak boleh kosong: $error", 400);
}

// Validate jumlah range: 1 – 999999 (Requirement 5.5)
$jumlah = (int) $data['jumlah'];
if ($jumlah < 1 || $jumlah > 999999) {
    jsonError('Jumlah barang keluar harus antara 1 dan 999.999.', 400);
}

// Validate tujuan max 255 chars (Requirement 5.3)
$tujuan = sanitizeInput((string) $data['tujuan']);
$lenError = validateLength($tujuan, 255, 'tujuan');
if ($lenError) jsonError($lenError, 400);

// Validate keterangan max 500 chars (Requirement 5.3)
$keterangan = isset($data['keterangan']) ? sanitizeInput((string) $data['keterangan']) : '';
$lenError = validateLength($keterangan, 500, 'keterangan');
if ($lenError) jsonError($lenError, 400);

$tanggal  = sanitizeInput((string) $data['tanggal']);
$idBarang = (int) $data['id_barang'];

if ($idBarang <= 0) {
    jsonError("Field wajib tidak boleh kosong: id_barang", 400);
}

$pdo = getDB();

// ATOMIC TRANSACTION with SELECT FOR UPDATE (Requirement 12.8, Property 2)
$pdo->beginTransaction();
try {
    // Lock the row to prevent race conditions
    $stmt = $pdo->prepare('SELECT stok FROM barang WHERE id_barang = ? FOR UPDATE');
    $stmt->execute([$idBarang]);
    $barang = $stmt->fetch();

    if (!$barang) {
        $pdo->rollBack();
        jsonError('Barang tidak ditemukan.', 404);
    }

    // Check stock sufficiency (Requirement 5.4)
    if ($barang['stok'] < $jumlah) {
        $pdo->rollBack();
        jsonError(
            'Stok tidak mencukupi untuk transaksi barang keluar.',
            422,
            ['stok_saat_ini' => (int) $barang['stok']]
        );
    }

    // Insert outgoing record
    $stmtInsert = $pdo->prepare(
        'INSERT INTO barang_keluar (tanggal, jumlah, id_barang, tujuan, keterangan)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmtInsert->execute([$tanggal, $jumlah, $idBarang, $tujuan, $keterangan]);
    $idKeluar = (int) $pdo->lastInsertId();

    // Atomically decrement stok
    $pdo->prepare('UPDATE barang SET stok = stok - ? WHERE id_barang = ?')
        ->execute([$jumlah, $idBarang]);

    $pdo->commit();

    jsonSuccess(['id_keluar' => $idKeluar], 'Barang keluar berhasil dicatat.', 201);
} catch (Exception $e) {
    $pdo->rollBack();
    jsonError('Transaksi gagal. Silakan coba lagi.', 500);
}

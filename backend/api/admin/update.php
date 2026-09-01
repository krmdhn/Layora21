<?php
// backend/api/admin/update.php
// Requirements: 8.9, 8.10, 8.11

require_once __DIR__ . '/../../middleware/auth.php';
require_once __DIR__ . '/../../middleware/admin_only.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/security.php';

setCorsHeaders();
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    jsonError('Method tidak diizinkan.', 405);
}

// Extract ID from URL: PUT /api/admin/update.php?id=N
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    jsonError('ID tidak valid.', 400);
}

$decoded = json_decode(file_get_contents('php://input'), true);
$data = is_array($decoded) ? $decoded : array();

$nama = isset($data['nama']) ? sanitizeInput((string) $data['nama']) : null;
$role = isset($data['role']) ? sanitizeInput((string) $data['role']) : null;
$password = isset($data['password']) ? (string) $data['password'] : null;

$pdo = getDB();

// Check ID exists (Requirement 8.11)
$stmtCheck = $pdo->prepare('SELECT id_admin FROM admin WHERE id_admin = ? LIMIT 1');
$stmtCheck->execute([$id]);
if (!$stmtCheck->fetch()) {
    jsonError('Admin tidak ditemukan.', 404);
}

// Build dynamic UPDATE
$fields = [];
$params = [];

if ($nama !== null && $nama !== '') {
    $err = validateLength($nama, 100, 'nama');
    if ($err) jsonError($err, 400);
    $fields[] = 'nama = ?';
    $params[] = $nama;
}

if ($role !== null && $role !== '') {
    if (!in_array($role, ['admin', 'superadmin'], true)) {
        jsonError('Peran tidak valid.', 400);
    }
    $fields[] = 'role = ?';
    $params[] = $role;
}

// Hash new password only if provided and non-empty (Requirement 8.10)
if ($password !== null && $password !== '') {
    if (strlen($password) < 8) {
        jsonError('Password minimal 8 karakter.', 400);
    }
    $fields[] = 'password = ?';
    $params[] = password_hash($password, PASSWORD_BCRYPT);
}

if (empty($fields)) {
    jsonError('Tidak ada data yang diubah.', 400);
}

$params[] = $id;
$pdo->prepare('UPDATE admin SET ' . implode(', ', $fields) . ' WHERE id_admin = ?')
    ->execute($params);

// Fetch updated record (without password)
$stmtResult = $pdo->prepare('SELECT id_admin, username, nama, role, created_at FROM admin WHERE id_admin = ?');
$stmtResult->execute([$id]);
$updated = $stmtResult->fetch();

jsonSuccess($updated, 'Admin berhasil diperbarui.');

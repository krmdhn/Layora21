<?php
// backend/api/admin/create.php
// Requirements: 8.6, 8.7, 8.8

require_once __DIR__ . '/../../middleware/auth.php';
<<<<<<< HEAD
require_once __DIR__ . '/../../.middleware/admin_only.php';
=======
require_once __DIR__ . '/../../middleware/admin_only.php';
>>>>>>> b1de245ef3cc21f2e9a784849e545437f6e889e7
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

// Validate required fields
$error = requireFields(['username', 'password', 'nama', 'role'], $data);
if ($error) {
    jsonError("Field wajib tidak boleh kosong: $error", 400);
}

$username = sanitizeInput((string) $data['username']);
$password = (string) $data['password'];
$nama     = sanitizeInput((string) $data['nama']);
$role     = sanitizeInput((string) $data['role']);

// Validate lengths (Requirement 8.6)
$err = validateLength($username, 50, 'username');
if ($err) jsonError($err, 400);

if (strlen($username) < 1) jsonError("Username wajib diisi.", 400);

if (strlen($password) < 8) {
    jsonError('Password minimal 8 karakter.', 400);
}

$err = validateLength($nama, 100, 'nama');
if ($err) jsonError($err, 400);
if (strlen($nama) < 1) jsonError("Nama wajib diisi.", 400);

// Validate role
if (!in_array($role, ['admin', 'superadmin'], true)) {
    jsonError('Peran tidak valid. Gunakan "admin" atau "superadmin".', 400);
}

$pdo = getDB();

// Check for duplicate username (Requirement 8.8)
$stmtCheck = $pdo->prepare('SELECT id_admin FROM admin WHERE username = ? LIMIT 1');
$stmtCheck->execute([$username]);
if ($stmtCheck->fetch()) {
    jsonError('Username sudah digunakan.', 409);
}

// Hash password with bcrypt (Requirement 8.6)
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

$stmt = $pdo->prepare(
    'INSERT INTO admin (username, password, nama, role) VALUES (?, ?, ?, ?)'
);
$stmt->execute([$username, $hashedPassword, $nama, $role]);
$idAdmin = (int) $pdo->lastInsertId();

jsonSuccess([
    'id_admin'   => $idAdmin,
    'username'   => $username,
    'nama'       => $nama,
    'role'       => $role,
], 'Admin berhasil ditambahkan.', 201);

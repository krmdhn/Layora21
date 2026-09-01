<?php
// backend/api/admin/delete.php
// Requirements: 8.11, 8.12, 8.13

require_once __DIR__ . '/../../../middleware/auth.php';
require_once __DIR__ . '/../../../middleware/admin_only.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../helpers/response.php';
require_once __DIR__ . '/../../../helpers/security.php';

setCorsHeaders();
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    jsonError('Method tidak diizinkan.', 405);
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    jsonError('ID tidak valid.', 400);
}

$pdo = getDB();

// Check ID exists (Requirement 8.11)
$stmtCheck = $pdo->prepare('SELECT id_admin FROM admin WHERE id_admin = ? LIMIT 1');
$stmtCheck->execute([$id]);
if (!$stmtCheck->fetch()) {
    jsonError('Admin tidak ditemukan.', 404);
}

// Prevent self-deletion (Requirement 8.13)
if ($id === (int) $_SESSION['user_id']) {
    jsonError('Akun yang sedang aktif tidak dapat dihapus.', 403);
}

$pdo->prepare('DELETE FROM admin WHERE id_admin = ?')->execute([$id]);

jsonSuccess(null, 'Admin berhasil dihapus.');

<?php
// backend/api/admin/list.php
// Requirements: 8.4, 8.5

require_once __DIR__ . '/../../../middleware/auth.php';
require_once __DIR__ . '/../../../middleware/admin_only.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../helpers/response.php';
require_once __DIR__ . '/../../../helpers/security.php';

setCorsHeaders();
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Method tidak diizinkan.', 405);
}

$pdo = getDB();

// Never return the password field (Requirement 8.5)
$stmt = $pdo->query(
    'SELECT id_admin, username, nama, role, created_at
     FROM admin
     ORDER BY created_at ASC'
);

jsonSuccess($stmt->fetchAll(), 'Berhasil');

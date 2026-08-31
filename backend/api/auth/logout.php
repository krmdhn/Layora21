<?php
// backend/api/auth/logout.php
// Requirements: 9.2

require_once __DIR__ . '/../../../helpers/security.php';
require_once __DIR__ . '/../../../middleware/auth.php';
require_once __DIR__ . '/../../../helpers/response.php';

setCorsHeaders();

// Only allow POST method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method tidak diizinkan.', 405);
}

// Destroy session
session_destroy();

jsonSuccess(null, 'Logout berhasil.');

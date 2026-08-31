<?php
// backend/api/auth/check.php
// Lightweight endpoint to verify active session and return user data.
// Requirements: 1.1, 1.7

require_once __DIR__ . '/../../../helpers/security.php';
require_once __DIR__ . '/../../../helpers/response.php';

setCorsHeaders();
session_start();

if (!isset($_SESSION['user_id'])) {
    jsonError('Sesi tidak valid atau telah berakhir.', 401);
}

jsonSuccess([
    'id'       => $_SESSION['user_id'],
    'username' => $_SESSION['username'],
    'nama'     => $_SESSION['nama'],
    'role'     => $_SESSION['role'],
], 'Sesi aktif.');

<?php
// backend/api/auth/check.php
// Lightweight endpoint to verify active session and return user data.
// Requirements: 1.1, 1.7

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');

require_once __DIR__ . '/../../helpers/security.php';
require_once __DIR__ . '/../../helpers/response.php';

setCorsHeaders();
session_start();

// Accept both GET (session check on page load) and POST (explicit check)
if (!in_array($_SERVER['REQUEST_METHOD'], array('GET', 'POST'), true)) {
    jsonError('Method tidak diizinkan.', 405);
}

if (!isset($_SESSION['user_id'])) {
    jsonError('Sesi tidak valid atau telah berakhir.', 401);
}

jsonSuccess(array(
    'id'       => $_SESSION['user_id'],
    'username' => $_SESSION['username'],
    'nama'     => $_SESSION['nama'],
    'role'     => $_SESSION['role'],
), 'Sesi aktif.');

<?php
// backend/middleware/admin_only.php
// Layora21 Logistics System — Superadmin Authorization Middleware
// Requirements: 8.3
//
// MUST be included after auth.php (which handles session_start and user_id check).

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    header('Content-Type: application/json; charset=UTF-8');
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Anda tidak memiliki akses ke modul ini.',
        'data'    => null,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

<?php
// backend/middleware/auth.php
// Layora21 Logistics System — Authentication Middleware
// Requirements: 12.1, 12.2

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json; charset=UTF-8');
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Sesi tidak valid atau telah berakhir.',
        'data'    => null,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

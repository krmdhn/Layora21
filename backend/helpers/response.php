<?php
// backend/helpers/response.php
// Layora21 Logistics System — JSON Response Helpers
// Requirements: 12.6

/**
 * Send a successful JSON response and exit.
 *
 * @param mixed  $data    Response data payload
 * @param string $message Human-readable success message
 * @param int    $code    HTTP status code (default 200)
 */
function jsonSuccess($data, string $message = 'Berhasil', int $code = 200): void {
    header('Content-Type: application/json; charset=UTF-8');
    http_response_code($code);
    echo json_encode([
        'success' => true,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Send an error JSON response and exit.
 *
 * @param string $message Human-readable error message
 * @param int    $code    HTTP status code (default 400)
 * @param mixed  $data    Optional additional error data
 */
function jsonError(string $message, int $code = 400, $data = null): void {
    header('Content-Type: application/json; charset=UTF-8');
    http_response_code($code);
    echo json_encode([
        'success' => false,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

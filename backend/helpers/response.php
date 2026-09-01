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
function jsonSuccess($data, $message = 'Berhasil', $code = 200) {
    header('Content-Type: application/json; charset=UTF-8');
    http_response_code($code);
    echo json_encode(array(
        'success' => true,
        'message' => $message,
        'data'    => $data,
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Send an error JSON response and exit.
 *
 * @param string $message Human-readable error message
 * @param int    $code    HTTP status code (default 400)
 * @param mixed  $data    Optional additional error data
 */
function jsonError($message, $code = 400, $data = null) {
    header('Content-Type: application/json; charset=UTF-8');
    http_response_code($code);
    echo json_encode(array(
        'success' => false,
        'message' => $message,
        'data'    => $data,
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

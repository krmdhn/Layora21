<?php
// backend/helpers/security.php
// Layora21 Logistics System — Security Helpers
// Requirements: 1.8, 12.7

/**
 * Set CORS headers to allow requests from the React frontend origins.
 * Also handles preflight OPTIONS requests by responding with 204 and exiting.
 */
function setCorsHeaders() {
    $allowedOrigins = array(
        'http://localhost:5173',  // Vite dev server
        'http://localhost',       // Apache production
        'http://localhost:3000',  // Alternative dev port
        'http://localhost:8888',  // XAMPP alternative port
    );

    $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';

    if (in_array($origin, $allowedOrigins, true)) {
        header("Access-Control-Allow-Origin: $origin");
    } else {
        // Fallback for same-origin requests (e.g. when served from Apache)
        header('Access-Control-Allow-Origin: http://localhost:5173');
    }

    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Accept');

    // Handle preflight request
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

/**
 * Sanitize a user-provided string input.
 * PDO prepared statements handle SQL injection prevention,
 * so this only trims whitespace.
 *
 * @param string $input Raw input string
 * @return string       Trimmed string
 */
function sanitizeInput($input) {
    return trim($input);
}

/**
 * Check login rate limit using PHP session.
 * Blocks login attempts after 3 failures within a session for 15 minutes.
 * Must be called after session_start().
 *
 * Requirements: 1.8
 */
function checkLoginRateLimit() {
    $now = time();

    // Check if currently locked out
    if (isset($_SESSION['login_lockout_until']) && $_SESSION['login_lockout_until'] !== null) {
        if ($now < $_SESSION['login_lockout_until']) {
            $remainingSeconds = $_SESSION['login_lockout_until'] - $now;
            header('Content-Type: application/json; charset=UTF-8');
            http_response_code(429);
            echo json_encode(array(
                'success' => false,
                'message' => 'Terlalu banyak percobaan login. Coba lagi nanti.',
                'data'    => array('retry_after_seconds' => $remainingSeconds),
            ), JSON_UNESCAPED_UNICODE);
            exit;
        } else {
            // Lockout period has expired, reset
            $_SESSION['login_attempts']      = 0;
            $_SESSION['login_lockout_until'] = null;
        }
    }
}

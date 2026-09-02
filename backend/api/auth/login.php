<?php
// backend/api/auth/login.php
// Requirements: 1.2, 1.3, 1.4, 1.6, 1.8, 1.9

<<<<<<< HEAD
=======
// Suppress PHP errors from leaking into JSON output
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');

>>>>>>> b1de245ef3cc21f2e9a784849e545437f6e889e7
require_once __DIR__ . '/../../helpers/security.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/validation.php';

setCorsHeaders();

// Session lifetime must be configured before session_start() to avoid warnings
// that would corrupt the JSON response.
ini_set('session.gc_maxlifetime', 8 * 3600);

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method tidak diizinkan.', 405);
}

$rawInput = file_get_contents('php://input');
$decoded  = json_decode($rawInput, true);
$data     = is_array($decoded) ? $decoded : array();

// Validate required fields
$error = requireFields(array('username', 'password'), $data);
if ($error) {
    jsonError("Username dan password wajib diisi.", 400);
}

$username = sanitizeInput((string)$data['username']);
$password = (string)$data['password'];

// Validate lengths
$lenError = validateLength($username, 100, 'username');
if ($lenError) jsonError($lenError, 400);

$lenError = validateLength($password, 255, 'password');
if ($lenError) jsonError($lenError, 400);

// Check rate limit (must be after session_start)
checkLoginRateLimit();

// Query database
$pdo = getDB();
$stmt = $pdo->prepare('SELECT id_admin, username, password, nama, role FROM admin WHERE username = ? LIMIT 1');
$stmt->execute(array($username));
$admin = $stmt->fetch();

if (!$admin || !password_verify($password, $admin['password'])) {
    // Increment failed attempts
    $_SESSION['login_attempts'] = (isset($_SESSION['login_attempts']) ? $_SESSION['login_attempts'] : 0) + 1;

    if ($_SESSION['login_attempts'] >= 3) {
        $_SESSION['login_lockout_until'] = time() + (15 * 60); // 15 minutes
        jsonError('Terlalu banyak percobaan login. Coba lagi nanti.', 429);
    }

    jsonError('Username atau password salah.', 401);
}

// Success: reset rate limit, set session
$_SESSION['login_attempts']      = 0;
$_SESSION['login_lockout_until'] = null;
$_SESSION['user_id']             = $admin['id_admin'];
$_SESSION['username']            = $admin['username'];
$_SESSION['nama']                = $admin['nama'];
$_SESSION['role']                = $admin['role'];

<<<<<<< HEAD
jsonSuccess([
=======
// Set session lifetime to 8 hours
ini_set('session.gc_maxlifetime', 8 * 3600);

jsonSuccess(array(
>>>>>>> b1de245ef3cc21f2e9a784849e545437f6e889e7
    'id_admin' => $admin['id_admin'],
    'username' => $admin['username'],
    'nama'     => $admin['nama'],
    'role'     => $admin['role'],
), 'Login berhasil.', 200);
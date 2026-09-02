<?php
// backend/config/database.php
// Layora21 Logistics System — Database Connection
// Requirements: 12.5

function getDB() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $host    = 'localhost';
    $dbname  = 'layora21';
    $user    = 'root';
    $pass    = '';
    $charset = 'utf8mb4';

    $dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

    $options = array(
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    );

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        // Return JSON error instead of fatal 500
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code(503);
        echo json_encode(array(
            'success' => false,
            'message' => 'Koneksi database gagal. Pastikan MySQL berjalan.',
            'data'    => null,
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    return $pdo;
}

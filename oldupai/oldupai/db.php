<?php
// db.php — MySQL database connection helper
// Used by api.php to store and read submissions from all researchers.

function getDB() {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $host    = '127.0.0.1';
    $db      = 'oldupai';
    $user    = 'root';
    $pass    = '';           // XAMPP default: empty. Change if you set a MySQL password.
    $charset = 'utf8mb4';

    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'    => false,
            'error' => 'DB connection failed: ' . $e->getMessage()
        ]);
        exit;
    }
    return $pdo;
}
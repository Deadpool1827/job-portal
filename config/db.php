<?php
// ============================================
// Database Connection (PDO)
// ============================================

$DB_HOST = 'localhost';
$DB_NAME = 'job_portal';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // real prepared statements -> SQL injection protection
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

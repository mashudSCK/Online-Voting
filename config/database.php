<?php
/**
 * Database Configuration
 * SKSU Online Voting System
 */

// Database connection parameters
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'sksu_voting_system');

// Create database connection
function getDBConnection() {
    try {
        $portPart = DB_PORT !== '' ? ';port=' . DB_PORT : '';
        $conn = new PDO(
            "mysql:host=" . DB_HOST . $portPart . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        return $conn;
    } catch (PDOException $e) {
        die('Database connection failed.');
    }
}

// Get connection instance
$conn = getDBConnection();


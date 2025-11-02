<?php
/**
 * Centralized Database Configuration
 * 
 * This file contains all database connection settings for the OEVS application.
 * Update these credentials as needed for different environments.
 */

// Database Configuration (Localhost - XAMPP)
define('DB_HOST', 'localhost');
define('DB_NAME', 'oevs_db'); // Updated database name
define('DB_USER', 'root');
define('DB_PASS', ''); // No password for root in XAMPP

// PDO Connection Options
define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
]);

/**
 * Get PDO Database Connection
 * 
 * @return PDO Database connection object
 * @throws PDOException If connection fails
 */
function getPDOConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, DB_OPTIONS);
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            http_response_code(500);
            die('Database connection failed. Please try again later.');
        }
    }
    
    return $pdo;
}

/**
 * Get MySQLi Database Connection
 * 
 * @return mysqli Database connection object
 * @throws Exception If connection fails
 */
function getMySQLiConnection() {
    static $conn = null;
    
    if ($conn === null) {
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if (!$conn) {
            error_log("MySQLi connection failed: " . mysqli_connect_error());
            http_response_code(500);
            die('Database connection failed. Please try again later.');
        }
        
        // Set charset
        mysqli_set_charset($conn, "utf8mb4");
    }
    
    return $conn;
}

/**
 * Test Database Connection
 * 
 * @return bool True if connection successful, false otherwise
 */
function testDatabaseConnection() {
    try {
        $pdo = getPDOConnection();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Auto-create PDO connection for backward compatibility
try {
    $pdo = getPDOConnection();
} catch (Exception $e) {
    // Connection will be created when needed
}

// Auto-create MySQLi connection for backward compatibility  
try {
    $conn = getMySQLiConnection();
} catch (Exception $e) {
    // Connection will be created when needed
}
?>

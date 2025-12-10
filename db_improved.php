<?php
/**
 * Improved Database Connection with Error Handling
 * This is a backup/improved version of db.php
 */

// Database configuration
$host = "localhost";
$user = "root";
$password = "";
$dbname = "invoice";

// Create connection with error reporting
$conn = new mysqli($host, $user, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    // Log error to file
    error_log("Database connection failed: " . $conn->connect_error);
    
    // Show user-friendly error (in production, don't show detailed errors)
    die("Connection failed: Unable to connect to database. Please contact administrator.");
}

// Set charset to utf8mb4 for proper character support
$conn->set_charset("utf8mb4");

// Set timezone
$conn->query("SET time_zone = '+00:00'");

// Enable error reporting for development (disable in production)
if (defined('DEBUG_MODE') && DEBUG_MODE) {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
}

?>

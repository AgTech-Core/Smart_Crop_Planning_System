<?php
// Load Config
require_once __DIR__ . '/../config.php';

// Database connection using config.php constants
$host     = defined('DB_HOST') ? DB_HOST : "localhost";
$dbname   = defined('DB_NAME') ? DB_NAME : "smartcrop_db";
$username = defined('DB_USER') ? DB_USER : "root";
$password = defined('DB_PASS') ? DB_PASS : "";

// Suppress mysqli from throwing uncaught exceptions on connection failure
mysqli_report(MYSQLI_REPORT_OFF);

// Attempt connection
$conn = @mysqli_connect($host, $username, $password, $dbname);

// Handle connection failure silently
if (!$conn) {
    exit();
}
?>
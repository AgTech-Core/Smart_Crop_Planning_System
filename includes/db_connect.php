<?php
// Database connection

$host = "localhost";
$dbname = "smartcrop_db";
$username = "root";
$password = "";

// Create connection
$conn = mysqli_connect($host, $username, $password, $dbname);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
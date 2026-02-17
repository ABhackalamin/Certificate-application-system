<?php
date_default_timezone_set('Asia/Dhaka');

$host = "localhost";
$username = "root";
$password = "";
$database = "certificate_application";

// 1. Connect to MySQL server
$conn = new mysqli($host, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// 2. Create database if not exists
$sqlCreateDB = "CREATE DATABASE IF NOT EXISTS `$database`";
if (!$conn->query($sqlCreateDB)) {
    die("Database creation failed: " . $conn->error);
}

// 3. Select the database
if (!$conn->select_db($database)) {
    die("Database selection failed: " . $conn->error);
}
?>

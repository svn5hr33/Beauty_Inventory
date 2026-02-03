<?php
// Database connection settings
$host = "localhost";
$db   = "glamour_beauty_db"; #np03cs4a240390
$user = "root";
$pass = ""; #GlBWz08bLH

// Connect to MySQL using PDO
try {
    $conn = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed");
}
?>
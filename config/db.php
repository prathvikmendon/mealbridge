<?php
// config/db.php
// This file just opens one connection to MySQL that every other PHP file reuses.

$host = "localhost";
$dbUser = "root";   // default XAMPP MySQL username
$dbPass = "";       // default XAMPP MySQL password (empty)
$dbName = "mealbridge";

$conn = new mysqli($host, $dbUser, $dbPass, $dbName);

if ($conn->connect_error) {
    // Stop everything and show the error as JSON so the frontend can read it
    header('Content-Type: application/json');
    die(json_encode(["success" => false, "message" => "Database connection failed: " . $conn->connect_error]));
}
?>

<?php
session_start();
require "config/db.php";
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if (!$email || !$password) {
    echo json_encode(["success" => false, "message" => "Please enter email and password."]);
    exit;
}

$stmt = $conn->prepare("SELECT id, user_type, name, password, email FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Enter valid credentials. Please try again."]);
    exit;
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user['password'])) {
    echo json_encode(["success" => false, "message" => "Enter valid credentials. Please try again."]);
    exit;
}

$_SESSION['user_id']   = $user['id'];
$_SESSION['user_type'] = $user['user_type'];
$_SESSION['name']      = $user['name'];
$_SESSION['email']     = $user['email'];

session_write_close();

if ($user['email'] === 'admin@gmail.com') {
    $redirect = 'admin/dashboard.php';
} elseif ($user['user_type'] === 'donor') {
    $redirect = 'donor/dashboard.php';
} else {
    $redirect = 'orphanage/dashboard.php';
}

echo json_encode(["success" => true, "message" => "Login successful!", "redirect" => $redirect]);

$stmt->close();
$conn->close();
?>
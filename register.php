<?php
// register.php
// Receives form data from register.html via fetch(), inserts a new user.

require "config/db.php";
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

$userType = trim($data['userType'] ?? '');
$name     = trim($data['name'] ?? '');
$phone    = trim($data['phone'] ?? '');
$email    = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$confirm  = $data['confirmPassword'] ?? '';

// Basic server-side checks (the HTML page already checks these too,
// but never trust the browser alone)
if (!$userType || !$name || !$phone || !$email || !$password || !$confirm) {
    echo json_encode(["success" => false, "message" => "Please fill all fields."]);
    exit;
}

if (!preg_match('/^[0-9]{10}$/', $phone)) {
    echo json_encode(["success" => false, "message" => "Phone number must be exactly 10 digits."]);
    exit;
}

if ($password !== $confirm) {
    echo json_encode(["success" => false, "message" => "Passwords do not match."]);
    exit;
}

// Check if email already registered
$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "This email is already registered."]);
    exit;
}
$check->close();

// Hash the password before storing (never store plain text passwords)
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("INSERT INTO users (user_type, name, phone, email, password) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $userType, $name, $phone, $email, $hashedPassword);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Registration successful!"]);
} else {
    echo json_encode(["success" => false, "message" => "Something went wrong: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>

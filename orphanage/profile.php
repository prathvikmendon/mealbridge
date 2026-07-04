<?php
session_start();
require "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'orphanage') {
    header("Location: ../login.html");
    exit;
}

$userId = $_SESSION['user_id'];
$message = "";
$error = "";

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $name  = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (!$name || !$phone) {
        $error = "Please fill all fields.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Phone number must be exactly 10 digits.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
        $stmt->bind_param("ssi", $name, $phone, $userId);
        $stmt->execute();
        $stmt->close();
        $_SESSION['name'] = $name;
        $message = "✅ Profile updated successfully!";
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $currentPass = $_POST['current_password'] ?? '';
    $newPass     = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!password_verify($currentPass, $result['password'])) {
        $error = "Current password is incorrect.";
    } elseif (strlen($newPass) < 6) {
        $error = "New password must be at least 6 characters.";
    } elseif ($newPass !== $confirmPass) {
        $error = "New passwords do not match.";
    } else {
        $hashed = password_hash($newPass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed, $userId);
        $stmt->execute();
        $stmt->close();
        $message = "✅ Password changed successfully!";
    }
}

// Fetch current user details
$stmt = $conn->prepare("SELECT name, phone, email, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<title>My Profile - MealBridge</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
  body { background:#f5f7fa; color:#000; line-height:1.6; }
  header { background:linear-gradient(90deg,#0056b3,#0093c4); color:#fff; padding:15px 0; }
  .navbar { display:flex; justify-content:space-between; align-items:center; max-width:1100px; margin:0 auto; padding:0 20px; }
  .navbar span { margin-right:10px; font-weight:600; }
  .navbar a { color:#fff; font-weight:600; text-decoration:none; background:rgba(255,255,255,0.2); padding:6px 14px; border-radius:20px; margin-left:10px; }
  main { max-width:600px; margin:40px auto; padding:0 20px; }
  .card { background:#fff; padding:25px 30px; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.08); margin-bottom:30px; }
  h2 { color:#0056b3; margin-bottom:15px; font-size:20px; }
  label { font-weight:600; display:block; margin-top:12px; color:#333; }
  input { width:100%; padding:10px; margin-top:5px; border:1px solid #ccc; border-radius:6px; font-size:14px; }
  input:focus { border-color:#0056b3; outline:none; }
  input[readonly] { background:#f0f0f0; color:#666; }
  .btn { margin-top:15px; width:100%; padding:12px; background:linear-gradient(90deg,#0056b3,#0093c4); color:#fff; border:none; border-radius:30px; font-weight:600; cursor:pointer; font-size:15px; }
  .btn:hover { background:#003f8a; }
  .msg { padding:10px 14px; border-radius:8px; margin-bottom:15px; font-weight:600; background:#e6f4ea; color:#077f17; }
  .err { padding:10px 14px; border-radius:8px; margin-bottom:15px; font-weight:600; background:#fdecea; color:#c0392b; }
  .info-row { display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #eee; font-size:14px; }
  .info-row span:first-child { font-weight:600; color:#333; }
  .info-row span:last-child { color:#555; }
</style>
</head>
<body>

<header>
  <div class="navbar">
    <h1>🍽️ MealBridge — Orphanage Panel</h1>
    <nav>
      <span>Hi, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
      <a href="dashboard.php">Dashboard</a>
      <a href="../logout.php">Logout</a>
    </nav>
  </div>
</header>

<main>

  <?php if ($message): ?><div class="msg"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

  <!-- PROFILE INFO -->
  <div class="card">
    <h2>👤 My Profile</h2>
    <div class="info-row"><span>Email</span><span><?php echo htmlspecialchars($user['email']); ?></span></div>
    <div class="info-row"><span>Member Since</span><span><?php echo htmlspecialchars($user['created_at']); ?></span></div>
  </div>

  <!-- EDIT PROFILE -->
  <div class="card">
    <h2>✏️ Edit Profile</h2>
    <form method="POST">
      <input type="hidden" name="action" value="update_profile">
      <label>Full Name</label>
      <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
      <label>Phone Number</label>
      <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" maxlength="10" required>
      <label>Email (cannot be changed)</label>
      <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
      <button type="submit" class="btn">Save Changes</button>
    </form>
  </div>

  <!-- CHANGE PASSWORD -->
  <div class="card">
    <h2>🔒 Change Password</h2>
    <form method="POST">
      <input type="hidden" name="action" value="change_password">
      <label>Current Password</label>
      <input type="password" name="current_password" required>
      <label>New Password</label>
      <input type="password" name="new_password" required>
      <label>Confirm New Password</label>
      <input type="password" name="confirm_password" required>
      <button type="submit" class="btn">Change Password</button>
    </form>
  </div>

</main>
</body>
</html>
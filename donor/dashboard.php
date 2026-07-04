<?php
session_start();
require "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'donor') {
    header("Location: ../login.html");
    exit;
}

$donorId = $_SESSION['user_id'];
$message = "";

// Handle posting a new donation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'post_donation') {
    $foodItem = trim($_POST['food_item'] ?? '');
    $quantity  = trim($_POST['quantity'] ?? '');
    $location  = trim($_POST['location'] ?? '');

    if ($foodItem && $quantity && $location) {
        $stmt = $conn->prepare("INSERT INTO donations (donor_id, food_item, quantity, location) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $donorId, $foodItem, $quantity, $location);
        $stmt->execute();
        $stmt->close();
        $message = "✅ Donation posted successfully!";
    } else {
        $message = "⚠️ Please fill all fields.";
    }
}

// Handle Accept button click (Requested → Out for Delivery)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'accept') {
    $donationId = (int) $_POST['donation_id'];
    $stmt = $conn->prepare("UPDATE donations SET status = 'Out for Delivery' WHERE id = ? AND donor_id = ?");
    $stmt->bind_param("ii", $donationId, $donorId);
    $stmt->execute();
    $stmt->close();
    $message = "✅ Accepted! Marked as Out for Delivery.";
}

// Handle Delete button click (only Available donations can be deleted)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $donationId = (int) $_POST['donation_id'];
    $stmt = $conn->prepare("DELETE FROM donations WHERE id = ? AND donor_id = ? AND status = 'Available'");
    $stmt->bind_param("ii", $donationId, $donorId);
    $stmt->execute();
    $stmt->close();
    $message = "🗑️ Donation deleted successfully.";
}

// Active donations
$activeResult = $conn->prepare("
    SELECT d.id, d.food_item, d.quantity, d.location, d.status, d.posted_at,
           u.name AS orphanage_name
    FROM donations d
    LEFT JOIN requests r ON r.donation_id = d.id
    LEFT JOIN users u ON u.id = r.orphanage_id
    WHERE d.donor_id = ?
      AND d.status IN ('Available', 'Requested', 'Out for Delivery')
    ORDER BY d.posted_at DESC
");
$activeResult->bind_param("i", $donorId);
$activeResult->execute();
$activeDonations = $activeResult->get_result();

// Completed donations history
$historyResult = $conn->prepare("
    SELECT d.id, d.food_item, d.quantity, d.location, d.posted_at,
           u.name AS orphanage_name
    FROM donations d
    LEFT JOIN requests r ON r.donation_id = d.id
    LEFT JOIN users u ON u.id = r.orphanage_id
    WHERE d.donor_id = ?
      AND d.status = 'Completed'
    ORDER BY d.posted_at DESC
");
$historyResult->bind_param("i", $donorId);
$historyResult->execute();
$historyDonations = $historyResult->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<title>Donor Dashboard - MealBridge</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
  body { background:#f5f7fa; color:#000; line-height:1.6; }
  header { background:linear-gradient(90deg,#0056b3,#0093c4); color:#fff; padding:15px 0; }
  .navbar { display:flex; justify-content:space-between; align-items:center; max-width:1100px; margin:0 auto; padding:0 20px; }
  .navbar span { margin-right:10px; font-weight:600; }
  .navbar a { color:#fff; font-weight:600; text-decoration:none; background:rgba(255,255,255,0.2); padding:6px 14px; border-radius:20px; }
  main { max-width:1000px; margin:40px auto; padding:0 20px; }
  .card { background:#fff; padding:25px 30px; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.08); margin-bottom:30px; }
  h2 { color:#0056b3; margin-bottom:15px; font-size:20px; }
  label { font-weight:600; display:block; margin-top:12px; color:#333; }
  input { width:100%; padding:10px; margin-top:5px; border:1px solid #ccc; border-radius:6px; font-size:14px; }
  .post-btn { margin-top:15px; width:100%; padding:12px; background:linear-gradient(90deg,#0056b3,#0093c4); color:#fff; border:none; border-radius:30px; font-weight:600; cursor:pointer; font-size:15px; }
  table { width:100%; border-collapse:collapse; margin-top:10px; }
  th, td { padding:11px 10px; border-bottom:1px solid #eee; text-align:center; font-size:13px; }
  th { background:#0056b3; color:#fff; }
  tr:hover { background:#f1f7ff; }
  .msg { padding:10px 14px; border-radius:8px; margin-bottom:15px; font-weight:600; background:#e6f4ea; color:#077f17; }
  .badge { padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; color:#fff; display:inline-block; }
  .Available { background:#0093c4; }
  .Requested { background:#e69500; }
  .OutforDelivery { background:#7b2cbf; }
  .Completed { background:#077f17; }
  .btn { padding:7px 16px; border:none; border-radius:20px; font-weight:600; cursor:pointer; font-size:13px; color:#fff; }
  .btn-accept { background:#e69500; }
  .btn-accept:hover { background:#b87200; }
  .btn-delete { background:#dc3545; }
  .btn-delete:hover { background:#a71d2a; }
  .history-note { color:#555; font-size:13px; margin-bottom:8px; }
  .no-data { color:#888; font-style:italic; }
</style>
</head>
<body>

<header>
  <div class="navbar">
    <h1>🍽️ MealBridge — Donor Panel</h1>
    <nav>
      <span>Hi, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
      <a href="profile.php">My Profile</a>
      <a href="../logout.php">Logout</a>
    </nav>
  </div>
</header>

<main>

  <div class="card">
    <h2>📦 Post Surplus Food</h2>
    <?php if ($message): ?><div class="msg"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <form method="POST">
      <input type="hidden" name="action" value="post_donation">
      <label>Food Item</label>
      <input type="text" name="food_item" placeholder="e.g. Rice & Curry" required>
      <label>Quantity</label>
      <input type="text" name="quantity" placeholder="e.g. 50 Servings" required>
      <label>Location / Pickup Address</label>
      <input type="text" name="location" placeholder="e.g. Carstreet, Mangalore" required>
      <button type="submit" class="post-btn">Post Donation</button>
    </form>
  </div>

  <div class="card">
    <h2>📋 Active Donations</h2>
    <table>
      <thead>
        <tr>
          <th>Food Item</th>
          <th>Qty</th>
          <th>Location</th>
          <th>Requested By</th>
          <th>Status</th>
          <th>Posted</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $hasActive = false;
        while ($row = $activeDonations->fetch_assoc()):
            $hasActive = true;
            $statusClass = str_replace(' ', '', $row['status']);
        ?>
        <tr>
          <td><?php echo htmlspecialchars($row['food_item']); ?></td>
          <td><?php echo htmlspecialchars($row['quantity']); ?></td>
          <td><?php echo htmlspecialchars($row['location']); ?></td>
          <td><?php echo $row['orphanage_name'] ? htmlspecialchars($row['orphanage_name']) : '<span style="color:#aaa">—</span>'; ?></td>
          <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
          <td><?php echo htmlspecialchars($row['posted_at']); ?></td>
          <td>
            <?php if ($row['status'] === 'Requested'): ?>
              <form method="POST">
                <input type="hidden" name="action" value="accept">
                <input type="hidden" name="donation_id" value="<?php echo $row['id']; ?>">
                <button type="submit" class="btn btn-accept">✅ Accept & Deliver</button>
              </form>
            <?php elseif ($row['status'] === 'Available'): ?>
              <form method="POST" onsubmit="return confirm('Are you sure you want to delete this donation?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="donation_id" value="<?php echo $row['id']; ?>">
                <button type="submit" class="btn btn-delete">🗑️ Delete</button>
              </form>
            <?php else: ?>
              <span style="color:#aaa;">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
        <?php if (!$hasActive): ?>
          <tr><td colspan="7" class="no-data">No active donations right now. Post one above!</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h2>🏆 Completed Donations (History)</h2>
    <p class="history-note">These donations have been successfully received by the orphanage.</p>
    <table>
      <thead>
        <tr>
          <th>Food Item</th>
          <th>Qty</th>
          <th>Location</th>
          <th>Received By</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $hasHistory = false;
        while ($row = $historyDonations->fetch_assoc()):
            $hasHistory = true;
        ?>
        <tr>
          <td><?php echo htmlspecialchars($row['food_item']); ?></td>
          <td><?php echo htmlspecialchars($row['quantity']); ?></td>
          <td><?php echo htmlspecialchars($row['location']); ?></td>
          <td><?php echo $row['orphanage_name'] ? htmlspecialchars($row['orphanage_name']) : '—'; ?></td>
          <td><?php echo htmlspecialchars($row['posted_at']); ?></td>
        </tr>
        <?php endwhile; ?>
        <?php if (!$hasHistory): ?>
          <tr><td colspan="5" class="no-data">No completed donations yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

</main>
</body>
</html>
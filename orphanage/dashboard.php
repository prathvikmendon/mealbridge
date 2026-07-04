<?php
session_start();
require "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'orphanage') {
    header("Location: ../login.html");
    exit;
}

$orphanageId = $_SESSION['user_id'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request') {
    $donationId = (int) $_POST['donation_id'];
    $stmt = $conn->prepare("INSERT INTO requests (donation_id, orphanage_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $donationId, $orphanageId);
    $stmt->execute();
    $stmt->close();
    $stmt = $conn->prepare("UPDATE donations SET status = 'Requested' WHERE id = ?");
    $stmt->bind_param("i", $donationId);
    $stmt->execute();
    $stmt->close();
    $message = "✅ Request sent! Waiting for the donor to accept.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'received') {
    $donationId = (int) $_POST['donation_id'];
    $stmt = $conn->prepare("UPDATE donations SET status = 'Completed' WHERE id = ?");
    $stmt->bind_param("i", $donationId);
    $stmt->execute();
    $stmt->close();
    $message = "🎉 Thank you! Donation marked as Received.";
}

$availableResult = $conn->query("
    SELECT d.id, d.food_item, d.quantity, d.location, d.posted_at, u.name AS donor_name
    FROM donations d
    JOIN users u ON u.id = d.donor_id
    WHERE d.status = 'Available'
    ORDER BY d.posted_at DESC
");

$requestedResult = $conn->prepare("
    SELECT d.id, d.food_item, d.quantity, d.location, d.status, d.posted_at, u.name AS donor_name
    FROM donations d
    JOIN requests r ON r.donation_id = d.id
    JOIN users u ON u.id = d.donor_id
    WHERE r.orphanage_id = ?
      AND d.status = 'Requested'
    ORDER BY d.posted_at DESC
");
$requestedResult->bind_param("i", $orphanageId);
$requestedResult->execute();
$requestedDonations = $requestedResult->get_result();

$deliveryResult = $conn->prepare("
    SELECT d.id, d.food_item, d.quantity, d.location, d.posted_at, u.name AS donor_name
    FROM donations d
    JOIN requests r ON r.donation_id = d.id
    JOIN users u ON u.id = d.donor_id
    WHERE r.orphanage_id = ?
      AND d.status = 'Out for Delivery'
    ORDER BY d.posted_at DESC
");
$deliveryResult->bind_param("i", $orphanageId);
$deliveryResult->execute();
$deliveryDonations = $deliveryResult->get_result();

$historyResult = $conn->prepare("
    SELECT d.food_item, d.quantity, d.location, d.posted_at, u.name AS donor_name
    FROM donations d
    JOIN requests r ON r.donation_id = d.id
    JOIN users u ON u.id = d.donor_id
    WHERE r.orphanage_id = ?
      AND d.status = 'Completed'
    ORDER BY d.posted_at DESC
");
$historyResult->bind_param("i", $orphanageId);
$historyResult->execute();
$historyDonations = $historyResult->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<title>Orphanage Dashboard - MealBridge</title>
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
  table { width:100%; border-collapse:collapse; margin-top:10px; }
  th, td { padding:11px 10px; border-bottom:1px solid #eee; text-align:center; font-size:13px; }
  th { background:#0056b3; color:#fff; }
  tr:hover { background:#f1f7ff; }
  .msg { padding:10px 14px; border-radius:8px; margin-bottom:15px; font-weight:600; background:#e6f4ea; color:#077f17; }
  .btn { padding:7px 16px; border:none; border-radius:20px; font-weight:600; cursor:pointer; font-size:13px; color:#fff; }
  .btn-request { background:#0056b3; }
  .btn-request:hover { background:#003f8a; }
  .btn-received { background:#077f17; }
  .btn-received:hover { background:#055c12; }
  .badge { padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; color:#fff; display:inline-block; }
  .Requested { background:#e69500; }
  .OutforDelivery { background:#7b2cbf; }
  .section-note { color:#555; font-size:13px; margin-bottom:8px; }
  .no-data { color:#888; font-style:italic; }
  .delivery-highlight { background:#f3e8ff !important; }
</style>
</head>
<body>

<header>
  <div class="navbar">
    <h1>🍽️ MealBridge — Orphanage Panel</h1>
    <nav>
      <span>Hi, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
      <a href="profile.php">My Profile</a>
      <a href="../logout.php">Logout</a>
    </nav>
  </div>
</header>

<main>

  <?php if ($message): ?>
    <div class="msg"><?php echo htmlspecialchars($message); ?></div>
  <?php endif; ?>

  <?php if ($deliveryDonations->num_rows > 0): ?>
  <div class="card" style="border:2px solid #7b2cbf;">
    <h2>🚚 Out for Delivery — Mark as Received</h2>
    <p class="section-note">The donor has accepted and is delivering these to you. Click Mark as Received once you have the food.</p>
    <table>
      <thead>
        <tr><th>Food Item</th><th>Qty</th><th>Location</th><th>Donor</th><th>Date</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php while ($row = $deliveryDonations->fetch_assoc()): ?>
        <tr class="delivery-highlight">
          <td><?php echo htmlspecialchars($row['food_item']); ?></td>
          <td><?php echo htmlspecialchars($row['quantity']); ?></td>
          <td><?php echo htmlspecialchars($row['location']); ?></td>
          <td><?php echo htmlspecialchars($row['donor_name']); ?></td>
          <td><?php echo htmlspecialchars($row['posted_at']); ?></td>
          <td>
            <form method="POST">
              <input type="hidden" name="action" value="received">
              <input type="hidden" name="donation_id" value="<?php echo $row['id']; ?>">
              <button type="submit" class="btn btn-received">✅ Mark as Received</button>
            </form>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <div class="card">
    <h2>🍱 Available Donations</h2>
    <p class="section-note">Browse and request food available from donors near you.</p>
    <table>
      <thead>
        <tr><th>Food Item</th><th>Qty</th><th>Location</th><th>Donor</th><th>Posted</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php
        $hasAvailable = false;
        while ($row = $availableResult->fetch_assoc()):
            $hasAvailable = true;
        ?>
        <tr>
          <td><?php echo htmlspecialchars($row['food_item']); ?></td>
          <td><?php echo htmlspecialchars($row['quantity']); ?></td>
          <td><?php echo htmlspecialchars($row['location']); ?></td>
          <td><?php echo htmlspecialchars($row['donor_name']); ?></td>
          <td><?php echo htmlspecialchars($row['posted_at']); ?></td>
          <td>
            <form method="POST">
              <input type="hidden" name="action" value="request">
              <input type="hidden" name="donation_id" value="<?php echo $row['id']; ?>">
              <button type="submit" class="btn btn-request">🙏 Request</button>
            </form>
          </td>
        </tr>
        <?php endwhile; ?>
        <?php if (!$hasAvailable): ?>
          <tr><td colspan="6" class="no-data">No available donations right now. Check back soon!</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h2>⏳ Waiting for Donor Acceptance</h2>
    <p class="section-note">You have requested these donations. Waiting for the donor to accept.</p>
    <table>
      <thead>
        <tr><th>Food Item</th><th>Qty</th><th>Location</th><th>Donor</th><th>Status</th><th>Requested On</th></tr>
      </thead>
      <tbody>
        <?php
        $hasRequested = false;
        while ($row = $requestedDonations->fetch_assoc()):
            $hasRequested = true;
        ?>
        <tr>
          <td><?php echo htmlspecialchars($row['food_item']); ?></td>
          <td><?php echo htmlspecialchars($row['quantity']); ?></td>
          <td><?php echo htmlspecialchars($row['location']); ?></td>
          <td><?php echo htmlspecialchars($row['donor_name']); ?></td>
          <td><span class="badge Requested">Requested</span></td>
          <td><?php echo htmlspecialchars($row['posted_at']); ?></td>
        </tr>
        <?php endwhile; ?>
        <?php if (!$hasRequested): ?>
          <tr><td colspan="6" class="no-data">No pending requests.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h2>🏆 Received Donations (History)</h2>
    <p class="section-note">All donations your orphanage has successfully received.</p>
    <table>
      <thead>
        <tr><th>Food Item</th><th>Qty</th><th>Location</th><th>Donor</th><th>Date</th></tr>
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
          <td><?php echo htmlspecialchars($row['donor_name']); ?></td>
          <td><?php echo htmlspecialchars($row['posted_at']); ?></td>
        </tr>
        <?php endwhile; ?>
        <?php if (!$hasHistory): ?>
          <tr><td colspan="5" class="no-data">No received donations yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

</main>
</body>
</html>
<?php
session_start();
require "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['email'] !== 'admin@gmail.com') {
    header("Location: ../login.html");
    exit;
}

$usersResult   = $conn->query("SELECT id, user_type, name, phone, email, created_at FROM users ORDER BY created_at DESC");
$donationsResult = $conn->query("SELECT d.id, d.food_item, d.quantity, d.location, d.status, d.posted_at, u.name AS donor_name FROM donations d JOIN users u ON u.id = d.donor_id ORDER BY d.posted_at DESC");
$requestsResult  = $conn->query("SELECT r.id, d.food_item, d.quantity, d.location, d.status, u.name AS orphanage_name, r.requested_at FROM requests r JOIN donations d ON d.id = r.donation_id JOIN users u ON u.id = r.orphanage_id ORDER BY r.requested_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<title>Admin Dashboard - MealBridge</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
  body { background:#f5f7fa; color:#000; line-height:1.6; }
  header { background:linear-gradient(90deg,#0056b3,#0093c4); color:#fff; padding:15px 0; }
  .navbar { display:flex; justify-content:space-between; align-items:center; max-width:1200px; margin:0 auto; padding:0 20px; }
  .navbar a { color:#fff; font-weight:600; text-decoration:none; background:rgba(255,255,255,0.2); padding:6px 14px; border-radius:20px; }
  main { max-width:1100px; margin:40px auto; padding:0 20px; }
  .stats { display:flex; gap:20px; margin-bottom:30px; flex-wrap:wrap; }
  .stat-box { background:#fff; padding:20px 30px; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.08); flex:1; min-width:150px; text-align:center; }
  .stat-box h3 { font-size:2rem; color:#0056b3; }
  .stat-box p { color:#555; font-size:14px; }
  .card { background:#fff; padding:25px 30px; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.08); margin-bottom:30px; }
  h2 { color:#0056b3; margin-bottom:15px; font-size:20px; }
  table { width:100%; border-collapse:collapse; margin-top:10px; }
  th, td { padding:11px 10px; border-bottom:1px solid #eee; text-align:center; font-size:13px; }
  th { background:#0056b3; color:#fff; }
  tr:hover { background:#f1f7ff; }
  .badge { padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; color:#fff; display:inline-block; }
  .Available { background:#0093c4; }
  .Requested { background:#e69500; }
  .OutforDelivery { background:#7b2cbf; }
  .Completed { background:#077f17; }
  .donor { background:#0056b3; }
  .orphanage { background:#077f17; }
</style>
</head>
<body>

<header>
  <div class="navbar">
    <h1>🍽️ MealBridge — Admin Panel</h1>
    <nav>
      <span style="margin-right:10px; font-weight:600;">Hi, Admin</span>
      <a href="../logout.php">Logout</a>
    </nav>
  </div>
</header>

<main>

  <?php
  $totalUsers     = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'];
  $totalDonations = $conn->query("SELECT COUNT(*) AS c FROM donations")->fetch_assoc()['c'];
  $totalRequests  = $conn->query("SELECT COUNT(*) AS c FROM requests")->fetch_assoc()['c'];
  $totalCompleted = $conn->query("SELECT COUNT(*) AS c FROM donations WHERE status='Completed'")->fetch_assoc()['c'];
  ?>

  <!-- STATS ROW -->
  <div class="stats">
    <div class="stat-box"><h3><?php echo $totalUsers; ?></h3><p>Total Users</p></div>
    <div class="stat-box"><h3><?php echo $totalDonations; ?></h3><p>Total Donations</p></div>
    <div class="stat-box"><h3><?php echo $totalRequests; ?></h3><p>Total Requests</p></div>
    <div class="stat-box"><h3><?php echo $totalCompleted; ?></h3><p>Completed</p></div>
  </div>

  <!-- ALL USERS -->
  <div class="card">
    <h2>👥 All Users</h2>
    <table>
      <thead>
        <tr><th>#</th><th>Name</th><th>Type</th><th>Email</th><th>Phone</th><th>Joined</th></tr>
      </thead>
      <tbody>
        <?php while ($row = $usersResult->fetch_assoc()): ?>
        <tr>
          <td><?php echo $row['id']; ?></td>
          <td><?php echo htmlspecialchars($row['name']); ?></td>
          <td><span class="badge <?php echo $row['user_type']; ?>"><?php echo ucfirst($row['user_type']); ?></span></td>
          <td><?php echo htmlspecialchars($row['email']); ?></td>
          <td><?php echo htmlspecialchars($row['phone']); ?></td>
          <td><?php echo htmlspecialchars($row['created_at']); ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <!-- ALL DONATIONS -->
  <div class="card">
    <h2>📦 All Donations</h2>
    <table>
      <thead>
        <tr><th>#</th><th>Food Item</th><th>Qty</th><th>Location</th><th>Donor</th><th>Status</th><th>Posted</th></tr>
      </thead>
      <tbody>
        <?php while ($row = $donationsResult->fetch_assoc()):
          $statusClass = str_replace(' ', '', $row['status']);
        ?>
        <tr>
          <td><?php echo $row['id']; ?></td>
          <td><?php echo htmlspecialchars($row['food_item']); ?></td>
          <td><?php echo htmlspecialchars($row['quantity']); ?></td>
          <td><?php echo htmlspecialchars($row['location']); ?></td>
          <td><?php echo htmlspecialchars($row['donor_name']); ?></td>
          <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
          <td><?php echo htmlspecialchars($row['posted_at']); ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <!-- ALL REQUESTS -->
  <div class="card">
    <h2>🙏 All Requests</h2>
    <table>
      <thead>
        <tr><th>#</th><th>Food Item</th><th>Qty</th><th>Location</th><th>Requested By</th><th>Status</th><th>Requested On</th></tr>
      </thead>
      <tbody>
        <?php while ($row = $requestsResult->fetch_assoc()):
          $statusClass = str_replace(' ', '', $row['status']);
        ?>
        <tr>
          <td><?php echo $row['id']; ?></td>
          <td><?php echo htmlspecialchars($row['food_item']); ?></td>
          <td><?php echo htmlspecialchars($row['quantity']); ?></td>
          <td><?php echo htmlspecialchars($row['location']); ?></td>
          <td><?php echo htmlspecialchars($row['orphanage_name']); ?></td>
          <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
          <td><?php echo htmlspecialchars($row['requested_at']); ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

</main>
</body>
</html>
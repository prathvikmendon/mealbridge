<?php
require "config/db.php";

$totalMeals     = $conn->query("SELECT SUM(CAST(SUBSTRING_INDEX(quantity, ' ', 1) AS UNSIGNED)) AS total FROM donations WHERE status = 'Completed'")->fetch_assoc()['total'];
$totalDonors    = $conn->query("SELECT COUNT(*) AS total FROM users WHERE user_type = 'donor'")->fetch_assoc()['total'];
$totalOrphanages = $conn->query("SELECT COUNT(*) AS total FROM users WHERE user_type = 'orphanage'")->fetch_assoc()['total'];

$totalMeals = $totalMeals ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>MealBridge</title>
  <style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:'poppins',sans-serif; }
    body { background-color:#f5f7fa; color:#000000; line-height:1.6; }
    a { text-decoration:none; }
    header { background:linear-gradient(90deg,#0056b3,#0093c4); color:#fff; padding:15px 0; box-shadow:0 2px 10px rgba(0,0,0,0.1); position:sticky; top:0; z-index:100; }
    .navbar { display:flex; justify-content:space-between; align-items:center; max-width:1200px; margin:0 auto; padding:0 20px; }
    .logo h1 { font-size:1.8rem; display:flex; align-items:center; gap:8px; }
    nav a { color:#fff; margin-left:20px; font-weight:600; }
    nav a:hover, nav a.active { color:#ffe082; }
    .login-btn { background:#fff; color:#0056b3; padding:8px 16px; border-radius:20px; font-weight:600; }
    .login-btn:hover { background:#ffe082; color:#002b5b; }
    .content1 { background:linear-gradient(135deg,rgba(0,86,179,0.85),rgba(0,180,216,0.85)); color:white; text-align:center; padding:100px 20px; }
    .content1 h2 { font-size:2.2rem; margin-bottom:15px; }
    .content1 p { font-size:1.1rem; margin-bottom:25px; max-width:600px; margin-left:auto; margin-right:auto; }
    .content1 a { display:inline-block; background:#fff; color:#0056b3; padding:10px 22px; border-radius:25px; font-weight:600; margin:5px; }
    .content1 a:hover { background:#ffe082; color:#002b5b; }
    .content1 a.outline { background:transparent; border:2px solid #fff; color:#fff; }
    .content1 a.outline:hover { background:#fff; color:#0056b3; }
    main section { padding:60px 20px; text-align:center; }
    .title { font-size:1.8rem; color:#0056b3; margin-bottom:20px; }
    .boxes { display:flex; justify-content:center; align-items:center; gap:30px; flex-wrap:wrap; margin-top:30px; }
    .box { background:#fff; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1); padding:30px 40px; width:250px; }
    .box h3 { font-size:2rem; color:#0056b3; margin-bottom:8px; }
    .box p { color:#000000; font-size:1rem; }
    footer { background:linear-gradient(90deg,#0056b3,#0093c4); color:#fff; text-align:center; padding:20px; font-size:0.9rem; margin-top:50px; }
    footer p { margin:5px 0; }
    @media (max-width:768px) { .navbar { flex-direction:column; text-align:center; } nav { margin-top:10px; } }
  </style>
</head>
<body>

  <header role="banner">
    <div class="navbar">
      <div class="logo"><h1>🍽️ MealBridge</h1></div>
      <nav aria-label="Main Navigation">
        <a href="index.php" class="active">Home</a>
        <a href="about.html">About</a>
        <a href="view_requests.html">View Donations</a>
        <a href="contact.html">Contact</a>
        <a href="login.html" class="login-btn">Login</a>
      </nav>
    </div>
  </header>

  <main role="main">
    <section class="content1">
      <h2>Bridging Food Donors with Orphanages</h2>
      <p>Join our mission to reduce food waste and feed those in need. Together, we can make a difference.</p>
      <a href="login.html">Donate Food</a>
      <a href="login.html" class="outline">Register Orphanage</a>
    </section>

    <section>
      <h2 class="title">Our Impact</h2>
      <div class="boxes">
        <div class="box">
          <h3><?php echo $totalMeals > 0 ? number_format($totalMeals) . '+' : '0'; ?></h3>
          <p>Meals Served</p>
        </div>
        <div class="box">
          <h3><?php echo $totalDonors; ?>+</h3>
          <p>Active Donors</p>
        </div>
        <div class="box">
          <h3><?php echo $totalOrphanages; ?>+</h3>
          <p>Orphanages Supported</p>
        </div>
      </div>
    </section>
  </main>

  <footer role="contentinfo">
    <p>&copy; 2025 MealBridge | Connecting Food Donors with Orphanages</p>
  </footer>

</body>
</html>
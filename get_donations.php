<?php
// get_donations.php
// Returns all "Available" donations as JSON. Used by view_requests.html (AJAX)
// and by the orphanage dashboard.

require "config/db.php";
header('Content-Type: application/json');

$sql = "SELECT donations.id, food_item, quantity, location, status, posted_at, users.name AS donor_name
        FROM donations
        JOIN users ON donations.donor_id = users.id
        WHERE status = 'Available'
        ORDER BY posted_at DESC";

$result = $conn->query($sql);

$donations = [];
while ($row = $result->fetch_assoc()) {
    $donations[] = $row;
}

echo json_encode(["success" => true, "donations" => $donations]);
$conn->close();
?>

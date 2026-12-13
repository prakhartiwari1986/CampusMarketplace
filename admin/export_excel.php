<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include("../config/database.php");

/* Fetch Report Data */

$totalUsers = mysqli_fetch_assoc(mysqli_query($conn,
"SELECT COUNT(*) AS total FROM users"))['total'];

$totalProducts = mysqli_fetch_assoc(mysqli_query($conn,
"SELECT COUNT(*) AS total FROM products"))['total'];

$totalAvailable = mysqli_fetch_assoc(mysqli_query($conn,
"SELECT COUNT(*) AS total FROM products WHERE status='Available'"))['total'];

$totalSold = mysqli_fetch_assoc(mysqli_query($conn,
"SELECT COUNT(*) AS total FROM products WHERE status='Sold'"))['total'];

$totalReviews = mysqli_fetch_assoc(mysqli_query($conn,
"SELECT COUNT(*) AS total FROM reviews"))['total'];

$totalWishlist = mysqli_fetch_assoc(mysqli_query($conn,
"SELECT COUNT(*) AS total FROM wishlist"))['total'];

$totalMessages = mysqli_fetch_assoc(mysqli_query($conn,
"SELECT COUNT(*) AS total FROM messages"))['total'];

$totalNotifications = mysqli_fetch_assoc(mysqli_query($conn,
"SELECT COUNT(*) AS total FROM notifications"))['total'];

/* Download CSV */

header("Content-Type: text/csv");
header("Content-Disposition: attachment; filename=CampusMarketplace_Report.csv");

$output = fopen("php://output", "w");

/* Heading */

fputcsv($output, array("Campus Marketplace Report"));
fputcsv($output, array("Generated On", date("d-m-Y h:i A")));
fputcsv($output, array(""));

/* Report Data */

fputcsv($output, array("Report", "Value"));

fputcsv($output, array("Total Users", $totalUsers));
fputcsv($output, array("Total Products", $totalProducts));
fputcsv($output, array("Available Products", $totalAvailable));
fputcsv($output, array("Sold Products", $totalSold));
fputcsv($output, array("Total Reviews", $totalReviews));
fputcsv($output, array("Wishlist Items", $totalWishlist));
fputcsv($output, array("Messages", $totalMessages));
fputcsv($output, array("Notifications", $totalNotifications));

fclose($output);

exit();
?>
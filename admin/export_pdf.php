<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include("../config/database.php");

$totalUsers = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM users"))['total'];

$totalProducts = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM products"))['total'];

$totalAvailable = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM products WHERE status='Available'"))['total'];

$totalSold = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM products WHERE status='Sold'"))['total'];

$totalReviews = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM reviews"))['total'];

$totalWishlist = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM wishlist"))['total'];

$totalMessages = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM messages"))['total'];

$totalNotifications = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM notifications"))['total'];
?>

<!DOCTYPE html>
<html>

<head>

<title>Campus Marketplace Report</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body{
    padding:40px;
}

table{
    width:100%;
}

@media print{

button{
display:none;
}

}

</style>

</head>

<body>

<div class="container">

<h2 class="text-center mb-4">

Campus Marketplace Report

</h2>

<table class="table table-bordered">

<tr>

<th>Report</th>

<th>Total</th>

</tr>

<tr>
<td>Total Users</td>
<td><?php echo $totalUsers; ?></td>
</tr>

<tr>
<td>Total Products</td>
<td><?php echo $totalProducts; ?></td>
</tr>

<tr>
<td>Available Products</td>
<td><?php echo $totalAvailable; ?></td>
</tr>

<tr>
<td>Sold Products</td>
<td><?php echo $totalSold; ?></td>
</tr>

<tr>
<td>Total Reviews</td>
<td><?php echo $totalReviews; ?></td>
</tr>

<tr>
<td>Wishlist Items</td>
<td><?php echo $totalWishlist; ?></td>
</tr>

<tr>
<td>Total Messages</td>
<td><?php echo $totalMessages; ?></td>
</tr>

<tr>
<td>Total Notifications</td>
<td><?php echo $totalNotifications; ?></td>
</tr>

</table>

<p>

<strong>Generated On:</strong>

<?php echo date("d-m-Y h:i A"); ?>

</p>

<button onclick="window.print()" class="btn btn-danger">

Print / Save as PDF

</button>

<a href="reports.php" class="btn btn-secondary">

Back

</a>

</div>

</body>

</html>
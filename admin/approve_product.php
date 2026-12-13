<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include("../config/database.php");

if (!isset($_GET['id'])) {
    header("Location: products.php");
    exit();
}

$product_id = (int)$_GET['id'];

// Check product exists
$stmt = $conn->prepare("SELECT id FROM products WHERE id=?");
$stmt->bind_param("i", $product_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: products.php?error=notfound");
    exit();
}

// Approve product
$stmt = $conn->prepare("
UPDATE products
SET approval_status='Approved'
WHERE id=?
");

$stmt->bind_param("i", $product_id);

if ($stmt->execute()) {
    header("Location: products.php?approved=1");
} else {
    header("Location: products.php?error=approve");
}

exit();
?>
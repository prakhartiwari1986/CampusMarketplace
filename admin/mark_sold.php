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

// Check if product exists
$stmt = $conn->prepare("SELECT id FROM products WHERE id=?");
$stmt->bind_param("i", $product_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: products.php?error=notfound");
    exit();
}

// Update status
$stmt = $conn->prepare("UPDATE products SET status='Sold' WHERE id=?");
$stmt->bind_param("i", $product_id);

if ($stmt->execute()) {
    header("Location: products.php?sold=1");
    exit();
} else {
    header("Location: products.php?error=sold");
    exit();
}
?>
<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/database.php");

if (!isset($_GET['id'])) {
    header("Location: my_products.php");
    exit();
}

$user_id = $_SESSION['id'];
$product_id = (int)$_GET['id'];

// Fetch the product and verify ownership
$stmt = $conn->prepare("SELECT image FROM products WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $product_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Product not found or you are not authorized to delete it.");
}

$product = $result->fetch_assoc();

// Delete image from uploads folder
if (!empty($product['image'])) {
    $imagePath = "../uploads/" . $product['image'];

    if (file_exists($imagePath)) {
        unlink($imagePath);
    }
}

// Delete the product
$delete = $conn->prepare("DELETE FROM products WHERE id = ? AND user_id = ?");
$delete->bind_param("ii", $product_id, $user_id);

if ($delete->execute()) {
    header("Location: my_products.php?deleted=1");
    exit();
} else {
    echo "Error deleting product.";
}
?>
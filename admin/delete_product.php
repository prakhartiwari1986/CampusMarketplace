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

/* Get Product Image */

$stmt = $conn->prepare("SELECT image FROM products WHERE id=?");
$stmt->bind_param("i", $product_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: products.php");
    exit();
}

$product = $result->fetch_assoc();

/* Delete Image */

if (!empty($product['image'])) {

    $imagePath = "../uploads/" . $product['image'];

    if (file_exists($imagePath)) {
        unlink($imagePath);
    }
}

/* Delete Product */

$stmt = $conn->prepare("DELETE FROM products WHERE id=?");
$stmt->bind_param("i", $product_id);

if ($stmt->execute()) {
    header("Location: products.php?deleted=1");
    exit();
} else {
    header("Location: products.php?error=delete");
    exit();
}
?>
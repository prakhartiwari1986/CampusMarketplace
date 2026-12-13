
<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/database.php");

if (
    !isset($_GET['id']) ||
    !isset($_GET['action']) ||
    !is_numeric($_GET['id'])
) {
    die("Invalid Request");
}

$product_id = (int)$_GET['id'];
$user_id = (int)$_SESSION['id'];
$action = $_GET['action'];

if ($action === "sold") {
    $sold = 1;
    $status = "Sold";
} elseif ($action === "available") {
    $sold = 0;
    $status = "Available";
} else {
    die("Invalid Action");
}

$stmt = $conn->prepare("
    UPDATE products
    SET sold = ?, status = ?
    WHERE id = ? AND user_id = ?
");

$stmt->bind_param("isii", $sold, $status, $product_id, $user_id);

if ($stmt->execute()) {
    header("Location: my_products.php?success=Status updated successfully");
    exit();
} else {
    echo "Database Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>

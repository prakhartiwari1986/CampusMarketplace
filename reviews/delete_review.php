<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/database.php");

$user_id = $_SESSION['id'];

if (!isset($_GET['id'])) {
    die("Invalid Request");
}

$review_id = (int)$_GET['id'];

/* Get seller ID */

$stmt = $conn->prepare("
SELECT seller_id
FROM reviews
WHERE id=? AND reviewer_id=?
");

$stmt->bind_param("ii", $review_id, $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Review not found.");
}

$data = $result->fetch_assoc();

$delete = $conn->prepare("
DELETE FROM reviews
WHERE id=? AND reviewer_id=?
");

$delete->bind_param("ii", $review_id, $user_id);
$delete->execute();

header("Location: seller_reviews.php?seller=" . $data['seller_id']);
exit();
?>
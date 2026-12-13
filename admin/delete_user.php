<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include("../config/database.php");

if (!isset($_GET['id'])) {
    header("Location: users.php");
    exit();
}

$user_id = (int)$_GET['id'];

/* Prevent admin from deleting their own account */
if ($user_id == $_SESSION['admin_id']) {
    header("Location: users.php?error=selfdelete");
    exit();
}

/* Get user information */
$stmt = $conn->prepare("SELECT profile_photo FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: users.php");
    exit();
}

$user = $result->fetch_assoc();

/* Delete profile photo if it exists */
if (!empty($user['profile_photo'])) {

    $photoPath = "../uploads/" . $user['profile_photo'];

    if (file_exists($photoPath)) {
        unlink($photoPath);
    }
}

/* Delete user */
$stmt = $conn->prepare("DELETE FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);

if ($stmt->execute()) {
    header("Location: users.php?deleted=1");
    exit();
} else {
    header("Location: users.php?error=delete");
    exit();
}
?>
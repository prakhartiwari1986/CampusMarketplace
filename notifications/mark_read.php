<?php
session_start();

include("../config/database.php");

if(!isset($_SESSION['id']))
{
    header("Location: ../auth/login.php");
    exit();
}

$id = (int)$_GET['id'];
$user_id = $_SESSION['id'];

$stmt = $conn->prepare("
UPDATE notifications
SET is_read=1
WHERE id=? AND user_id=?
");

$stmt->bind_param("ii",$id,$user_id);
$stmt->execute();

header("Location:index.php");
exit();
?>
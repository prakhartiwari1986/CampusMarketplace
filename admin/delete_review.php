<?php
session_start();

if(!isset($_SESSION['admin_id']))
{
    header("Location: login.php");
    exit();
}

include("../config/database.php");

$id=(int)$_GET['id'];

$stmt=$conn->prepare("DELETE FROM reviews WHERE id=?");

$stmt->bind_param("i",$id);

$stmt->execute();

header("Location: reviews.php?deleted=1");
exit();
?>
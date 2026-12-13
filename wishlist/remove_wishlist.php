<?php
session_start();

if(!isset($_SESSION['id']))
{
    header("Location: ../auth/login.php");
    exit();
}

include("../config/database.php");

$user_id=$_SESSION['id'];

$id=(int)$_GET['id'];

$stmt=$conn->prepare("DELETE FROM wishlist WHERE id=? AND user_id=?");

$stmt->bind_param("ii",$id,$user_id);

$stmt->execute();

header("Location: my_wishlist.php");

exit();
?>
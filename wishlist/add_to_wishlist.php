<?php
session_start();

if(!isset($_SESSION['id']))
{
    header("Location: ../auth/login.php");
    exit();
}

include("../config/database.php");

if(!isset($_GET['id']))
{
    header("Location: ../marketplace/index.php");
    exit();
}

$user_id = $_SESSION['id'];
$product_id = (int)$_GET['id'];

/* Check if product exists */
$checkProduct = $conn->prepare("SELECT id FROM products WHERE id=?");
$checkProduct->bind_param("i",$product_id);
$checkProduct->execute();

if($checkProduct->get_result()->num_rows==0)
{
    die("Product not found.");
}

/* Check duplicate */
$check = $conn->prepare("SELECT id FROM wishlist WHERE user_id=? AND product_id=?");
$check->bind_param("ii",$user_id,$product_id);
$check->execute();

if($check->get_result()->num_rows==0)
{
    $insert = $conn->prepare("INSERT INTO wishlist(user_id,product_id) VALUES(?,?)");
    $insert->bind_param("ii",$user_id,$product_id);
    $insert->execute();
}

header("Location: my_wishlist.php");
exit();
?>
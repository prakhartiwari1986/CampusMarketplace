<?php

$host="localhost";
$user="root";
$pass="";
$db="campus_marketplace";

$conn=new mysqli($host,$user,$pass,$db);

if($conn->connect_error)
{
    die("Connection Failed");
}
?>
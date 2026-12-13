<?php
session_start();
include("../config/database.php");

if (!isset($_GET['seller'])) {
    die("Invalid Seller");
}

$seller_id = (int)$_GET['seller'];

/* Get Seller Details */
$stmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$seller = $stmt->get_result()->fetch_assoc();

if (!$seller) {
    die("Seller not found.");
}

/* Average Rating */
$stmt = $conn->prepare("
SELECT
    AVG(rating) AS avg_rating,
    COUNT(*) AS total_reviews
FROM reviews
WHERE seller_id=?
");

$stmt->bind_param("i", $seller_id);
$stmt->execute();
$rating = $stmt->get_result()->fetch_assoc();

/* Get Reviews */
$stmt = $conn->prepare("
SELECT
    reviews.*,
    users.fullname
FROM reviews
INNER JOIN users
ON reviews.reviewer_id = users.id
WHERE reviews.seller_id=?
ORDER BY reviews.created_at DESC
");

$stmt->bind_param("i", $seller_id);
$stmt->execute();
$reviews = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>

<title>Seller Reviews</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

.star{
color:orange;
font-size:20px;
}

</style>

</head>

<body>

<div class="container mt-5">

<div class="card">

<div class="card-header bg-dark text-white">

<h3>

Reviews for

<?php echo htmlspecialchars($seller['fullname']); ?>

</h3>

</div>

<div class="card-body">

<h4>

Average Rating :

<?php
echo ($rating['avg_rating'])
? number_format($rating['avg_rating'],1)
: "0";
?>

/5 ⭐

</h4>

<p>

Total Reviews :

<strong>

<?php echo $rating['total_reviews']; ?>

</strong>

</p>

<hr>

<?php

if($reviews->num_rows>0)
{

while($row=$reviews->fetch_assoc())
{

?>

<div class="card mb-3">

<div class="card-body">

<h5>

<?php echo htmlspecialchars($row['fullname']); ?>

</h5>

<p>

<?php

for($i=1;$i<=5;$i++)
{

if($i<=$row['rating'])
echo "<span class='star'>★</span>";
else
echo "<span class='star'>☆</span>";

}

?>

</p>

<p>

<?php echo nl2br(htmlspecialchars($row['review'])); ?>

</p>

<small class="text-muted">

<?php echo date("d M Y h:i A",strtotime($row['created_at'])); ?>

</small>

<?php

if(isset($_SESSION['id']) && $_SESSION['id']==$row['reviewer_id'])
{

?>

<br><br>

<a
href="delete_review.php?id=<?php echo $row['id'];?>"
class="btn btn-danger btn-sm"
onclick="return confirm('Delete Review?')">

Delete Review

</a>

<?php

}

?>

</div>

</div>

<?php

}

}
else
{

?>

<div class="alert alert-warning">

No Reviews Found

</div>

<?php

}

?>



<a
href="../marketplace/index.php"
class="btn btn-secondary">

Back to Marketplace

</a>


</div>

</div>

</div>

</body>
</html>
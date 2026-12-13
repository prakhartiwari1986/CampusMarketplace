<?php
session_start();

if(!isset($_SESSION['admin_id']))
{
    header("Location: login.php");
    exit();
}

include("../config/database.php");

$id=(int)$_GET['id'];

$stmt=$conn->prepare("
SELECT reviews.*,
reviewer.fullname reviewer_name,
seller.fullname seller_name,
products.title
FROM reviews

INNER JOIN users reviewer
ON reviews.reviewer_id=reviewer.id

INNER JOIN users seller
ON reviews.seller_id=seller.id

INNER JOIN products
ON reviews.product_id=products.id

WHERE reviews.id=?
");

$stmt->bind_param("i",$id);
$stmt->execute();

$review=$stmt->get_result()->fetch_assoc();

include("includes/header.php");
include("includes/sidebar.php");
include("includes/navbar.php");
?>

<div class="container mt-4">

<div class="card shadow">

<div class="card-header bg-info text-white">

<h3>Review Details</h3>

</div>

<div class="card-body">

<p><strong>Product:</strong>
<?php echo htmlspecialchars($review['title']); ?></p>

<p><strong>Reviewer:</strong>
<?php echo htmlspecialchars($review['reviewer_name']); ?></p>

<p><strong>Seller:</strong>
<?php echo htmlspecialchars($review['seller_name']); ?></p>

<p><strong>Rating:</strong>
<?php echo $review['rating']; ?>/5 ⭐</p>

<p><strong>Review:</strong></p>

<div class="border rounded p-3 bg-light">

<?php echo nl2br(htmlspecialchars($review['review'])); ?>

</div>

<br>

<a href="reviews.php" class="btn btn-secondary">

Back

</a>

</div>

</div>

</div>

<?php include("includes/footer.php"); ?>
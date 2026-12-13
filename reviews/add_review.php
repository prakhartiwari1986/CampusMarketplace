<?php
session_start();

if(!isset($_SESSION['id']))
{
    header("Location: ../auth/login.php");
    exit();
}

include("../config/database.php");
require_once("../notifications/create_notification.php");

$reviewer_id = $_SESSION['id'];

if(!isset($_GET['product']) || !isset($_GET['seller']))
{
    die("Invalid Request");
}

$product_id = (int)$_GET['product'];
$seller_id = (int)$_GET['seller'];

/* Prevent seller reviewing own product */

if($reviewer_id == $seller_id)
{
    die("You cannot review your own product.");
}

/* Check duplicate */

$check = $conn->prepare("
SELECT id
FROM reviews
WHERE product_id=?
AND reviewer_id=?
");

$check->bind_param(
"ii",
$product_id,
$reviewer_id
);

$check->execute();

if($check->get_result()->num_rows>0)
{
    die("You already reviewed this product.");
}

if(isset($_POST['submit']))
{

$rating = (int)$_POST['rating'];

$review = trim($_POST['review']);

$stmt = $conn->prepare("
INSERT INTO reviews
(product_id,seller_id,reviewer_id,rating,review)
VALUES(?,?,?,?,?)
");

$stmt->bind_param(
"iiiis",
$product_id,
$seller_id,
$reviewer_id,
$rating,
$review
);

if ($stmt->execute()) {

    $notificationCreated = createNotification(
        $conn,
        $seller_id,
        "New Product Review",
        "You have received a new review for your product."
    );

    if (!$notificationCreated) {
        error_log("Review saved, but notification creation failed.");
    }

    header("Location:seller_reviews.php?seller=" . $seller_id);
    exit();

} else {
    error_log("Review insert failed: " . $stmt->error);
    echo "Unable to submit review. Please try again.";
}

}

?>

<!DOCTYPE html>

<html>

<head>

<title>Add Review</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

</head>

<body>

<div class="container mt-5">

<div class="row justify-content-center">

<div class="col-md-6">

<div class="card">

<div class="card-header">

<h3>

Write Review

</h3>

</div>

<div class="card-body">

<form method="POST">

<label>

Rating

</label>

<select
name="rating"
class="form-control mb-3"
required>

<option value="">Select</option>

<option value="5">⭐⭐⭐⭐⭐</option>

<option value="4">⭐⭐⭐⭐</option>

<option value="3">⭐⭐⭐</option>

<option value="2">⭐⭐</option>

<option value="1">⭐</option>

</select>

<label>

Review

</label>

<textarea
name="review"
class="form-control mb-3"
rows="5"
required></textarea>

<button
class="btn btn-primary"
name="submit">

Submit Review

</button>

<a
href="../products/product_details.php?id=<?php echo $product_id;?>"
class="btn btn-secondary">

Cancel

</a>

</form>

</div>

</div>

</div>

</div>

</div>

</body>

</html>
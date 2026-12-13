<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/database.php");

$user_id = $_SESSION['id'];

if (!isset($_GET['id'])) {
    die("Invalid Product");
}

$product_id = (int)$_GET['id'];

// Fetch the product belonging to the logged-in user
$stmt = $conn->prepare("SELECT * FROM products WHERE id=? AND user_id=?");
$stmt->bind_param("ii", $product_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Product not found.");
}

$product = $result->fetch_assoc();

$message = "";

if (isset($_POST['updateProduct'])) {

    $title = trim($_POST['title']);
    $category = trim($_POST['category']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $status = $_POST['status'];

    $image = $product['image'];

    // Upload a new image if provided
    if (!empty($_FILES['image']['name'])) {

        if (!empty($image) && file_exists("../uploads/" . $image)) {
            unlink("../uploads/" . $image);
        }

        $image = time() . "_" . basename($_FILES['image']['name']);

        move_uploaded_file(
            $_FILES['image']['tmp_name'],
            "../uploads/" . $image
        );
    }

    $update = $conn->prepare("
        UPDATE products
        SET
            title=?,
            category=?,
            description=?,
            price=?,
            status=?,
            image=?
        WHERE id=? AND user_id=?
    ");

    $update->bind_param(
        "sssdssii",
        $title,
        $category,
        $description,
        $price,
        $status,
        $image,
        $product_id,
        $user_id
    );

    if ($update->execute()) {
        header("Location: my_products.php");
        exit();
    } else {
        $message = "Update Failed";
    }
}
?>

<!DOCTYPE html>
<html>

<head>

<title>Edit Product</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/style.css">

</head>

<body>

<div class="container mt-5">

<div class="row justify-content-center">

<div class="col-md-8">

<div class="card">

<div class="card-header">

<h3>Edit Product</h3>

</div>

<div class="card-body">

<?php if($message!=""){ ?>

<div class="alert alert-danger">

<?php echo $message; ?>

</div>

<?php } ?>

<form method="POST" enctype="multipart/form-data">

<label>Product Title</label>

<input
type="text"
name="title"
class="form-control mb-3"
value="<?php echo htmlspecialchars($product['title']); ?>"
required>

<label>Category</label>

<select name="category" class="form-control mb-3">

<?php
$categories = [
"Books",
"Laptop",
"Calculator",
"Bicycle",
"Electronics",
"Furniture",
"Stationery",
"Other"
];

foreach($categories as $cat)
{
    $selected = ($product['category']==$cat) ? "selected" : "";
    echo "<option value='$cat' $selected>$cat</option>";
}
?>

</select>

<label>Description</label>

<textarea
name="description"
class="form-control mb-3"
rows="5"><?php echo htmlspecialchars($product['description']); ?></textarea>

<label>Price</label>

<input
type="number"
step="0.01"
name="price"
class="form-control mb-3"
value="<?php echo $product['price']; ?>"
required>

<label>Status</label>

<select name="status" class="form-control mb-3">

<option value="Available"
<?php if($product['status']=="Available") echo "selected"; ?>>
Available
</option>

<option value="Sold"
<?php if($product['status']=="Sold") echo "selected"; ?>>
Sold
</option>

</select>

<p>Current Image</p>

<?php if($product['image']!=""){ ?>

<img
src="../uploads/<?php echo htmlspecialchars($product['image']); ?>"
width="150"
class="mb-3">

<?php } ?>

<input
type="file"
name="image"
class="form-control mb-3">

<button
class="btn btn-primary"
name="updateProduct">

Update Product

</button>

<a href="my_products.php" class="btn btn-secondary">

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
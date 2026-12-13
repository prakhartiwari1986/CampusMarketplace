
<?php
session_start();

require_once("../config/database.php");

// Check product ID
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT) || (int)$_GET['id'] <= 0) {
    header("Location: ../marketplace/index.php");
    exit();
}

$product_id = (int) $_GET['id'];

// Fetch product and seller information
$stmt = $conn->prepare("
    SELECT
        products.*,
        users.fullname,
        users.email,
        users.phone
    FROM products
    INNER JOIN users ON products.user_id = users.id
    WHERE products.id = ?
");

if (!$stmt) {
    error_log("Product details query prepare failed: " . $conn->error);
    http_response_code(500);
    exit("Unable to load product details.");
}

$stmt->bind_param("i", $product_id);

if (!$stmt->execute()) {
    error_log("Product details query failed: " . $stmt->error);
    http_response_code(500);
    exit("Unable to load product details.");
}

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    http_response_code(404);
    exit("Product Not Found");
}

$product = $result->fetch_assoc();
$stmt->close();

// Your products table has a status column, not a sold column.
$status = strtolower(trim($product['status'] ?? 'unknown'));
$isSold = ($status === 'sold');

$isOwner = isset($_SESSION['id'])
    && (int) $_SESSION['id'] === (int) $product['user_id'];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo htmlspecialchars($product['title']); ?> - Product Details
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/style.css">

    <style>
        body {
            background: #f8fafc;
        }

        .details-card {
            background: white;
            border-radius: 14px;
            padding: 25px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
        }

        .product-image {
            width: 100%;
            max-height: 480px;
            object-fit: contain;
            background: white;
            border-radius: 12px;
        }

        .product-price {
            color: #198754;
            font-size: 25px;
            font-weight: 700;
        }

        .seller-heading {
            color: #17365d;
            font-weight: 700;
        }

        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
    </style>
</head>

<body>

<div class="container py-5">

    <div class="mb-4">
        <a href="../marketplace/index.php"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i>
            Back to Marketplace
        </a>
    </div>

    <div class="row g-4">

        <!-- Product Image -->
        <div class="col-md-6">

            <div class="details-card h-100">

                <?php if (!empty($product['image'])) { ?>

                    <img
                        src="../uploads/<?php echo rawurlencode(basename($product['image'])); ?>"
                        alt="<?php echo htmlspecialchars($product['title']); ?>"
                        class="product-image">

                <?php } else { ?>

                    <div class="text-center text-secondary py-5">
                        <i class="bi bi-image fs-1"></i>
                        <p class="mt-2">No product image available</p>
                    </div>

                <?php } ?>

            </div>

        </div>

        <!-- Product Details -->
        <div class="col-md-6">

            <div class="details-card h-100">

                <h2 class="mb-3">
                    <?php echo htmlspecialchars($product['title']); ?>

                    <?php if ($isSold) { ?>
                        <span class="badge bg-danger fs-6">SOLD</span>
                    <?php } ?>
                </h2>

                <hr>

                <p class="mb-3">
                    <strong>Price:</strong>
                    <span class="product-price">
                        ₹<?php echo number_format((float) $product['price'], 2); ?>
                    </span>
                </p>

                <?php if ($isSold) { ?>

                    <div class="alert alert-danger mt-3">
                        <h5>
                            <i class="bi bi-exclamation-circle"></i>
                            This Product Has Been Sold
                        </h5>

                        <p class="mb-0">
                            The seller has already sold this product.
                        </p>
                    </div>

                <?php } ?>

                <p>
                    <strong>Category:</strong>
                    <?php echo htmlspecialchars($product['category'] ?? 'N/A'); ?>
                </p>

                <p>
                    <strong>Status:</strong>

                    <?php if ($isSold) { ?>

                        <span class="badge bg-danger">Sold</span>

                    <?php } else { ?>

                        <span class="badge bg-success">
                            <?php echo htmlspecialchars($product['status'] ?? 'Unknown'); ?>
                        </span>

                    <?php } ?>
                </p>

                <p>
                    <strong>Description:</strong>
                    <br>

                    <?php
                    echo nl2br(
                        htmlspecialchars($product['description'] ?? '')
                    );
                    ?>
                </p>

                <hr>

                <!-- Seller Information -->
                <h5 class="seller-heading">
                    <i class="bi bi-person-circle"></i>
                    Seller Information
                </h5>

                <p>
                    <strong>Name:</strong>
                    <?php echo htmlspecialchars($product['fullname'] ?? 'N/A'); ?>
                </p>

                <p>
                    <strong>Email:</strong>
                    <?php echo htmlspecialchars($product['email'] ?? 'N/A'); ?>
                </p>

                <p>
                    <strong>Phone:</strong>
                    <?php echo htmlspecialchars($product['phone'] ?? 'N/A'); ?>
                </p>

                <p>
                    <strong>Posted On:</strong>

                    <?php
                    if (!empty($product['created_at'])) {
                        echo date(
                            "d M Y",
                            strtotime($product['created_at'])
                        );
                    } else {
                        echo "N/A";
                    }
                    ?>
                </p>

                <hr>

                <!-- Product Actions -->
                <div class="action-buttons">

                    <?php if (!$isOwner && !$isSold && isset($_SESSION['id'])) { ?>

                        <a
                            href="../chat/chat.php?product=<?php echo (int) $product['id']; ?>&seller=<?php echo (int) $product['user_id']; ?>"
                            class="btn btn-success">

                            <i class="bi bi-chat-dots"></i>
                            Chat with Seller
                        </a>

                    <?php } elseif (!$isOwner && $isSold && isset($_SESSION['id'])) { ?>

                        <button class="btn btn-secondary" disabled>
                            <i class="bi bi-x-circle"></i>
                            Product Sold
                        </button>

                    <?php } elseif (!$isOwner && !isset($_SESSION['id'])) { ?>

                        <a href="../auth/login.php" class="btn btn-success">
                            <i class="bi bi-chat-dots"></i>
                            Login to Chat
                        </a>

                    <?php } ?>

                    <?php if (!$isOwner && !$isSold && isset($_SESSION['id'])) { ?>

                        <a
                            href="../wishlist/add_to_wishlist.php?id=<?php echo (int) $product['id']; ?>"
                            class="btn btn-warning">

                            <i class="bi bi-heart"></i>
                            Add to Wishlist
                        </a>

                    <?php } ?>

                    <a
                        href="../reviews/add_review.php?product=<?php echo (int) $product['id']; ?>&seller=<?php echo (int) $product['user_id']; ?>"
                        class="btn btn-info">

                        <i class="bi bi-star"></i>
                        Write Review
                    </a>

                    <a
                        href="../reviews/seller_reviews.php?seller=<?php echo (int) $product['user_id']; ?>"
                        class="btn btn-dark">

                        <i class="bi bi-chat-square-text"></i>
                        View Reviews
                    </a>

                </div>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

<?php
$conn->close();
?>

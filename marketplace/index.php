
<?php
session_start();

require_once("../config/database.php");

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

// Available categories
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

// Build query using prepared statements
$sql = "
    SELECT products.*, users.fullname
    FROM products
    INNER JOIN users ON products.user_id = users.id
    WHERE products.status = 'Available'
";

$params = [];
$types = "";

if ($search !== "") {
    $sql .= " AND products.title LIKE ?";
    $params[] = "%" . $search . "%";
    $types .= "s";
}

if ($category !== "" && in_array($category, $categories, true)) {
    $sql .= " AND products.category = ?";
    $params[] = $category;
    $types .= "s";
}

$sql .= " ORDER BY products.id DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    error_log("Marketplace query prepare failed: " . $conn->error);
    http_response_code(500);
    exit("Unable to load products. Please try again later.");
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

if (!$stmt->execute()) {
    error_log("Marketplace query failed: " . $stmt->error);
    http_response_code(500);
    exit("Unable to load products. Please try again later.");
}

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Campus Marketplace</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <link rel="stylesheet" href="../assets/style.css">

    <style>
        body {
            background: #f8fafc;
        }

        .page-heading {
            color: #17365d;
            font-weight: 700;
        }

        .product-card {
            border: 0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }

        .product-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            background: #e9ecef;
        }

        .no-image {
            height: 250px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #e9ecef;
            color: #64748b;
            font-size: 45px;
        }

        .product-price {
            color: #198754;
            font-size: 19px;
            font-weight: 700;
        }

        .search-panel {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
    </style>
</head>

<body>

<div class="container py-4">

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>
            <h2 class="page-heading mb-1">
                <i class="bi bi-shop"></i>
                Campus Marketplace
            </h2>

            <p class="text-secondary mb-0">
                Find useful products from your campus community.
            </p>
        </div>

        <div class="d-flex gap-2">
            <?php if (isset($_SESSION['id'])) { ?>

                <a href="../dashboard/dashboard.php"
                   class="btn btn-outline-primary">
                    <i class="bi bi-speedometer2"></i>
                    Dashboard
                </a>

            <?php } else { ?>

                <a href="../auth/login.php"
                   class="btn btn-outline-primary">
                    Login
                </a>

                <a href="../auth/register.php"
                   class="btn btn-warning">
                    Register
                </a>

            <?php } ?>
        </div>

    </div>

    <!-- Search and Category Filter -->
    <div class="search-panel mb-4">

        <form method="GET" action="index.php">

            <div class="row g-3">

                <div class="col-md-5">
                    <label for="search" class="form-label">
                        Search Product
                    </label>

                    <input
                        type="text"
                        id="search"
                        name="search"
                        class="form-control"
                        placeholder="Enter product title..."
                        value="<?php echo htmlspecialchars($search); ?>">
                </div>

                <div class="col-md-4">
                    <label for="category" class="form-label">
                        Category
                    </label>

                    <select
                        name="category"
                        id="category"
                        class="form-select">

                        <option value="">All Categories</option>

                        <?php foreach ($categories as $cat) { ?>

                            <option
                                value="<?php echo htmlspecialchars($cat); ?>"
                                <?php echo ($category === $cat) ? 'selected' : ''; ?>>

                                <?php echo htmlspecialchars($cat); ?>

                            </option>

                        <?php } ?>

                    </select>
                </div>

                <div class="col-md-3 d-flex align-items-end">

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i>
                        Search
                    </button>

                </div>

            </div>

            <?php if ($search !== "" || $category !== "") { ?>
                <div class="mt-3">
                    <a href="index.php" class="text-decoration-none">
                        <i class="bi bi-x-circle"></i>
                        Clear Filters
                    </a>
                </div>
            <?php } ?>

        </form>

    </div>

    <!-- Product Listing -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Available Products</h4>

        <span class="badge bg-secondary">
            <?php echo $result->num_rows; ?>
            product(s)
        </span>
    </div>

    <div class="row g-4">

        <?php if ($result->num_rows > 0) { ?>

            <?php while ($row = $result->fetch_assoc()) {

                // Your database uses status, not a sold column.
                $isSold = strtolower(trim($row['status'] ?? '')) === 'sold';

                // Display only products that are currently available.
                // The query above already filters status = Available.
            ?>

                <div class="col-sm-6 col-lg-4">

                    <div class="card product-card h-100">

                        <?php if (!empty($row['image'])) { ?>

                            <img
                                src="../uploads/<?php echo rawurlencode(basename($row['image'])); ?>"
                                alt="<?php echo htmlspecialchars($row['title']); ?>"
                                class="product-image">

                        <?php } else { ?>

                            <div class="no-image">
                                <i class="bi bi-image"></i>
                            </div>

                        <?php } ?>

                        <div class="card-body d-flex flex-column">

                            <h5 class="card-title">
                                <?php echo htmlspecialchars($row['title']); ?>

                                <?php if ($isSold) { ?>
                                    <span class="badge bg-danger float-end">
                                        SOLD
                                    </span>
                                <?php } ?>
                            </h5>

                            <p class="mb-2">
                                <strong>Category:</strong>
                                <?php echo htmlspecialchars($row['category']); ?>
                            </p>

                            <p class="product-price mb-2">
                                ₹<?php echo number_format((float) $row['price'], 2); ?>
                            </p>

                            <p class="text-secondary mb-3">
                                <i class="bi bi-person-circle"></i>
                                Seller:
                                <?php echo htmlspecialchars($row['fullname'] ?? 'Unknown'); ?>
                            </p>

                            <a
                                href="../products/product_details.php?id=<?php echo (int) $row['id']; ?>"
                                class="btn btn-primary mt-auto">

                                <i class="bi bi-eye"></i>
                                View Details

                            </a>

                        </div>

                    </div>

                </div>

            <?php } ?>

        <?php } else { ?>

            <div class="col-12">

                <div class="alert alert-warning text-center py-4">

                    <i class="bi bi-search fs-3"></i>

                    <h5 class="mt-2">No Products Found</h5>

                    <p class="mb-3">
                        No available products match your search or category.
                    </p>

                    <a href="index.php" class="btn btn-outline-primary">
                        View All Products
                    </a>

                </div>

            </div>

        <?php } ?>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>

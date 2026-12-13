
<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once("../config/database.php");

$user_id = (int) $_SESSION['id'];

$stmt = $conn->prepare("
    SELECT *
    FROM products
    WHERE user_id = ?
    ORDER BY id DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$products = [];
$totalProducts = 0;
$availableProducts = 0;
$soldProducts = 0;

while ($row = $result->fetch_assoc()) {

    $products[] = $row;
    $totalProducts++;

    $isSold = (
        (int)($row['sold'] ?? 0) === 1 ||
        strtolower(trim($row['status'] ?? '')) === 'sold'
    );

    if ($isSold) {
        $soldProducts++;
    } else {
        $availableProducts++;
    }
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Products | Campus Marketplace</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f6fb;
            color: #1e293b;
            font-family: Arial, sans-serif;
        }

        .topbar {
            background: #fff;
            border-bottom: 1px solid #e5eaf2;
            padding: 15px 0;
        }

        .brand {
            text-decoration: none;
            color: #2563eb;
            font-size: 20px;
            font-weight: 800;
        }

        .brand i {
            margin-right: 7px;
        }

        .nav-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .nav-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 10px 14px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
        }

        .dashboard-btn {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .dashboard-btn:hover {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .add-btn {
            background: #2563eb;
            color: #fff;
        }

        .add-btn:hover {
            background: #1d4ed8;
            color: #fff;
        }

        .page-container {
            max-width: 1200px;
            margin: 32px auto;
            padding: 0 18px;
        }

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 24px;
        }

        .page-heading h1 {
            font-size: 28px;
            font-weight: 800;
            margin: 0 0 7px;
        }

        .page-heading p {
            margin: 0;
            color: #64748b;
            font-size: 14px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 17px;
            margin-bottom: 26px;
        }

        .stat-card {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 21px;
            background: #fff;
            border: 1px solid #e5eaf2;
            border-radius: 16px;
            box-shadow: 0 5px 18px rgba(15, 23, 42, .03);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            font-size: 22px;
        }

        .icon-blue {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .icon-green {
            background: #dcfce7;
            color: #15803d;
        }

        .icon-orange {
            background: #ffedd5;
            color: #c2410c;
        }

        .stat-number {
            font-size: 25px;
            font-weight: 800;
            line-height: 1.2;
        }

        .stat-label {
            margin-top: 5px;
            color: #64748b;
            font-size: 13px;
        }

        .products-panel {
            padding: 22px;
            background: #fff;
            border: 1px solid #e5eaf2;
            border-radius: 18px;
            box-shadow: 0 5px 20px rgba(15, 23, 42, .03);
        }

        .panel-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .panel-heading h2 {
            margin: 0;
            font-size: 19px;
            font-weight: 800;
        }

        .filter-row {
            display: flex;
            gap: 12px;
            margin-bottom: 23px;
        }

        .search-wrap {
            flex: 1;
            position: relative;
        }

        .search-wrap i {
            position: absolute;
            left: 14px;
            top: 13px;
            color: #94a3b8;
        }

        .search-input,
        .category-select {
            width: 100%;
            height: 44px;
            border: 1px solid #dbe3ef;
            border-radius: 11px;
            background: #fff;
            outline: none;
            color: #334155;
        }

        .search-input {
            padding: 10px 14px 10px 40px;
        }

        .category-select {
            max-width: 210px;
            padding: 10px;
        }

        .search-input:focus,
        .category-select:focus {
            border-color: #60a5fa;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .product-card {
            min-width: 0;
            overflow: hidden;
            border: 1px solid #e5eaf2;
            border-radius: 15px;
            background: #fff;
            transition: transform .2s, box-shadow .2s;
        }

        .product-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(15, 23, 42, .08);
        }

        .product-image-wrap {
            height: 190px;
            position: relative;
            background: #f1f5f9;
            overflow: hidden;
        }

        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .no-image {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 8px;
            color: #94a3b8;
        }

        .no-image i {
            font-size: 36px;
        }

        .status-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 800;
            background: #dcfce7;
            color: #166534;
        }

        .status-sold {
            background: #fee2e2;
            color: #991b1b;
        }

        .product-content {
            padding: 17px;
        }

        .product-category {
            color: #2563eb;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .5px;
            margin-bottom: 8px;
        }

        .product-title {
            font-size: 17px;
            font-weight: 750;
            margin: 0 0 10px;
            overflow-wrap: anywhere;
        }

        .product-price {
            font-size: 21px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 16px;
        }

        .product-id {
            color: #94a3b8;
            font-size: 12px;
            margin-bottom: 15px;
        }

        .product-actions {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
            padding-top: 14px;
            border-top: 1px solid #edf0f5;
        }

        .action-btn {
            flex: 1;
            min-width: 75px;
            text-align: center;
            padding: 9px 8px;
            border-radius: 9px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            border: 0;
        }

        .edit-action {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .delete-action {
            background: #fef2f2;
            color: #b91c1c;
        }

        .sold-action {
            background: #dcfce7;
            color: #166534;
        }

        .available-action {
            background: #dcfce7;
            color: #166534;
        }

        .view-action {
            background: #f1f5f9;
            color: #334155;
        }

        .edit-action:hover {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .delete-action:hover {
            background: #fee2e2;
            color: #b91c1c;
        }

        .sold-action:hover,
        .available-action:hover {
            background: #bbf7d0;
            color: #166534;
        }

        .view-action:hover {
            background: #e2e8f0;
            color: #334155;
        }

        .empty-state {
            text-align: center;
            padding: 55px 20px;
            color: #64748b;
        }

        .empty-state i {
            font-size: 50px;
            color: #93c5fd;
            display: block;
            margin-bottom: 15px;
        }

        .empty-state h3 {
            color: #1e293b;
            font-size: 21px;
            font-weight: 800;
        }

        .empty-state p {
            font-size: 14px;
        }

        .hidden-card {
            display: none !important;
        }

        .page-footer {
            text-align: center;
            padding: 25px 10px;
            color: #94a3b8;
            font-size: 12px;
        }

        @media (max-width: 950px) {
            .product-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .stats-grid {
                gap: 10px;
            }

            .stat-card {
                padding: 15px;
            }
        }

        @media (max-width: 600px) {

            .page-container {
                margin-top: 22px;
                padding: 0 12px;
            }

            .page-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .page-heading h1 {
                font-size: 24px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .stat-card {
                padding: 16px;
            }

            .products-panel {
                padding: 15px;
            }

            .panel-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .filter-row {
                flex-direction: column;
            }

            .category-select {
                max-width: none;
            }

            .product-grid {
                grid-template-columns: 1fr;
            }

            .product-image-wrap {
                height: 220px;
            }

            .brand {
                font-size: 16px;
            }

            .nav-btn {
                padding: 9px 10px;
                font-size: 12px;
            }
        }

    </style>

</head>

<body>

<nav class="topbar">

    <div class="container d-flex align-items-center justify-content-between gap-3">

        <a href="../index.php" class="brand">
            <i class="bi bi-mortarboard-fill"></i>
            Campus Marketplace
        </a>

        <div class="nav-actions">

            <a href="../dashboard/dashboard.php" class="nav-btn dashboard-btn">
                <i class="bi bi-arrow-left"></i> Dashboard
            </a>

            <a href="add_product.php" class="nav-btn add-btn">
                <i class="bi bi-plus-lg"></i> Add Product
            </a>

        </div>

    </div>

</nav>


<main class="page-container">

    <div class="page-heading">

        <div>
            <h1>My Products</h1>
            <p>Manage your listings, prices and product status.</p>
        </div>

        <a href="add_product.php" class="nav-btn add-btn">
            <i class="bi bi-plus-circle"></i> List a Product
        </a>

    </div>


    <!-- Success and Error Messages -->

    <?php if (isset($_GET['success'])): ?>

        <div class="alert alert-success alert-dismissible fade show" role="alert">

            <i class="bi bi-check-circle-fill me-2"></i>

            <?php echo htmlspecialchars($_GET['success']); ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>


    <?php if (isset($_GET['error'])): ?>

        <div class="alert alert-danger alert-dismissible fade show" role="alert">

            <i class="bi bi-exclamation-circle-fill me-2"></i>

            <?php echo htmlspecialchars($_GET['error']); ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>


    <?php if (isset($_GET['deleted'])): ?>

        <div class="alert alert-success alert-dismissible fade show" role="alert">

            <i class="bi bi-check-circle-fill me-2"></i>
            Product deleted successfully.

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>


    <?php if (isset($_GET['added'])): ?>

        <div class="alert alert-success alert-dismissible fade show" role="alert">

            <i class="bi bi-check-circle-fill me-2"></i>
            Product added successfully.

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>


    <!-- Summary Cards -->

    <div class="stats-grid">

        <div class="stat-card">

            <div class="stat-icon icon-blue">
                <i class="bi bi-box-seam"></i>
            </div>

            <div>
                <div class="stat-number">
                    <?php echo $totalProducts; ?>
                </div>

                <div class="stat-label">
                    Total Products
                </div>
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon icon-green">
                <i class="bi bi-check-circle"></i>
            </div>

            <div>
                <div class="stat-number">
                    <?php echo $availableProducts; ?>
                </div>

                <div class="stat-label">
                    Available Products
                </div>
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon icon-orange">
                <i class="bi bi-bag-check"></i>
            </div>

            <div>
                <div class="stat-number">
                    <?php echo $soldProducts; ?>
                </div>

                <div class="stat-label">
                    Sold Products
                </div>
            </div>

        </div>

    </div>


    <!-- Product Listing -->

    <section class="products-panel">

        <div class="panel-heading">

            <h2>
                <i class="bi bi-grid me-2 text-primary"></i>
                Product Listings
            </h2>

            <span class="text-secondary small">

                Showing

                <strong id="visibleCount">
                    <?php echo $totalProducts; ?>
                </strong>

                of <?php echo $totalProducts; ?> products

            </span>

        </div>


        <?php if ($totalProducts > 0): ?>


            <!-- Search and Category Filter -->

            <div class="filter-row">

                <div class="search-wrap">

                    <i class="bi bi-search"></i>

                    <input
                        type="search"
                        id="productSearch"
                        class="search-input"
                        placeholder="Search your products..."
                    >

                </div>


                <select id="categoryFilter" class="category-select">

                    <option value="">All Categories</option>

                    <?php

                    $categories = [];

                    foreach ($products as $product) {

                        $category = trim($product['category'] ?? '');

                        if ($category !== '') {
                            $categories[$category] = $category;
                        }
                    }

                    natcasesort($categories);

                    foreach ($categories as $category):

                    ?>

                        <option value="<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>">

                            <?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <!-- Product Grid -->

            <div class="product-grid" id="productGrid">


                <?php foreach ($products as $row): ?>


                    <?php

                    $isSold = (
                        (int)($row['sold'] ?? 0) === 1 ||
                        strtolower(trim($row['status'] ?? '')) === 'sold'
                    );

                    $title = $row['title'] ?? 'Untitled Product';

                    $category = $row['category'] ?? 'Other';

                    $image = $row['image'] ?? '';

                    $imagePath = "../uploads/" . $image;

                    ?>


                    <article

                        class="product-card"

                        data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>"

                        data-category="<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>"

                    >


                        <!-- Product Image -->

                        <div class="product-image-wrap">


                            <?php if ($image !== ''): ?>

                                <img

                                    src="<?php echo htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8'); ?>"

                                    alt="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>"

                                    class="product-image"

                                    loading="lazy"

                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"

                                >

                                <div class="no-image" style="display:none;">

                                    <i class="bi bi-image"></i>

                                    <span>Image unavailable</span>

                                </div>


                            <?php else: ?>

                                <div class="no-image">

                                    <i class="bi bi-image"></i>

                                    <span>No product image</span>

                                </div>

                            <?php endif; ?>


                            <!-- Product Status -->

                            <span class="status-badge <?php echo $isSold ? 'status-sold' : ''; ?>">

                                <?php echo $isSold ? 'SOLD' : 'AVAILABLE'; ?>

                            </span>


                        </div>


                        <!-- Product Details -->

                        <div class="product-content">


                            <div class="product-category">

                                <?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>

                            </div>


                            <h3 class="product-title">

                                <?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>

                            </h3>


                            <div class="product-price">

                                ₹<?php echo number_format((float)($row['price'] ?? 0), 2); ?>

                            </div>


                            <div class="product-id">

                                <i class="bi bi-hash"></i>

                                Product ID: <?php echo (int)$row['id']; ?>

                            </div>


                            <!-- Product Action Buttons -->

                            <div class="product-actions">


                                <?php if (!$isSold): ?>


                                    <a

                                        href="edit_product.php?id=<?php echo (int)$row['id']; ?>"

                                        class="action-btn edit-action"

                                    >

                                        <i class="bi bi-pencil-square"></i>
                                        Edit

                                    </a>


                                    <a

                                        href="delete_product.php?id=<?php echo (int)$row['id']; ?>"

                                        class="action-btn delete-action"

                                        onclick="return confirm('Are you sure you want to delete this product?');"

                                    >

                                        <i class="bi bi-trash"></i>
                                        Delete

                                    </a>


                                    <a

                                        href="mark_sold.php?id=<?php echo (int)$row['id']; ?>&action=sold"

                                        class="action-btn sold-action"

                                        onclick="return confirm('Mark this product as sold?');"

                                    >

                                        <i class="bi bi-check-circle"></i>
                                        Mark as Sold

                                    </a>


                                <?php else: ?>


                                    <a

                                        href="product_details.php?id=<?php echo (int)$row['id']; ?>"

                                        class="action-btn view-action"

                                    >

                                        <i class="bi bi-eye"></i>
                                        View Details

                                    </a>


                                    <a

                                        href="mark_sold.php?id=<?php echo (int)$row['id']; ?>&action=available"

                                        class="action-btn available-action"

                                        onclick="return confirm('Make this product available again?');"

                                    >

                                        <i class="bi bi-arrow-counterclockwise"></i>
                                        Mark as Available

                                    </a>


                                <?php endif; ?>


                            </div>


                        </div>


                    </article>


                <?php endforeach; ?>


            </div>


            <!-- No Search Results -->

            <div id="noSearchResults" class="empty-state" style="display:none;">

                <i class="bi bi-search"></i>

                <h3>No Products Found</h3>

                <p>Try a different search term or category.</p>

            </div>


        <?php else: ?>


            <!-- No Products -->

            <div class="empty-state">

                <i class="bi bi-box-seam"></i>

                <h3>You Haven't Listed Any Products</h3>

                <p>Add your first product to start selling on Campus Marketplace.</p>

                <a href="add_product.php" class="nav-btn add-btn">

                    <i class="bi bi-plus-lg"></i>
                    Add Your First Product

                </a>

            </div>


        <?php endif; ?>


    </section>


</main>


<!-- Footer -->

<footer class="page-footer">

    Campus Marketplace &copy; <?php echo date('Y'); ?>

</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


<!-- Search and Category Filter -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("productSearch");

    const categoryFilter = document.getElementById("categoryFilter");

    const cards = document.querySelectorAll(".product-card");

    const visibleCount = document.getElementById("visibleCount");

    const noResults = document.getElementById("noSearchResults");


    function filterProducts() {

        const search = searchInput
            ? searchInput.value.trim().toLowerCase()
            : "";

        const category = categoryFilter
            ? categoryFilter.value.toLowerCase()
            : "";

        let count = 0;


        cards.forEach(function (card) {

            const title = (card.dataset.title || "").toLowerCase();

            const cardCategory = (card.dataset.category || "").toLowerCase();


            const matchesSearch = title.includes(search);

            const matchesCategory =
                !category || cardCategory === category;


            const show = matchesSearch && matchesCategory;


            card.classList.toggle("hidden-card", !show);


            if (show) {
                count++;
            }

        });


        if (visibleCount) {
            visibleCount.textContent = count;
        }


        if (noResults) {

            noResults.style.display =
                cards.length > 0 && count === 0
                    ? "block"
                    : "none";

        }

    }


    if (searchInput) {
        searchInput.addEventListener("input", filterProducts);
    }


    if (categoryFilter) {
        categoryFilter.addEventListener("change", filterProducts);
    }


});

</script>

</body>
</html>

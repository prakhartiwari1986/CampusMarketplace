
<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once("../config/database.php");

$user_id = (int) $_SESSION['id'];

$sql = "
    SELECT
        products.*,
        wishlist.id AS wishlist_id
    FROM wishlist
    INNER JOIN products
        ON wishlist.product_id = products.id
    WHERE wishlist.user_id = ?
    ORDER BY wishlist.id DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

$wishlistProducts = [];

while ($row = $result->fetch_assoc()) {
    $wishlistProducts[] = $row;
}

$totalItems = count($wishlistProducts);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Wishlist | Campus Marketplace</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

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
            background: #ffffff;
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

        .nav-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: .2s;
        }

        .dashboard-btn {
            color: #1d4ed8;
            background: #eff6ff;
        }

        .dashboard-btn:hover {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .marketplace-btn {
            background: #2563eb;
            color: #ffffff;
        }

        .marketplace-btn:hover {
            background: #1d4ed8;
            color: #ffffff;
        }

        .page-container {
            max-width: 1200px;
            margin: 34px auto;
            padding: 0 18px;
        }

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 25px;
        }

        .heading-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .heading-icon {
            width: 56px;
            height: 56px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: #fee2e2;
            color: #e11d48;
            font-size: 25px;
        }

        .page-heading h1 {
            font-size: 28px;
            font-weight: 800;
            margin: 0 0 7px;
        }

        .page-heading p {
            color: #64748b;
            font-size: 14px;
            margin: 0;
        }

        .item-count {
            display: inline-block;
            margin-top: 8px;
            padding: 5px 10px;
            border-radius: 20px;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 12px;
            font-weight: 700;
        }

        .toolbar {
            background: #ffffff;
            border: 1px solid #e5eaf2;
            border-radius: 15px;
            padding: 17px;
            display: flex;
            gap: 12px;
            margin-bottom: 24px;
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

        .search-input {
            width: 100%;
            height: 44px;
            border: 1px solid #dbe3ef;
            border-radius: 10px;
            padding: 10px 12px 10px 40px;
            outline: none;
        }

        .search-input:focus {
            border-color: #60a5fa;
        }

        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 22px;
        }

        .product-card {
            min-width: 0;
            background: #ffffff;
            border: 1px solid #e5eaf2;
            border-radius: 17px;
            overflow: hidden;
            transition: transform .2s, box-shadow .2s;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 28px rgba(15, 23, 42, .09);
        }

        .product-image-wrap {
            height: 220px;
            position: relative;
            overflow: hidden;
            background: #f1f5f9;
        }

        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .3s;
        }

        .product-card:hover .product-image {
            transform: scale(1.03);
        }

        .no-image {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 8px;
            color: #94a3b8;
        }

        .no-image i {
            font-size: 38px;
        }

        .heart-icon {
            position: absolute;
            top: 12px;
            right: 12px;
            width: 38px;
            height: 38px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #ffffff;
            color: #e11d48;
            border-radius: 50%;
            box-shadow: 0 3px 10px rgba(0, 0, 0, .08);
            font-size: 18px;
        }

        .product-content {
            padding: 19px;
        }

        .product-category {
            color: #2563eb;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .6px;
            font-weight: 800;
            margin-bottom: 9px;
        }

        .product-title {
            min-height: 44px;
            margin: 0 0 10px;
            font-size: 17px;
            line-height: 1.4;
            font-weight: 750;
            overflow-wrap: anywhere;
        }

        .product-description {
            color: #64748b;
            font-size: 13px;
            line-height: 1.5;
            margin-bottom: 15px;
            overflow-wrap: anywhere;
        }

        .product-price {
            color: #0f172a;
            font-size: 23px;
            font-weight: 800;
            margin-bottom: 17px;
        }

        .card-actions {
            display: flex;
            gap: 9px;
            padding-top: 15px;
            border-top: 1px solid #edf0f5;
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            flex: 1;
            min-width: 0;
            padding: 11px 9px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            transition: .2s;
        }

        .view-btn {
            background: #2563eb;
            color: #ffffff;
        }

        .view-btn:hover {
            background: #1d4ed8;
            color: #ffffff;
        }

        .remove-btn {
            background: #fff1f2;
            color: #be123c;
        }

        .remove-btn:hover {
            background: #ffe4e6;
            color: #9f1239;
        }

        .empty-state {
            background: #ffffff;
            border: 1px solid #e5eaf2;
            border-radius: 20px;
            text-align: center;
            padding: 65px 20px;
        }

        .empty-icon {
            width: 85px;
            height: 85px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #fff1f2;
            color: #e11d48;
            font-size: 37px;
        }

        .empty-state h2 {
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .empty-state p {
            max-width: 420px;
            margin: 0 auto 22px;
            color: #64748b;
            font-size: 14px;
            line-height: 1.7;
        }

        .no-results {
            display: none;
            grid-column: 1 / -1;
            text-align: center;
            background: #ffffff;
            padding: 40px 20px;
            border: 1px solid #e5eaf2;
            border-radius: 15px;
            color: #64748b;
        }

        .no-results i {
            font-size: 30px;
            display: block;
            margin-bottom: 10px;
        }

        .hidden-card {
            display: none !important;
        }

        .page-footer {
            padding: 25px 10px;
            color: #94a3b8;
            text-align: center;
            font-size: 12px;
        }

        @media (max-width: 900px) {
            .wishlist-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .page-container {
                margin-top: 23px;
                padding: 0 12px;
            }

            .brand {
                font-size: 15px;
            }

            .nav-btn {
                padding: 9px;
                font-size: 12px;
            }

            .page-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .heading-icon {
                width: 47px;
                height: 47px;
                font-size: 21px;
            }

            .page-heading h1 {
                font-size: 23px;
            }

            .toolbar {
                padding: 12px;
            }

            .wishlist-grid {
                grid-template-columns: 1fr;
                gap: 17px;
            }

            .product-image-wrap {
                height: 240px;
            }

            .product-title {
                min-height: auto;
            }
        }
    </style>
</head>

<body>

<!-- Navigation -->
<nav class="topbar">
    <div class="container d-flex justify-content-between align-items-center gap-3">

        <a href="../index.php" class="brand">
            <i class="bi bi-mortarboard-fill"></i>
            Campus Marketplace
        </a>

        <div class="d-flex gap-2">
            <a href="../dashboard/dashboard.php" class="nav-btn dashboard-btn">
                <i class="bi bi-arrow-left"></i>
                Dashboard
            </a>

            <a href="../marketplace/index.php" class="nav-btn marketplace-btn">
                <i class="bi bi-shop"></i>
                Marketplace
            </a>
        </div>

    </div>
</nav>

<main class="page-container">

    <!-- Heading -->
    <div class="page-heading">

        <div class="heading-left">
            <div class="heading-icon">
                <i class="bi bi-heart-fill"></i>
            </div>

            <div>
                <h1>My Wishlist</h1>
                <p>Your saved products, all in one place.</p>

                <span class="item-count">
                    <i class="bi bi-bookmark-heart me-1"></i>
                    <?php echo $totalItems; ?>
                    <?php echo $totalItems === 1 ? 'Saved Item' : 'Saved Items'; ?>
                </span>
            </div>
        </div>

    </div>

    <?php if (isset($_GET['removed'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i>
            Product removed from your wishlist.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($totalItems > 0): ?>

        <!-- Search -->
        <div class="toolbar">
            <div class="search-wrap">
                <i class="bi bi-search"></i>
                <input
                    type="search"
                    id="wishlistSearch"
                    class="search-input"
                    placeholder="Search saved products..."
                    aria-label="Search saved products"
                >
            </div>
        </div>

        <!-- Products -->
        <div class="wishlist-grid" id="wishlistGrid">

            <?php foreach ($wishlistProducts as $row): ?>

                <?php
                    $title = $row['title'] ?? 'Untitled Product';
                    $category = $row['category'] ?? 'Other';
                    $image = $row['image'] ?? '';
                    $description = trim($row['description'] ?? '');
                    $shortDescription = mb_strimwidth($description, 0, 95, '...');

                    $imagePath = "../uploads/" . $image;
                ?>

                <article
                    class="product-card"
                    data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>"
                    data-category="<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>"
                >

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

                        <div class="heart-icon">
                            <i class="bi bi-heart-fill"></i>
                        </div>

                    </div>

                    <div class="product-content">

                        <div class="product-category">
                            <?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>
                        </div>

                        <h2 class="product-title">
                            <?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>
                        </h2>

                        <?php if ($shortDescription !== ''): ?>
                            <p class="product-description">
                                <?php echo htmlspecialchars($shortDescription, ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        <?php endif; ?>

                        <div class="product-price">
                            ₹<?php echo number_format((float)$row['price'], 2); ?>
                        </div>

                        <div class="card-actions">

                            <a
                                href="../products/product_details.php?id=<?php echo (int)$row['id']; ?>"
                                class="action-btn view-btn"
                            >
                                <i class="bi bi-eye"></i>
                                View Details
                            </a>

                            <a
                                href="remove_wishlist.php?id=<?php echo (int)$row['wishlist_id']; ?>"
                                class="action-btn remove-btn"
                                onclick="return confirm('Remove this product from your wishlist?');"
                            >
                                <i class="bi bi-heartbreak"></i>
                                Remove
                            </a>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

            <div class="no-results" id="noResults">
                <i class="bi bi-search"></i>
                <strong>No matching products</strong>
                <p class="mb-0 mt-2">Try searching with a different product name or category.</p>
            </div>

        </div>

    <?php else: ?>

        <!-- Empty Wishlist -->
        <div class="empty-state">

            <div class="empty-icon">
                <i class="bi bi-heart"></i>
            </div>

            <h2>Your Wishlist Is Empty</h2>

            <p>
                Found something you like? Save products to your wishlist
                and come back to them whenever you want.
            </p>

            <a href="../marketplace/index.php" class="nav-btn marketplace-btn">
                <i class="bi bi-shop"></i>
                Explore Marketplace
            </a>

        </div>

    <?php endif; ?>

</main>

<footer class="page-footer">
    Campus Marketplace &copy; <?php echo date('Y'); ?>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("wishlistSearch");
    const cards = document.querySelectorAll(".product-card");
    const noResults = document.getElementById("noResults");

    if (!searchInput) return;

    searchInput.addEventListener("input", function () {
        const query = this.value.trim().toLowerCase();
        let visible = 0;

        cards.forEach(function (card) {
            const title = (card.dataset.title || "").toLowerCase();
            const category = (card.dataset.category || "").toLowerCase();

            const matches = title.includes(query) || category.includes(query);

            card.classList.toggle("hidden-card", !matches);

            if (matches) visible++;
        });

        if (noResults) {
            noResults.style.display = visible === 0 ? "block" : "none";
        }
    });
});
</script>

</body>
</html>
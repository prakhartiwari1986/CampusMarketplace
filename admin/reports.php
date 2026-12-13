
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once("../config/database.php");

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* Dashboard Counts */

$countQueries = array(
    'totalUsers'         => "SELECT COUNT(*) AS total FROM users",
    'totalProducts'      => "SELECT COUNT(*) AS total FROM products",
    'totalAvailable'     => "SELECT COUNT(*) AS total FROM products WHERE status = 'Available'",
    'totalSold'          => "SELECT COUNT(*) AS total FROM products WHERE status = 'Sold'",
    'totalReviews'       => "SELECT COUNT(*) AS total FROM reviews",
    'totalWishlist'      => "SELECT COUNT(*) AS total FROM wishlist",
    'totalMessages'      => "SELECT COUNT(*) AS total FROM messages",
    'totalNotifications' => "SELECT COUNT(*) AS total FROM notifications"
);

$counts = array();

foreach ($countQueries as $key => $query) {
    $result = $conn->query($query);

    if (!$result) {
        error_log("Reports count query failed: " . $conn->error);
        die("Unable to load reports. Please check your database tables.");
    }

    $row = $result->fetch_assoc();
    $counts[$key] = (int)$row['total'];
    $result->free();
}

$totalUsers = $counts['totalUsers'];
$totalProducts = $counts['totalProducts'];
$totalAvailable = $counts['totalAvailable'];
$totalSold = $counts['totalSold'];
$totalReviews = $counts['totalReviews'];
$totalWishlist = $counts['totalWishlist'];
$totalMessages = $counts['totalMessages'];
$totalNotifications = $counts['totalNotifications'];

/* Latest Products */

$products = $conn->query("
    SELECT id, title, price, status, created_at
    FROM products
    ORDER BY id DESC
    LIMIT 10
");

if (!$products) {
    error_log("Latest products query failed: " . $conn->error);
    die("Unable to load the latest products.");
}

include("includes/header.php");
?>

<style>
.reports-page {
    padding: 28px;
    background: #f5f7fc;
    min-height: calc(100vh - 75px);
}

.reports-page,
.reports-page * {
    box-sizing: border-box;
}

.reports-page .page-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.reports-page .heading-left {
    display: flex;
    align-items: center;
    gap: 14px;
}

.reports-page .heading-icon {
    width: 52px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 15px;
    background: #e8efff;
    color: #2457d6;
    font-size: 22px;
}

.reports-page .page-heading h2 {
    margin: 0;
    color: #172b4d;
    font-size: 25px;
    font-weight: 750;
}

.reports-page .page-heading p {
    margin: 5px 0 0;
    color: #78869a;
    font-size: 13px;
}

.reports-page .report-card {
    height: 100%;
    padding: 21px;
    background: #fff;
    border: 1px solid #e9edf5;
    border-radius: 16px;
    box-shadow: 0 5px 24px rgba(31, 50, 90, .04);
    transition: transform .2s ease, box-shadow .2s ease;
}

.reports-page .report-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 9px 25px rgba(31, 50, 90, .08);
}

.reports-page .report-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 20px;
}

.reports-page .report-icon {
    width: 45px;
    height: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    font-size: 19px;
}

.reports-page .icon-blue {
    color: #2457d6;
    background: #e8efff;
}

.reports-page .icon-green {
    color: #16804a;
    background: #e4f8ed;
}

.reports-page .icon-cyan {
    color: #087e9c;
    background: #e2f7fc;
}

.reports-page .icon-red {
    color: #c43636;
    background: #ffebeb;
}

.reports-page .icon-orange {
    color: #a96700;
    background: #fff3d9;
}

.reports-page .icon-purple {
    color: #7047b8;
    background: #f0eaff;
}

.reports-page .icon-dark {
    color: #43536c;
    background: #edf0f5;
}

.reports-page .report-label {
    margin-bottom: 7px;
    color: #78869a;
    font-size: 13px;
    font-weight: 600;
}

.reports-page .report-value {
    color: #172b4d;
    font-size: 29px;
    line-height: 1.2;
    font-weight: 800;
    overflow-wrap: anywhere;
}

.reports-page .report-description {
    margin-top: 8px;
    color: #96a2b5;
    font-size: 12px;
}

.reports-page .section-card {
    margin-top: 28px;
    overflow: hidden;
    background: #fff;
    border: 1px solid #e9edf5;
    border-radius: 17px;
    box-shadow: 0 5px 24px rgba(31, 50, 90, .04);
}

.reports-page .section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 20px 24px;
    border-bottom: 1px solid #edf0f6;
}

.reports-page .section-header h4 {
    margin: 0;
    color: #172b4d;
    font-size: 17px;
    font-weight: 700;
}

.reports-page .section-header p {
    margin: 5px 0 0;
    color: #8793a7;
    font-size: 12px;
}

.reports-page .latest-badge {
    padding: 7px 11px;
    border-radius: 8px;
    background: #eef3ff;
    color: #2457d6;
    font-size: 12px;
    font-weight: 700;
}

.reports-page .section-body {
    padding: 24px;
}

.reports-page .table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #edf0f6;
    border-radius: 12px;
}

.reports-page .reports-table {
    width: 100%;
    min-width: 620px;
    margin: 0;
    border-collapse: collapse;
}

.reports-page .reports-table thead th {
    padding: 15px;
    background: #f7f9fd;
    border-bottom: 1px solid #e9edf5;
    color: #64748b;
    font-size: 11px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: .5px;
    white-space: nowrap;
}

.reports-page .reports-table tbody td {
    padding: 15px;
    border-bottom: 1px solid #edf0f6;
    color: #43536c;
    font-size: 13px;
    vertical-align: middle;
}

.reports-page .reports-table tbody tr:last-child td {
    border-bottom: none;
}

.reports-page .reports-table tbody tr:hover {
    background: #fafbff;
}

.reports-page .product-title {
    color: #172b4d;
    font-weight: 650;
}

.reports-page .product-id {
    display: block;
    margin-top: 4px;
    color: #96a2b5;
    font-size: 11px;
}

.reports-page .price {
    color: #172b4d;
    font-weight: 700;
    white-space: nowrap;
}

.reports-page .status-badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 750;
}

.reports-page .status-available {
    background: #e4f8ed;
    color: #16804a;
}

.reports-page .status-sold {
    background: #ffebeb;
    color: #c43636;
}

.reports-page .status-other {
    background: #edf0f5;
    color: #64748b;
}

.reports-page .date-text {
    color: #78869a;
    white-space: nowrap;
}

.reports-page .empty-state {
    padding: 35px 15px !important;
    text-align: center;
    color: #8793a7 !important;
}

.reports-page .export-section {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-top: 24px;
}

.reports-page .export-heading {
    width: 100%;
    margin-bottom: 2px;
    color: #172b4d;
    font-size: 15px;
    font-weight: 700;
}

.reports-page .export-description {
    width: 100%;
    margin-top: -8px;
    margin-bottom: 5px;
    color: #78869a;
    font-size: 12px;
}

.reports-page .export-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 12px 18px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 650;
    transition: .2s ease;
}

.reports-page .export-btn:hover {
    transform: translateY(-2px);
    filter: brightness(.96);
}

.reports-page .export-pdf {
    background: #ffebeb;
    color: #c43636;
}

.reports-page .export-excel {
    background: #e4f8ed;
    color: #16804a;
}

@media (max-width: 767px) {
    .reports-page {
        padding: 16px;
    }

    .reports-page .page-heading h2 {
        font-size: 21px;
    }

    .reports-page .section-body {
        padding: 16px;
    }

    .reports-page .report-card {
        padding: 17px;
    }

    .reports-page .report-value {
        font-size: 25px;
    }

    .reports-page .export-btn {
        flex: 1 1 150px;
    }
}
</style>

<?php include("includes/sidebar.php"); ?>

<div class="content flex-grow-1">

    <?php include("includes/navbar.php"); ?>

    <main class="reports-page">

        <div class="page-heading">
            <div class="heading-left">
                <div class="heading-icon">
                    <i class="fas fa-chart-line"></i>
                </div>

                <div>
                    <h2>Reports & Analytics</h2>
                    <p>Overview of your Campus Marketplace activity.</p>
                </div>
            </div>
        </div>

        <!-- Summary Cards -->

        <div class="row g-3">

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="report-card">
                    <div class="report-card-top">
                        <div class="report-icon icon-blue">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>

                    <div class="report-label">Total Users</div>
                    <div class="report-value"><?php echo number_format($totalUsers); ?></div>
                    <div class="report-description">Registered marketplace users</div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="report-card">
                    <div class="report-card-top">
                        <div class="report-icon icon-green">
                            <i class="fas fa-box"></i>
                        </div>
                    </div>

                    <div class="report-label">Total Products</div>
                    <div class="report-value"><?php echo number_format($totalProducts); ?></div>
                    <div class="report-description">All listed products</div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="report-card">
                    <div class="report-card-top">
                        <div class="report-icon icon-cyan">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>

                    <div class="report-label">Available Products</div>
                    <div class="report-value"><?php echo number_format($totalAvailable); ?></div>
                    <div class="report-description">Products marked available</div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="report-card">
                    <div class="report-card-top">
                        <div class="report-icon icon-red">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                    </div>

                    <div class="report-label">Sold Products</div>
                    <div class="report-value"><?php echo number_format($totalSold); ?></div>
                    <div class="report-description">Products marked sold</div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="report-card">
                    <div class="report-card-top">
                        <div class="report-icon icon-orange">
                            <i class="fas fa-star"></i>
                        </div>
                    </div>

                    <div class="report-label">Total Reviews</div>
                    <div class="report-value"><?php echo number_format($totalReviews); ?></div>
                    <div class="report-description">Reviews submitted by users</div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="report-card">
                    <div class="report-card-top">
                        <div class="report-icon icon-purple">
                            <i class="fas fa-heart"></i>
                        </div>
                    </div>

                    <div class="report-label">Wishlist Items</div>
                    <div class="report-value"><?php echo number_format($totalWishlist); ?></div>
                    <div class="report-description">Items saved to wishlists</div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="report-card">
                    <div class="report-card-top">
                        <div class="report-icon icon-dark">
                            <i class="fas fa-comments"></i>
                        </div>
                    </div>

                    <div class="report-label">Total Messages</div>
                    <div class="report-value"><?php echo number_format($totalMessages); ?></div>
                    <div class="report-description">Marketplace messages</div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="report-card">
                    <div class="report-card-top">
                        <div class="report-icon icon-blue">
                            <i class="fas fa-bell"></i>
                        </div>
                    </div>

                    <div class="report-label">Notifications</div>
                    <div class="report-value"><?php echo number_format($totalNotifications); ?></div>
                    <div class="report-description">Notifications created</div>
                </div>
            </div>

        </div>

        <!-- Latest Products -->

        <div class="section-card">

            <div class="section-header">
                <div>
                    <h4>
                        <i class="fas fa-clock me-2"></i>
                        Latest Products
                    </h4>

                    <p>Recently added products in the marketplace.</p>
                </div>

                <span class="latest-badge">Latest 10</span>
            </div>

            <div class="section-body">

                <div class="table-wrap">

                    <table class="reports-table">

                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Date Added</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if ($products->num_rows > 0): ?>

                                <?php while ($row = $products->fetch_assoc()): ?>

                                    <tr>
                                        <td>
                                            <span class="product-title">
                                                <?php echo e($row['title']); ?>
                                            </span>

                                            <span class="product-id">
                                                Product #<?php echo (int)$row['id']; ?>
                                            </span>
                                        </td>

                                        <td class="price">
                                            ₹<?php echo number_format((float)$row['price'], 2); ?>
                                        </td>

                                        <td>
                                            <?php
                                            $productStatus = (string)$row['status'];

                                            if (strcasecmp($productStatus, 'Available') === 0) {
                                                $statusClass = 'status-available';
                                            } elseif (strcasecmp($productStatus, 'Sold') === 0) {
                                                $statusClass = 'status-sold';
                                            } else {
                                                $statusClass = 'status-other';
                                            }
                                            ?>

                                            <span class="status-badge <?php echo $statusClass; ?>">
                                                <?php echo e($productStatus); ?>
                                            </span>
                                        </td>

                                        <td class="date-text">
                                            <?php
                                            echo !empty($row['created_at'])
                                                ? e(date("d M Y", strtotime($row['created_at'])))
                                                : 'N/A';
                                            ?>
                                        </td>
                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="4" class="empty-state">
                                        <i class="fas fa-box-open me-2"></i>
                                        No products have been added yet.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

        <!-- Export Options -->

        <div class="export-section">

            <div class="export-heading">Export Reports</div>

            <div class="export-description">
                Download your report using the available export options.
            </div>

            <a href="export_pdf.php" class="export-btn export-pdf">
                <i class="fas fa-file-pdf"></i>
                Export PDF
            </a>

            <a href="export_excel.php" class="export-btn export-excel">
                <i class="fas fa-file-excel"></i>
                Export Excel
            </a>

        </div>

    </main>

</div>

<?php
$products->free();
include("includes/footer.php");
?>

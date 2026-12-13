
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once("../config/database.php");

/* Dashboard statistics */
function getCount($conn, $sql) {
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? 0);
}

$totalUsers = getCount($conn, "SELECT COUNT(*) AS total FROM users");
$totalProducts = getCount($conn, "SELECT COUNT(*) AS total FROM products");
$totalWishlist = getCount($conn, "SELECT COUNT(*) AS total FROM wishlist");
$totalMessages = getCount($conn, "SELECT COUNT(*) AS total FROM messages");
$totalReviews = getCount($conn, "SELECT COUNT(*) AS total FROM reviews");
$totalNotifications = getCount($conn, "SELECT COUNT(*) AS total FROM notifications");

/* Recent users */
$recentUsers = mysqli_query(
    $conn,
    "SELECT fullname, email FROM users ORDER BY id DESC LIMIT 5"
);

/* Recent products */
$recentProducts = mysqli_query(
    $conn,
    "SELECT title, price, status FROM products ORDER BY id DESC LIMIT 5"
);

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Campus Marketplace</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

    <link rel="stylesheet" href="assets/admin.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --text-dark: #172033;
            --text-muted: #64748b;
            --page-bg: #f5f7fc;
            --border: #e8edf5;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            color: var(--text-dark);
            background: var(--page-bg);
        }

        .content {
            min-width: 0;
            min-height: 100vh;
            background: var(--page-bg);
        }

        .dashboard-container {
            max-width: 1600px;
            padding: 30px;
            margin: 0 auto;
        }

        .welcome-section {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 18px;
            margin-bottom: 28px;
        }

        .welcome-section h1 {
            margin: 0 0 8px;
            font-size: clamp(25px, 3vw, 32px);
            font-weight: 800;
            letter-spacing: -1px;
        }

        .welcome-section p {
            margin: 0;
            color: var(--text-muted);
            font-size: 14px;
        }

        .admin-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 15px;
            border: 1px solid #dce7ff;
            border-radius: 12px;
            background: #edf4ff;
            color: var(--primary-dark);
            font-size: 13px;
            font-weight: 700;
        }

        .stat-card {
            position: relative;
            height: 100%;
            min-height: 160px;
            overflow: hidden;
            border: 1px solid var(--border) !important;
            border-radius: 18px !important;
            background: #fff !important;
            color: var(--text-dark) !important;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.025);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.07);
        }

        .stat-card .card-body {
            padding: 23px;
        }

        .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
        }

        .stat-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 49px;
            height: 49px;
            border-radius: 14px;
            font-size: 21px;
        }

        .icon-blue {
            color: #2563eb;
            background: #eaf1ff;
        }

        .icon-green {
            color: #059669;
            background: #e6f8f0;
        }

        .icon-red {
            color: #e11d48;
            background: #fff0f3;
        }

        .icon-orange {
            color: #d97706;
            background: #fff5df;
        }

        .icon-purple {
            color: #7c3aed;
            background: #f1eaff;
        }

        .icon-cyan {
            color: #0891b2;
            background: #e2f8fc;
        }

        .stat-caption {
            color: var(--text-muted);
            font-size: 13px;
            font-weight: 600;
        }

        .stat-number {
            margin: 0;
            font-size: 31px;
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -1px;
        }

        .stat-description {
            margin-top: 7px;
            color: var(--text-muted);
            font-size: 12px;
        }

        .section-card {
            height: 100%;
            overflow: hidden;
            border: 1px solid var(--border);
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.025);
        }

        .section-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 21px 23px;
            border-bottom: 1px solid var(--border);
        }

        .section-card-header h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
        }

        .section-card-header .header-icon {
            margin-right: 8px;
            color: var(--primary);
        }

        .section-card-body {
            padding: 8px 23px;
        }

        .recent-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 17px 0;
            border-bottom: 1px solid #f0f3f8;
        }

        .recent-item:last-child {
            border-bottom: none;
        }

        .recent-avatar {
            display: flex;
            flex: 0 0 43px;
            align-items: center;
            justify-content: center;
            width: 43px;
            height: 43px;
            border-radius: 13px;
            background: #edf4ff;
            color: var(--primary);
            font-size: 17px;
        }

        .product-avatar {
            background: #e8f8ef;
            color: #059669;
        }

        .recent-info {
            min-width: 0;
            flex: 1;
        }

        .recent-info h3 {
            overflow-wrap: anywhere;
            margin: 0 0 5px;
            font-size: 14px;
            font-weight: 700;
        }

        .recent-info p {
            overflow-wrap: anywhere;
            margin: 0;
            color: var(--text-muted);
            font-size: 12px;
        }

        .product-price {
            flex-shrink: 0;
            color: var(--primary-dark);
            font-size: 14px;
            font-weight: 800;
        }

        .status-pill {
            display: inline-block;
            margin-top: 6px;
            padding: 4px 9px;
            border-radius: 30px;
            background: #f1f5f9;
            color: #475569;
            font-size: 11px;
            font-weight: 700;
        }

        .empty-state {
            padding: 35px 10px;
            color: var(--text-muted);
            text-align: center;
            font-size: 14px;
        }

        .empty-state i {
            display: block;
            margin-bottom: 12px;
            color: #94a3b8;
            font-size: 27px;
        }

        .dashboard-footer {
            padding: 22px 0 5px;
            color: var(--text-muted);
            font-size: 12px;
            text-align: center;
        }

        @media (max-width: 767px) {
            .dashboard-container {
                padding: 20px 14px;
            }

            .welcome-section {
                align-items: flex-start;
            }

            .stat-card .card-body {
                padding: 18px;
            }

            .stat-number {
                font-size: 27px;
            }

            .section-card-header {
                padding: 18px;
            }

            .section-card-body {
                padding: 5px 18px;
            }

            .product-price {
                font-size: 12px;
            }
        }
    </style>
</head>

<body>

<div class="d-flex">

    <?php include("includes/sidebar.php"); ?>

    <main class="content flex-grow-1">

        <?php include("includes/navbar.php"); ?>

        <div class="dashboard-container">

            <!-- Page heading -->
            <div class="welcome-section">
                <div>
                    <h1>Admin Dashboard</h1>
                    <p>Overview of your Campus Marketplace platform.</p>
                </div>

                <div class="admin-label">
                    <i class="fa-solid fa-shield-halved"></i>
                    Administrator Panel
                </div>
            </div>

            <!-- Statistics -->
            <div class="row g-4 mb-4">

                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="card stat-card">
                        <div class="card-body">
                            <div class="stat-top">
                                <span class="stat-caption">Total Users</span>
                                <div class="stat-icon icon-blue">
                                    <i class="fa-solid fa-users"></i>
                                </div>
                            </div>
                            <h2 class="stat-number"><?php echo $totalUsers; ?></h2>
                            <div class="stat-description">Registered platform users</div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="card stat-card">
                        <div class="card-body">
                            <div class="stat-top">
                                <span class="stat-caption">Total Products</span>
                                <div class="stat-icon icon-green">
                                    <i class="fa-solid fa-box-open"></i>
                                </div>
                            </div>
                            <h2 class="stat-number"><?php echo $totalProducts; ?></h2>
                            <div class="stat-description">Products listed by users</div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="card stat-card">
                        <div class="card-body">
                            <div class="stat-top">
                                <span class="stat-caption">Wishlist Items</span>
                                <div class="stat-icon icon-red">
                                    <i class="fa-solid fa-heart"></i>
                                </div>
                            </div>
                            <h2 class="stat-number"><?php echo $totalWishlist; ?></h2>
                            <div class="stat-description">Items saved by users</div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="card stat-card">
                        <div class="card-body">
                            <div class="stat-top">
                                <span class="stat-caption">Total Messages</span>
                                <div class="stat-icon icon-orange">
                                    <i class="fa-solid fa-comments"></i>
                                </div>
                            </div>
                            <h2 class="stat-number"><?php echo $totalMessages; ?></h2>
                            <div class="stat-description">Marketplace conversations</div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="card stat-card">
                        <div class="card-body">
                            <div class="stat-top">
                                <span class="stat-caption">Total Reviews</span>
                                <div class="stat-icon icon-purple">
                                    <i class="fa-solid fa-star"></i>
                                </div>
                            </div>
                            <h2 class="stat-number"><?php echo $totalReviews; ?></h2>
                            <div class="stat-description">Reviews submitted by users</div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="card stat-card">
                        <div class="card-body">
                            <div class="stat-top">
                                <span class="stat-caption">Notifications</span>
                                <div class="stat-icon icon-cyan">
                                    <i class="fa-solid fa-bell"></i>
                                </div>
                            </div>
                            <h2 class="stat-number"><?php echo $totalNotifications; ?></h2>
                            <div class="stat-description">Notifications created</div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Recent activity -->
            <div class="row g-4">

                <!-- Recent users -->
                <div class="col-12 col-xl-6">
                    <section class="section-card">

                        <div class="section-card-header">
                            <h2>
                                <i class="fa-solid fa-user-group header-icon"></i>
                                Recent Users
                            </h2>
                            <span class="status-pill">Latest 5</span>
                        </div>

                        <div class="section-card-body">

                            <?php if ($recentUsers && mysqli_num_rows($recentUsers) > 0): ?>

                                <?php while ($row = mysqli_fetch_assoc($recentUsers)): ?>
                                    <div class="recent-item">

                                        <div class="recent-avatar">
                                            <i class="fa-solid fa-user"></i>
                                        </div>

                                        <div class="recent-info">
                                            <h3><?php echo e($row['fullname']); ?></h3>
                                            <p><?php echo e($row['email']); ?></p>
                                        </div>

                                    </div>
                                <?php endwhile; ?>

                            <?php else: ?>

                                <div class="empty-state">
                                    <i class="fa-regular fa-user"></i>
                                    No users found yet.
                                </div>

                            <?php endif; ?>

                        </div>
                    </section>
                </div>

                <!-- Recent products -->
                <div class="col-12 col-xl-6">
                    <section class="section-card">

                        <div class="section-card-header">
                            <h2>
                                <i class="fa-solid fa-box header-icon"></i>
                                Recent Products
                            </h2>
                            <span class="status-pill">Latest 5</span>
                        </div>

                        <div class="section-card-body">

                            <?php if ($recentProducts && mysqli_num_rows($recentProducts) > 0): ?>

                                <?php while ($row = mysqli_fetch_assoc($recentProducts)): ?>
                                    <div class="recent-item">

                                        <div class="recent-avatar product-avatar">
                                            <i class="fa-solid fa-tag"></i>
                                        </div>

                                        <div class="recent-info">
                                            <h3><?php echo e($row['title']); ?></h3>
                                            <p>
                                                Status:
                                                <?php echo e($row['status'] ?? 'Unknown'); ?>
                                            </p>
                                        </div>

                                        <div class="product-price">
                                            ₹<?php echo number_format((float)$row['price'], 2); ?>
                                        </div>

                                    </div>
                                <?php endwhile; ?>

                            <?php else: ?>

                                <div class="empty-state">
                                    <i class="fa-solid fa-box-open"></i>
                                    No products found yet.
                                </div>

                            <?php endif; ?>

                        </div>
                    </section>
                </div>

            </div>

            <div class="dashboard-footer">
                Campus Marketplace Admin Panel &copy; <?php echo date("Y"); ?>
            </div>

        </div>

    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

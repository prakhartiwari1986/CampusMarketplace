
<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once("../config/database.php");

$user_id = (int) $_SESSION['id'];
$name = $_SESSION['name'] ?? 'User';

// Reusable count helper
function getCount($conn, $sql, $user_id)
{
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        error_log("Dashboard query prepare failed: " . $conn->error);
        return 0;
    }

    $stmt->bind_param("i", $user_id);

    if (!$stmt->execute()) {
        error_log("Dashboard query failed: " . $stmt->error);
        $stmt->close();
        return 0;
    }

    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $count = (int) ($row['total'] ?? 0);

    $stmt->close();

    return $count;
}

// Dashboard statistics
$productCount = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM products WHERE user_id = ?",
    $user_id
);

$wishlistCount = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM wishlist WHERE user_id = ?",
    $user_id
);

$messageCount = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM messages WHERE receiver_id = ?",
    $user_id
);

$reviewCount = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM reviews WHERE seller_id = ?",
    $user_id
);

$notificationCount = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0",
    $user_id
);

$firstName = preg_split('/\s+/', trim($name))[0] ?? 'User';
$initial = strtoupper(substr($firstName, 0, 1));
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Campus Marketplace</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

    <link rel="stylesheet" href="../assets/dashboard.css">

    <style>
        :root {
            --primary: #3157d5;
            --dark: #172554;
            --muted: #64748b;
            --page-bg: #f5f7fc;
        }

        body {
            margin: 0;
            background: var(--page-bg);
            color: #1e293b;
            font-family: "Segoe UI", Arial, sans-serif;
        }

        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e8edf5;
            padding: 16px 0;
        }

        .brand {
            color: var(--dark);
            text-decoration: none;
            font-weight: 750;
            font-size: 21px;
        }

        .brand i {
            color: var(--primary);
            margin-right: 8px;
        }

        .user-avatar {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #e8edff;
            color: var(--primary);
            font-weight: 700;
            font-size: 18px;
        }

        .main-content {
            padding-top: 32px;
            padding-bottom: 45px;
        }

        .welcome-title {
            font-size: clamp(25px, 3vw, 32px);
            font-weight: 750;
            color: var(--dark);
            letter-spacing: -0.5px;
        }

        .muted-text {
            color: var(--muted);
        }

        .welcome-banner {
            background: linear-gradient(120deg, #3157d5, #657fee);
            color: #ffffff;
            border-radius: 20px;
            padding: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(49, 87, 213, 0.15);
        }

        .welcome-banner h2 {
            font-size: 27px;
            font-weight: 750;
        }

        .welcome-banner p {
            color: #edf1ff;
            max-width: 540px;
            margin-bottom: 20px;
        }

        .banner-icon {
            position: absolute;
            right: 45px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 100px;
            opacity: 0.15;
        }

        .section-heading {
            font-size: 20px;
            font-weight: 750;
            color: var(--dark);
        }

        .stat-card {
            height: 100%;
            background: white;
            border: 1px solid #e9edf5;
            border-radius: 16px;
            padding: 22px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(30, 41, 59, 0.07);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            font-size: 20px;
            margin-bottom: 18px;
        }

        .icon-blue {
            background: #e8edff;
            color: #3157d5;
        }

        .icon-red {
            background: #ffe8ec;
            color: #dc3545;
        }

        .icon-green {
            background: #e1f8eb;
            color: #198754;
        }

        .icon-orange {
            background: #fff0d9;
            color: #d97706;
        }

        .stat-number {
            font-size: 31px;
            font-weight: 750;
            color: var(--dark);
            line-height: 1.2;
        }

        .stat-label {
            color: var(--muted);
            margin-top: 6px;
            font-size: 14px;
        }

        .action-card {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px;
            background: white;
            border: 1px solid #e9edf5;
            border-radius: 14px;
            text-decoration: none;
            color: inherit;
            height: 100%;
            transition: 0.2s;
        }

        .action-card:hover {
            border-color: #b9c7ff;
            box-shadow: 0 7px 18px rgba(30, 41, 59, 0.06);
            transform: translateY(-2px);
            color: var(--primary);
        }

        .action-icon {
            width: 46px;
            height: 46px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: #edf1ff;
            color: var(--primary);
            font-size: 19px;
        }

        .action-title {
            font-weight: 700;
            margin-bottom: 4px;
        }

        .action-description {
            font-size: 12px;
            color: var(--muted);
            margin: 0;
        }

        .action-arrow {
            margin-left: auto;
            color: #94a3b8;
        }

        .footer {
            text-align: center;
            padding: 18px;
            color: var(--muted);
            font-size: 13px;
        }

        @media (max-width: 767px) {
            .main-content {
                padding-top: 22px;
            }

            .welcome-banner {
                padding: 24px;
            }

            .banner-icon {
                right: 15px;
                font-size: 65px;
            }

            .welcome-banner h2 {
                font-size: 23px;
            }

            .stat-card {
                padding: 17px;
            }

            .stat-number {
                font-size: 27px;
            }
        }
    </style>
</head>

<body>

<!-- Top Navigation -->
<nav class="topbar">
    <div class="container d-flex justify-content-between align-items-center">

        <a href="dashboard.php" class="brand">
            <i class="fa-solid fa-store"></i>
            Campus Marketplace
        </a>

        <div class="d-flex align-items-center gap-2">
            <div class="user-avatar">
                <?php echo htmlspecialchars($initial); ?>
            </div>

            <div class="d-none d-sm-block">
                <div class="fw-bold">
                    <?php echo htmlspecialchars($name); ?>
                </div>
                <small class="muted-text">Marketplace Member</small>
            </div>
        </div>

    </div>
</nav>

<main class="container main-content">

    <!-- Page Heading -->
    <div class="mb-4">
        <h1 class="welcome-title">
            Dashboard Overview
        </h1>

        <p class="muted-text mb-0">
            Manage your products, messages and campus activity in one place.
        </p>
    </div>

    <!-- Welcome Banner -->
    <section class="welcome-banner mb-4">

        <i class="fa-solid fa-bag-shopping banner-icon"></i>

        <h2>
            Welcome back, <?php echo htmlspecialchars($firstName); ?>!
        </h2>

        <p>
            Your campus marketplace is ready. Add a product, explore listings,
            or check your latest messages and notifications.
        </p>

        <a href="../products/add_product.php"
           class="btn btn-light fw-semibold">

            <i class="fa-solid fa-plus me-2"></i>
            Add New Product
        </a>

    </section>

    <!-- Statistics -->
    <section class="mb-5">

        <h2 class="section-heading mb-3">
            Your Activity
        </h2>

        <div class="row g-3">

            <div class="col-6 col-lg-3">
                <div class="stat-card">

                    <div class="stat-icon icon-blue">
                        <i class="fa-solid fa-box"></i>
                    </div>

                    <div class="stat-number">
                        <?php echo $productCount; ?>
                    </div>

                    <div class="stat-label">My Products</div>

                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="stat-card">

                    <div class="stat-icon icon-red">
                        <i class="fa-solid fa-heart"></i>
                    </div>

                    <div class="stat-number">
                        <?php echo $wishlistCount; ?>
                    </div>

                    <div class="stat-label">Wishlist Items</div>

                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="stat-card">

                    <div class="stat-icon icon-green">
                        <i class="fa-solid fa-comments"></i>
                    </div>

                    <div class="stat-number">
                        <?php echo $messageCount; ?>
                    </div>

                    <div class="stat-label">Received Messages</div>

                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="stat-card">

                    <div class="stat-icon icon-orange">
                        <i class="fa-solid fa-star"></i>
                    </div>

                    <div class="stat-number">
                        <?php echo $reviewCount; ?>
                    </div>

                    <div class="stat-label">Seller Reviews</div>

                </div>
            </div>

        </div>

    </section>

    <!-- Quick Actions -->
    <section class="mb-5">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="section-heading mb-0">Quick Actions</h2>

            <span class="muted-text small">Choose an option</span>
        </div>

        <div class="row g-3">

            <div class="col-md-6 col-lg-4">
                <a href="../products/add_product.php" class="action-card">

                    <div class="action-icon">
                        <i class="fa-solid fa-plus"></i>
                    </div>

                    <div>
                        <div class="action-title">Add Product</div>
                        <p class="action-description">List a new item for sale</p>
                    </div>

                    <i class="fa-solid fa-chevron-right action-arrow"></i>
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="../products/my_products.php" class="action-card">

                    <div class="action-icon">
                        <i class="fa-solid fa-box-open"></i>
                    </div>

                    <div>
                        <div class="action-title">My Products</div>
                        <p class="action-description">Manage your listings</p>
                    </div>

                    <i class="fa-solid fa-chevron-right action-arrow"></i>
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="../marketplace/index.php" class="action-card">

                    <div class="action-icon">
                        <i class="fa-solid fa-store"></i>
                    </div>

                    <div>
                        <div class="action-title">Marketplace</div>
                        <p class="action-description">Explore available items</p>
                    </div>

                    <i class="fa-solid fa-chevron-right action-arrow"></i>
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="../wishlist/my_wishlist.php" class="action-card">

                    <div class="action-icon">
                        <i class="fa-solid fa-heart"></i>
                    </div>

                    <div>
                        <div class="action-title">My Wishlist</div>
                        <p class="action-description">View your saved items</p>
                    </div>

                    <i class="fa-solid fa-chevron-right action-arrow"></i>
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="../chat/conversations.php" class="action-card">

                    <div class="action-icon">
                        <i class="fa-solid fa-message"></i>
                    </div>

                    <div>
                        <div class="action-title">My Chats</div>
                        <p class="action-description">View your conversations</p>
                    </div>

                    <i class="fa-solid fa-chevron-right action-arrow"></i>
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="../notifications/index.php" class="action-card">

                    <div class="action-icon">
                        <i class="fa-solid fa-bell"></i>
                    </div>

                    <div>
                        <div class="action-title">Notifications</div>
                        <p class="action-description">
                            <?php echo $notificationCount; ?> unread notification(s)
                        </p>
                    </div>

                    <i class="fa-solid fa-chevron-right action-arrow"></i>
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="../profile/profile.php" class="action-card">

                    <div class="action-icon">
                        <i class="fa-solid fa-user"></i>
                    </div>

                    <div>
                        <div class="action-title">My Profile</div>
                        <p class="action-description">View and update your profile</p>
                    </div>

                    <i class="fa-solid fa-chevron-right action-arrow"></i>
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="../reviews/seller_reviews.php?seller=<?php echo $user_id; ?>"
                   class="action-card">

                    <div class="action-icon">
                        <i class="fa-solid fa-star"></i>
                    </div>

                    <div>
                        <div class="action-title">My Reviews</div>
                        <p class="action-description">See feedback from buyers</p>
                    </div>

                    <i class="fa-solid fa-chevron-right action-arrow"></i>
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="../auth/logout.php" class="action-card">

                    <div class="action-icon"
                         style="background:#ffe8ec;color:#dc3545;">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </div>

                    <div>
                        <div class="action-title">Logout</div>
                        <p class="action-description">Sign out of your account</p>
                    </div>

                    <i class="fa-solid fa-chevron-right action-arrow"></i>
                </a>
            </div>

        </div>

    </section>

</main>

<footer class="footer">
    &copy; <?php echo date("Y"); ?> Campus Marketplace.
    Made for your campus community.
</footer>

</body>
</html>

<?php
$conn->close();
?>

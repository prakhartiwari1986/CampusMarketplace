
<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once("../config/database.php");

$user_id = (int)$_SESSION['id'];

/* User Details */
$stmt = $conn->prepare("
    SELECT id, fullname, email, phone, profile_photo
    FROM users
    WHERE id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}

/* Products Posted */
$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM products
    WHERE user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$productCount = (int)$stmt->get_result()->fetch_assoc()['total'];

/* Wishlist Count */
$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM wishlist
    WHERE user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$wishlistCount = (int)$stmt->get_result()->fetch_assoc()['total'];

/* Average Rating */
$stmt = $conn->prepare("
    SELECT AVG(rating) AS avg_rating, COUNT(*) AS total_reviews
    FROM reviews
    WHERE seller_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$rating = $stmt->get_result()->fetch_assoc();

$averageRating = $rating['avg_rating'] !== null
    ? number_format((float)$rating['avg_rating'], 1)
    : '0.0';

$totalReviews = (int)$rating['total_reviews'];

/* Profile Photo */
$photoName = basename(trim((string)($user['profile_photo'] ?? '')));
$photoPath = __DIR__ . '/../assets/profile/' . $photoName;

$hasPhoto = $photoName !== ''
    && is_file($photoPath)
    && preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $photoName);

$profilePhoto = $hasPhoto
    ? '../assets/profile/' . rawurlencode($photoName)
    : '';

$initial = strtoupper(
    substr(trim((string)($user['fullname'] ?? 'U')), 0, 1)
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

    <title>My Profile | Campus Marketplace</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --background: #f4f7fb;
            --text: #172554;
            --muted: #64748b;
            --border: #e5eaf2;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: Arial, Helvetica, sans-serif;
        }

        .navbar-custom {
            background: #fff;
            border-bottom: 1px solid var(--border);
            padding: 15px 0;
        }

        .brand {
            color: var(--primary);
            font-size: 21px;
            font-weight: 800;
            text-decoration: none;
        }

        .page-wrapper {
            max-width: 1000px;
            margin: 35px auto;
            padding: 0 18px 40px;
        }

        .page-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 24px;
        }

        .page-heading h1 {
            font-size: 28px;
            font-weight: 800;
            margin: 0 0 6px;
        }

        .page-heading p {
            color: var(--muted);
            margin: 0;
            font-size: 14px;
        }

        .profile-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 8px 28px rgba(15, 23, 42, .04);
        }

        .profile-banner {
            height: 155px;
            background: linear-gradient(120deg, #1d4ed8, #60a5fa);
            position: relative;
        }

        .profile-main {
            padding: 0 35px 32px;
        }

        .avatar-wrap {
            margin-top: -65px;
            position: relative;
            width: 130px;
            height: 130px;
            margin-bottom: 16px;
        }

        .profile-photo,
        .avatar-placeholder {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            border: 5px solid #fff;
            object-fit: cover;
            box-shadow: 0 5px 18px rgba(15, 23, 42, .12);
        }

        .avatar-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #dbeafe;
            color: var(--primary);
            font-size: 48px;
            font-weight: 800;
        }

        .profile-name {
            font-size: 26px;
            font-weight: 800;
            margin-bottom: 7px;
            overflow-wrap: anywhere;
        }

        .profile-email {
            color: var(--muted);
            overflow-wrap: anywhere;
            margin-bottom: 8px;
        }

        .verified-note {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #eff6ff;
            color: #1d4ed8;
            border-radius: 20px;
            padding: 6px 11px;
            font-size: 12px;
            font-weight: 700;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
            margin-top: 25px;
        }

        .contact-item {
            border: 1px solid var(--border);
            background: #f8fafc;
            border-radius: 12px;
            padding: 16px;
            min-width: 0;
        }

        .contact-label {
            font-size: 12px;
            color: var(--muted);
            margin-bottom: 8px;
        }

        .contact-value {
            font-size: 15px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .section-title {
            font-size: 18px;
            font-weight: 800;
            margin: 28px 0 16px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 15px;
        }

        .stat-card {
            padding: 20px 12px;
            border: 1px solid var(--border);
            border-radius: 14px;
            text-align: center;
            background: #fff;
        }

        .stat-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            margin: 0 auto 12px;
            background: #dbeafe;
            color: var(--primary);
            font-size: 21px;
        }

        .stat-value {
            font-size: 25px;
            font-weight: 800;
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--muted);
            font-size: 13px;
        }

        .review-note {
            color: var(--muted);
            font-size: 12px;
            margin-top: 7px;
        }

        .actions-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 22px;
            margin-top: 22px;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .action-btn {
            min-height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 12px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            transition: .2s;
        }

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .action-outline {
            color: var(--primary);
            background: #fff;
            border: 1px solid #bfdbfe;
        }

        .action-outline:hover {
            background: #eff6ff;
        }

        .btn-warning {
            color: #713f12;
        }

        @media (max-width: 600px) {
            .page-wrapper {
                margin-top: 24px;
                padding-left: 12px;
                padding-right: 12px;
            }

            .page-heading h1 {
                font-size: 24px;
            }

            .profile-banner {
                height: 120px;
            }

            .profile-main {
                padding: 0 18px 24px;
            }

            .avatar-wrap {
                width: 110px;
                height: 110px;
                margin-top: -55px;
            }

            .profile-photo,
            .avatar-placeholder {
                width: 110px;
                height: 110px;
            }

            .profile-name {
                font-size: 23px;
            }

            .contact-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                gap: 8px;
            }

            .stat-card {
                padding: 15px 5px;
            }

            .stat-value {
                font-size: 21px;
            }

            .stat-label {
                font-size: 11px;
            }

            .actions-card {
                padding: 16px;
            }

            .actions-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<nav class="navbar-custom">
    <div class="container d-flex align-items-center justify-content-between gap-3">
        <a href="../index.php" class="brand">
            <i class="bi bi-shop-window"></i>
            Campus Marketplace
        </a>

        <a href="../dashboard/dashboard.php"
           class="btn btn-outline-primary btn-sm">
            <i class="bi bi-speedometer2"></i>
            Dashboard
        </a>
    </div>
</nav>

<main class="page-wrapper">

    <div class="page-heading">
        <div>
            <h1><i class="bi bi-person-circle text-primary"></i> My Profile</h1>
            <p>Manage your account and view your marketplace activity.</p>
        </div>
    </div>

    <section class="profile-card">

        <div class="profile-banner"></div>

        <div class="profile-main">

            <div class="avatar-wrap">
                <?php if ($hasPhoto): ?>
                    <img src="<?php echo e($profilePhoto); ?>"
                         alt="Profile photo"
                         class="profile-photo">
                <?php else: ?>
                    <div class="avatar-placeholder">
                        <?php echo e($initial); ?>
                    </div>
                <?php endif; ?>
            </div>

            <h2 class="profile-name">
                <?php echo e($user['fullname']); ?>
            </h2>

            <p class="profile-email">
                <i class="bi bi-envelope"></i>
                <?php echo e($user['email']); ?>
            </p>

            <span class="verified-note">
                <i class="bi bi-person-check-fill"></i>
                Marketplace Member
            </span>

            <div class="contact-grid">

                <div class="contact-item">
                    <div class="contact-label">
                        <i class="bi bi-person"></i> Full Name
                    </div>
                    <div class="contact-value">
                        <?php echo e($user['fullname']); ?>
                    </div>
                </div>

                <div class="contact-item">
                    <div class="contact-label">
                        <i class="bi bi-telephone"></i> Phone Number
                    </div>
                    <div class="contact-value">
                        <?php
                        echo trim((string)($user['phone'] ?? '')) !== ''
                            ? e($user['phone'])
                            : 'Not provided';
                        ?>
                    </div>
                </div>

                <div class="contact-item">
                    <div class="contact-label">
                        <i class="bi bi-envelope"></i> Email Address
                    </div>
                    <div class="contact-value">
                        <?php echo e($user['email']); ?>
                    </div>
                </div>

                <div class="contact-item">
                    <div class="contact-label">
                        <i class="bi bi-shield-lock"></i> Account
                    </div>
                    <div class="contact-value">Active Session</div>
                </div>

            </div>

        </div>
    </section>

    <h3 class="section-title">Your Marketplace Activity</h3>

    <section class="stats-grid">

        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-box-seam"></i>
            </div>
            <div class="stat-value"><?php echo $productCount; ?></div>
            <div class="stat-label">Products Posted</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-heart"></i>
            </div>
            <div class="stat-value"><?php echo $wishlistCount; ?></div>
            <div class="stat-label">Wishlist Items</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-star-fill"></i>
            </div>
            <div class="stat-value"><?php echo e($averageRating); ?> / 5</div>
            <div class="stat-label">Average Rating</div>
            <div class="review-note">
                <?php echo $totalReviews; ?>
                <?php echo $totalReviews === 1 ? 'review' : 'reviews'; ?>
            </div>
        </div>

    </section>

    <section class="actions-card">

        <h3 class="section-title mt-0">Account Settings</h3>

        <div class="actions-grid">

            <a href="edit_profile.php" class="action-btn btn btn-primary">
                <i class="bi bi-pencil-square"></i>
                Edit Profile
            </a>

            <a href="change_password.php" class="action-btn btn btn-warning">
                <i class="bi bi-lock"></i>
                Change Password
            </a>

            <a href="upload_photo.php" class="action-btn action-outline">
                <i class="bi bi-camera"></i>
                Upload Profile Photo
            </a>

            <a href="../dashboard/dashboard.php" class="action-btn action-outline">
                <i class="bi bi-arrow-left"></i>
                Back to Dashboard
            </a>

        </div>

    </section>

</main>

</body>
</html>

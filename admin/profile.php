
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once("../config/database.php");

$admin_id = (int) $_SESSION['admin_id'];

$stmt = $conn->prepare(
    "SELECT * FROM users WHERE id = ? AND role = 'admin' LIMIT 1"
);

$stmt->bind_param("i", $admin_id);
$stmt->execute();

$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    http_response_code(403);
    exit("Admin account not found or access denied.");
}

$admin = $result->fetch_assoc();
$stmt->close();

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$fullName = $admin['fullname'] ?? 'Administrator';
$email = $admin['email'] ?? '';
$phone = $admin['phone'] ?? '';
$role = $admin['role'] ?? 'admin';

$joinedOn = 'Not available';

if (!empty($admin['created_at'])) {
    $timestamp = strtotime($admin['created_at']);

    if ($timestamp !== false) {
        $joinedOn = date("d M Y", $timestamp);
    }
}

/*
 * Only display a profile photo if its filename is a simple filename
 * and the file exists in the expected uploads folder.
 */
$photoName = basename((string)($admin['profile_photo'] ?? ''));
$photoPath = "../uploads/" . $photoName;

$hasPhoto = (
    $photoName !== '' &&
    $photoName === (string)($admin['profile_photo'] ?? '') &&
    is_file($photoPath) &&
    in_array(
        strtolower(pathinfo($photoName, PATHINFO_EXTENSION)),
        ['jpg', 'jpeg', 'png', 'webp', 'gif'],
        true
    )
);

include("includes/header.php");
?>

<style>
    :root {
        --profile-primary: #2563eb;
        --profile-primary-dark: #1d4ed8;
        --profile-text: #172033;
        --profile-muted: #64748b;
        --profile-border: #e8edf5;
        --profile-bg: #f5f7fc;
    }

    body {
        background: var(--profile-bg);
    }

    .profile-page {
        width: 100%;
        min-width: 0;
        padding: 28px;
    }

    .profile-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 25px;
    }

    .profile-heading h1 {
        margin: 0 0 8px;
        color: var(--profile-text);
        font-size: clamp(25px, 3vw, 32px);
        font-weight: 800;
        letter-spacing: -1px;
    }

    .profile-heading p {
        margin: 0;
        color: var(--profile-muted);
        font-size: 14px;
    }

    .profile-breadcrumb {
        color: var(--profile-muted);
        font-size: 13px;
    }

    .profile-breadcrumb i {
        margin: 0 8px;
        color: #94a3b8;
    }

    .profile-card {
        overflow: hidden;
        border: 1px solid var(--profile-border);
        border-radius: 20px;
        background: #fff;
        box-shadow: 0 6px 24px rgba(15, 23, 42, 0.035);
    }

    .profile-cover {
        position: relative;
        height: 170px;
        background:
            radial-gradient(circle at 80% 20%, rgba(255,255,255,.25), transparent 25%),
            linear-gradient(120deg, #1d4ed8, #3b82f6 65%, #60a5fa);
    }

    .profile-cover::after {
        position: absolute;
        right: -35px;
        bottom: -100px;
        width: 250px;
        height: 250px;
        border: 35px solid rgba(255,255,255,.10);
        border-radius: 50%;
        content: "";
    }

    .profile-main {
        padding: 0 32px 32px;
    }

    .profile-identity {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        margin-top: -66px;
        position: relative;
        z-index: 1;
    }

    .profile-person {
        display: flex;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 20px;
    }

    .profile-photo-wrap {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 132px;
        height: 132px;
        overflow: hidden;
        border: 5px solid #fff;
        border-radius: 24px;
        background: #eaf1ff;
        box-shadow: 0 5px 20px rgba(15, 23, 42, .10);
    }

    .profile-photo {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .profile-photo-placeholder {
        color: var(--profile-primary);
        font-size: 48px;
    }

    .profile-person-info {
        padding-bottom: 8px;
    }

    .profile-person-info h2 {
        margin: 0 0 8px;
        color: var(--profile-text);
        font-size: 24px;
        font-weight: 800;
        overflow-wrap: anywhere;
    }

    .profile-person-info p {
        margin: 0;
        color: var(--profile-muted);
        font-size: 13px;
        overflow-wrap: anywhere;
    }

    .role-badge {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 13px;
        border: 1px solid #dbe7ff;
        border-radius: 30px;
        background: #edf4ff;
        color: var(--profile-primary-dark);
        font-size: 12px;
        font-weight: 700;
    }

    .profile-divider {
        height: 1px;
        margin: 30px 0;
        background: var(--profile-border);
    }

    .details-heading {
        margin-bottom: 20px;
        color: var(--profile-text);
        font-size: 17px;
        font-weight: 800;
    }

    .details-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .detail-item {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        min-width: 0;
        padding: 19px;
        border: 1px solid var(--profile-border);
        border-radius: 14px;
        background: #fff;
    }

    .detail-icon {
        display: flex;
        flex: 0 0 43px;
        align-items: center;
        justify-content: center;
        width: 43px;
        height: 43px;
        border-radius: 12px;
        background: #edf4ff;
        color: var(--profile-primary);
        font-size: 17px;
    }

    .detail-label {
        margin: 2px 0 7px;
        color: var(--profile-muted);
        font-size: 12px;
        font-weight: 600;
    }

    .detail-value {
        margin: 0;
        color: var(--profile-text);
        font-size: 14px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .profile-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 28px;
    }

    .profile-actions .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        padding: 12px 18px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 700;
    }

    .profile-actions .btn-primary {
        border-color: var(--profile-primary);
        background: var(--profile-primary);
    }

    .profile-actions .btn-primary:hover {
        border-color: var(--profile-primary-dark);
        background: var(--profile-primary-dark);
    }

    .profile-actions .btn-password {
        border: 1px solid #f5d48a;
        background: #fff8e6;
        color: #9a6700;
    }

    .profile-actions .btn-password:hover {
        background: #ffefc2;
    }

    .profile-footer {
        margin-top: 22px;
        color: var(--profile-muted);
        font-size: 12px;
        text-align: center;
    }

    @media (max-width: 767px) {
        .profile-page {
            padding: 18px 13px;
        }

        .profile-cover {
            height: 125px;
        }

        .profile-main {
            padding: 0 18px 22px;
        }

        .profile-identity {
            margin-top: -50px;
            align-items: flex-start;
        }

        .profile-person {
            align-items: flex-start;
            gap: 13px;
        }

        .profile-photo-wrap {
            width: 100px;
            height: 100px;
            border-radius: 20px;
        }

        .profile-person-info {
            padding-top: 55px;
        }

        .profile-person-info h2 {
            font-size: 19px;
        }

        .details-grid {
            grid-template-columns: 1fr;
        }

        .profile-actions {
            flex-direction: column;
        }

        .profile-actions .btn {
            width: 100%;
        }
    }

    @media (max-width: 420px) {
        .profile-person {
            flex-direction: column;
        }

        .profile-person-info {
            padding-top: 0;
        }
    }
</style>

<?php include("includes/sidebar.php"); ?>

<div class="content flex-grow-1">

    <?php include("includes/navbar.php"); ?>

    <main class="profile-page">

        <div class="profile-heading">
            <div>
                <h1>Admin Profile</h1>
                <p>View your administrator account information.</p>
            </div>

            <div class="profile-breadcrumb">
                <i class="fas fa-house"></i> Dashboard
                <i class="fas fa-chevron-right"></i> Profile
            </div>
        </div>

        <section class="profile-card">

            <div class="profile-cover"></div>

            <div class="profile-main">

                <div class="profile-identity">

                    <div class="profile-person">

                        <div class="profile-photo-wrap">
                            <?php if ($hasPhoto): ?>
                                <img
                                    src="<?php echo e($photoPath); ?>"
                                    alt="Admin profile photo"
                                    class="profile-photo">
                            <?php else: ?>
                                <i class="fas fa-user-shield profile-photo-placeholder"
                                   aria-hidden="true"></i>
                            <?php endif; ?>
                        </div>

                        <div class="profile-person-info">
                            <h2><?php echo e($fullName); ?></h2>
                            <p>
                                <i class="far fa-envelope me-2"></i>
                                <?php echo e($email); ?>
                            </p>
                        </div>

                    </div>

                    <div class="role-badge">
                        <i class="fas fa-shield-alt"></i>
                        <?php echo e(ucfirst($role)); ?> Account
                    </div>

                </div>

                <div class="profile-divider"></div>

                <h3 class="details-heading">
                    <i class="fas fa-id-card me-2 text-primary"></i>
                    Personal Information
                </h3>

                <div class="details-grid">

                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-user"></i>
                        </div>
                        <div>
                            <div class="detail-label">Full Name</div>
                            <p class="detail-value"><?php echo e($fullName); ?></p>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <div class="detail-label">Email Address</div>
                            <p class="detail-value"><?php echo e($email); ?></p>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div>
                            <div class="detail-label">Phone Number</div>
                            <p class="detail-value">
                                <?php echo $phone !== '' ? e($phone) : 'Not provided'; ?>
                            </p>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div>
                            <div class="detail-label">Joined On</div>
                            <p class="detail-value"><?php echo e($joinedOn); ?></p>
                        </div>
                    </div>

                </div>

                <div class="profile-actions">

                    <a href="edit_profile.php" class="btn btn-primary">
                        <i class="fas fa-edit"></i>
                        Edit Profile
                    </a>

                    <a href="change_password.php" class="btn btn-password">
                        <i class="fas fa-key"></i>
                        Change Password
                    </a>

                </div>

            </div>

        </section>

        <div class="profile-footer">
            Campus Marketplace Admin Panel &copy; <?php echo date("Y"); ?>
        </div>

    </main>

</div>

<?php include("includes/footer.php"); ?>

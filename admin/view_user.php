
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once("../config/database.php");

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT) || (int)$_GET['id'] < 1) {
    header("Location: users.php");
    exit();
}

$id = (int) $_GET['id'];

$stmt = $conn->prepare(
    "SELECT id, fullname, email, phone, role, profile_photo, created_at
     FROM users
     WHERE id = ?
     LIMIT 1"
);
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    $stmt->close();
    header("Location: users.php?error=notfound");
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$fullname = trim($user['fullname'] ?? '');
$initial = strtoupper(substr($fullname !== '' ? $fullname : 'U', 0, 1));

$photoUrl = '';
if (!empty($user['profile_photo'])) {
    $photoName = basename($user['profile_photo']);
    $photoPath = "../uploads/" . $photoName;

    if (is_file($photoPath)) {
        $photoUrl = $photoPath;
    }
}

$role = strtolower(trim($user['role'] ?? 'user'));
$isAdmin = ($role === 'admin');

include("includes/header.php");
?>

<style>
:root {
    --uv-primary: #2563eb;
    --uv-primary-dark: #1d4ed8;
    --uv-bg: #f4f7fc;
    --uv-text: #172b4d;
    --uv-muted: #718096;
    --uv-border: #e5eaf2;
}

body {
    background: var(--uv-bg);
}

.uv-content {
    min-width: 0;
    padding: 26px;
    color: var(--uv-text);
}

.uv-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 24px;
}

.uv-heading h2 {
    font-size: 25px;
    font-weight: 750;
    margin: 0 0 6px;
    letter-spacing: -.5px;
}

.uv-heading p {
    color: var(--uv-muted);
    margin: 0;
    font-size: 14px;
}

.uv-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 15px;
    border: 1px solid var(--uv-border);
    background: #fff;
    color: #344563;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    font-size: 13px;
}

.uv-back:hover {
    background: #eef4ff;
    color: var(--uv-primary);
}

.uv-card {
    background: #fff;
    border: 1px solid var(--uv-border);
    border-radius: 18px;
    box-shadow: 0 8px 28px rgba(25, 55, 99, .05);
    overflow: hidden;
    margin-bottom: 22px;
}

.uv-banner {
    height: 145px;
    background: linear-gradient(120deg, #1d4ed8, #3b82f6 60%, #93c5fd);
    position: relative;
}

.uv-banner:after {
    content: "";
    position: absolute;
    width: 220px;
    height: 220px;
    border: 35px solid rgba(255,255,255,.10);
    border-radius: 50%;
    right: 8%;
    top: -115px;
}

.uv-profile {
    padding: 0 28px 25px;
    position: relative;
}

.uv-avatar {
    width: 112px;
    height: 112px;
    border-radius: 50%;
    border: 5px solid #fff;
    background: #dbeafe;
    color: var(--uv-primary-dark);
    object-fit: cover;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 38px;
    font-weight: 750;
    margin-top: -56px;
    position: relative;
    z-index: 1;
    box-shadow: 0 5px 18px rgba(15, 23, 42, .12);
}

.uv-profile-info {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 18px;
    flex-wrap: wrap;
    margin-top: 12px;
}

.uv-profile-info h3 {
    margin: 0 0 7px;
    font-size: 23px;
    font-weight: 750;
    overflow-wrap: anywhere;
}

.uv-subtitle {
    color: var(--uv-muted);
    font-size: 14px;
    overflow-wrap: anywhere;
}

.uv-role {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    background: <?= $isAdmin ? "'#dcfce7'" : "'#dbeafe'" ?>;
    color: <?= $isAdmin ? "'#166534'" : "'#1d4ed8'" ?>;
}

.uv-section-title {
    font-size: 16px;
    font-weight: 750;
    margin: 0;
}

.uv-details {
    padding: 25px 28px;
    border-top: 1px solid var(--uv-border);
}

.uv-details-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin-top: 20px;
}

.uv-detail {
    min-width: 0;
    padding: 17px;
    border: 1px solid var(--uv-border);
    background: #fbfcff;
    border-radius: 12px;
}

.uv-detail-label {
    color: var(--uv-muted);
    text-transform: uppercase;
    letter-spacing: .6px;
    font-size: 11px;
    font-weight: 750;
    margin-bottom: 8px;
}

.uv-detail-value {
    color: #243b53;
    font-size: 14px;
    font-weight: 650;
    overflow-wrap: anywhere;
}

.uv-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 24px;
}

.uv-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 16px;
    border: 0;
    border-radius: 10px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: .2s ease;
}

.uv-btn:hover {
    transform: translateY(-1px);
    filter: brightness(.97);
}

.uv-btn-primary {
    background: var(--uv-primary);
    color: #fff;
}

.uv-btn-warning {
    background: #fff3cd;
    color: #8a5a00;
}

.uv-btn-danger {
    background: #fee2e2;
    color: #b91c1c;
}

.uv-btn-light {
    background: #edf2f7;
    color: #334155;
}

.uv-note {
    font-size: 12px;
    color: var(--uv-muted);
    margin-top: 14px;
}

@media (max-width: 768px) {
    .uv-content {
        padding: 16px;
    }

    .uv-banner {
        height: 115px;
    }

    .uv-profile {
        padding: 0 18px 22px;
    }

    .uv-avatar {
        width: 96px;
        height: 96px;
        margin-top: -48px;
    }

    .uv-profile-info h3 {
        font-size: 20px;
    }

    .uv-details {
        padding: 22px 18px;
    }

    .uv-details-grid {
        grid-template-columns: 1fr;
    }

    .uv-actions .uv-btn {
        flex: 1 1 140px;
    }
}
</style>

<?php include("includes/sidebar.php"); ?>

<div class="content flex-grow-1">
    <?php include("includes/navbar.php"); ?>

    <main class="uv-content">
        <div class="uv-heading">
            <div>
                <h2>User Details</h2>
                <p>View account information and manage this user.</p>
            </div>

            <a href="users.php" class="uv-back">
                <i class="fas fa-arrow-left"></i>
                Back to Users
            </a>
        </div>

        <section class="uv-card">
            <div class="uv-banner"></div>

            <div class="uv-profile">
                <?php if ($photoUrl !== ''): ?>
                    <img
                        src="<?= e($photoUrl) ?>"
                        alt="User profile photo"
                        class="uv-avatar"
                    >
                <?php else: ?>
                    <div class="uv-avatar" aria-label="User initials">
                        <?= e($initial) ?>
                    </div>
                <?php endif; ?>

                <div class="uv-profile-info">
                    <div>
                        <h3><?= e($user['fullname'] ?? 'Unnamed User') ?></h3>
                        <div class="uv-subtitle">
                            <i class="far fa-envelope"></i>
                            <?= e($user['email'] ?? 'No email available') ?>
                        </div>
                    </div>

                    <span class="uv-role">
                        <i class="fas <?= $isAdmin ? 'fa-user-shield' : 'fa-user' ?>"></i>
                        <?= $isAdmin ? 'Administrator' : 'Standard User' ?>
                    </span>
                </div>
            </div>

            <div class="uv-details">
                <h4 class="uv-section-title">
                    <i class="fas fa-id-card text-primary me-2"></i>
                    Account Information
                </h4>

                <div class="uv-details-grid">
                    <div class="uv-detail">
                        <div class="uv-detail-label">User ID</div>
                        <div class="uv-detail-value">#<?= (int)$user['id'] ?></div>
                    </div>

                    <div class="uv-detail">
                        <div class="uv-detail-label">Full Name</div>
                        <div class="uv-detail-value"><?= e($user['fullname'] ?? 'Not provided') ?></div>
                    </div>

                    <div class="uv-detail">
                        <div class="uv-detail-label">Email Address</div>
                        <div class="uv-detail-value"><?= e($user['email'] ?? 'Not provided') ?></div>
                    </div>

                    <div class="uv-detail">
                        <div class="uv-detail-label">Phone Number</div>
                        <div class="uv-detail-value">
                            <?= !empty($user['phone']) ? e($user['phone']) : 'Not provided' ?>
                        </div>
                    </div>

                    <div class="uv-detail">
                        <div class="uv-detail-label">Account Role</div>
                        <div class="uv-detail-value"><?= $isAdmin ? 'Administrator' : 'User' ?></div>
                    </div>

                    <div class="uv-detail">
                        <div class="uv-detail-label">Registered On</div>
                        <div class="uv-detail-value">
                            <?php
                            if (!empty($user['created_at'])) {
                                $createdTime = strtotime($user['created_at']);
                                echo $createdTime !== false
                                    ? e(date("d M Y, h:i A", $createdTime))
                                    : 'Not available';
                            } else {
                                echo 'Not available';
                            }
                            ?>
                        </div>
                    </div>
                </div>

                <div class="uv-actions">
                    <a
                        href="edit_user.php?id=<?= (int)$user['id'] ?>"
                        class="uv-btn uv-btn-warning"
                    >
                        <i class="fas fa-edit"></i>
                        Edit User
                    </a>

                    <?php if ((int)$user['id'] !== (int)$_SESSION['admin_id']): ?>
                        <a
                            href="delete_user.php?id=<?= (int)$user['id'] ?>"
                            class="uv-btn uv-btn-danger"
                            onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.');"
                        >
                            <i class="fas fa-trash-alt"></i>
                            Delete User
                        </a>
                    <?php endif; ?>

                    <a href="users.php" class="uv-btn uv-btn-light">
                        <i class="fas fa-list"></i>
                        All Users
                    </a>
                </div>

                <p class="uv-note">
                    <i class="fas fa-info-circle me-1"></i>
                    Review the account details carefully before making changes.
                </p>
            </div>
        </section>
    </main>

    <?php include("includes/footer.php"); ?>
</div>

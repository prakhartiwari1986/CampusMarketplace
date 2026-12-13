
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once("../config/database.php");

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$admin_id = (int) $_SESSION['admin_id'];

$stmt = $conn->prepare(
    "SELECT id, fullname, email, phone, role, profile_photo
     FROM users
     WHERE id = ? AND role = 'admin'
     LIMIT 1"
);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    $stmt->close();
    session_destroy();
    header("Location: login.php");
    exit();
}

$admin = $result->fetch_assoc();
$stmt->close();

$fullname = $admin['fullname'] ?? '';
$email = $admin['email'] ?? '';
$phone = $admin['phone'] ?? '';
$error = '';

if (empty($_SESSION['admin_profile_csrf'])) {
    $_SESSION['admin_profile_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['admin_profile_csrf'], $csrf)) {
        $error = "Your session has expired. Please refresh the page and try again.";
    } elseif (
        $fullname === '' ||
        strlen($fullname) > 100 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 255 ||
        strlen($phone) > 20
    ) {
        $error = "Please enter valid profile details.";
    } else {
        // Check whether another account already uses this email.
        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1"
        );
        $check->bind_param("si", $email, $admin_id);
        $check->execute();
        $emailExists = $check->get_result()->num_rows > 0;
        $check->close();

        if ($emailExists) {
            $error = "This email address is already associated with another account.";
        } else {
            $photo = $admin['profile_photo'] ?? '';
            $newPhotoPath = '';
            $uploadError = '';

            if (
                isset($_FILES['photo']) &&
                $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                $file = $_FILES['photo'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $uploadError = "The photo upload failed. Please try again.";
                } elseif ($file['size'] > 5 * 1024 * 1024) {
                    $uploadError = "The photo must be 5 MB or smaller.";
                } else {
                    $imageInfo = @getimagesize($file['tmp_name']);
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp',
                        'image/gif'  => 'gif'
                    ];

                    if (
                        !$imageInfo ||
                        !isset($allowedTypes[$mime]) ||
                        !is_uploaded_file($file['tmp_name'])
                    ) {
                        $uploadError = "Please upload a valid JPG, PNG, WEBP, or GIF image.";
                    } else {
                        $uploadDir = "../uploads/";

                        if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
                            $uploadError = "The uploads folder is missing or not writable.";
                        } else {
                            $newName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
                            $destination = $uploadDir . $newName;

                            if (move_uploaded_file($file['tmp_name'], $destination)) {
                                $photo = $newName;
                                $newPhotoPath = $destination;
                            } else {
                                $uploadError = "Could not save the uploaded photo.";
                            }
                        }
                    }
                }
            }

            if ($uploadError !== '') {
                $error = $uploadError;
            } else {
                $stmt = $conn->prepare(
                    "UPDATE users
                     SET fullname = ?, email = ?, phone = ?, profile_photo = ?
                     WHERE id = ? AND role = 'admin'"
                );

                $stmt->bind_param(
                    "ssssi",
                    $fullname,
                    $email,
                    $phone,
                    $photo,
                    $admin_id
                );

                if ($stmt->execute()) {
                    $stmt->close();

                    // Remove the old photo only after the database update succeeds.
                    $oldPhoto = $admin['profile_photo'] ?? '';

                    if (
                        $newPhotoPath !== '' &&
                        $oldPhoto !== '' &&
                        basename($oldPhoto) !== basename($photo)
                    ) {
                        $oldPath = "../uploads/" . basename($oldPhoto);

                        if (is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }

                    // Keep the navbar name in sync if it uses this session key.
                    $_SESSION['admin_name'] = $fullname;

                    unset($_SESSION['admin_profile_csrf']);

                    header("Location: profile.php?updated=1");
                    exit();
                } else {
                    $stmt->close();

                    if ($newPhotoPath !== '' && is_file($newPhotoPath)) {
                        @unlink($newPhotoPath);
                    }

                    $error = "Unable to update your profile. Please try again.";
                }
            }
        }
    }
}

$photoUrl = '';
if (!empty($admin['profile_photo'])) {
    $candidate = "../uploads/" . basename($admin['profile_photo']);

    if (is_file($candidate)) {
        $photoUrl = $candidate;
    }
}

$initial = strtoupper(substr(trim($fullname) !== '' ? trim($fullname) : 'A', 0, 1));

include("includes/header.php");
?>

<style>
:root {
    --ep-blue: #2563eb;
    --ep-blue-dark: #1d4ed8;
    --ep-bg: #f4f7fc;
    --ep-text: #172b4d;
    --ep-muted: #718096;
    --ep-border: #e4eaf3;
}

body {
    background: var(--ep-bg);
}

.ep-content {
    min-width: 0;
    padding: 26px;
    color: var(--ep-text);
}

.ep-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 24px;
}

.ep-heading h2 {
    margin: 0 0 6px;
    font-size: 25px;
    font-weight: 750;
    letter-spacing: -.5px;
}

.ep-heading p {
    margin: 0;
    font-size: 14px;
    color: var(--ep-muted);
}

.ep-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 15px;
    border: 1px solid var(--ep-border);
    border-radius: 10px;
    background: #fff;
    color: #334155;
    text-decoration: none;
    font-size: 13px;
    font-weight: 650;
}

.ep-back:hover {
    color: var(--ep-blue);
    background: #eef4ff;
}

.ep-card {
    max-width: 1050px;
    margin: 0 auto;
    background: #fff;
    border: 1px solid var(--ep-border);
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 8px 28px rgba(25, 55, 99, .05);
}

.ep-banner {
    padding: 26px 30px;
    color: #fff;
    background: linear-gradient(120deg, #1d4ed8, #3b82f6 65%, #60a5fa);
}

.ep-banner h3 {
    margin: 0 0 6px;
    font-size: 20px;
    font-weight: 750;
}

.ep-banner p {
    margin: 0;
    font-size: 13px;
    color: rgba(255,255,255,.85);
}

.ep-form {
    padding: 30px;
}

.ep-alert {
    display: flex;
    gap: 10px;
    padding: 13px 15px;
    margin-bottom: 24px;
    border-radius: 10px;
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
    font-size: 13px;
}

.ep-section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 20px;
    font-size: 15px;
    font-weight: 750;
}

.ep-section-title i {
    color: var(--ep-blue);
}

.ep-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.ep-field {
    min-width: 0;
}

.ep-field label {
    display: block;
    margin-bottom: 8px;
    color: #344563;
    font-size: 13px;
    font-weight: 700;
}

.ep-required {
    color: #dc2626;
}

.ep-input {
    display: block;
    width: 100%;
    min-height: 46px;
    padding: 11px 13px;
    border: 1px solid #dbe3ef;
    border-radius: 10px;
    background: #fff;
    color: #243b53;
    outline: none;
    font-size: 14px;
    transition: .2s;
}

.ep-input:focus {
    border-color: var(--ep-blue);
    box-shadow: 0 0 0 3px rgba(37,99,235,.12);
}

.ep-help {
    margin-top: 7px;
    color: var(--ep-muted);
    font-size: 12px;
    line-height: 1.5;
}

.ep-divider {
    border: 0;
    border-top: 1px solid var(--ep-border);
    margin: 30px 0;
}

.ep-photo-row {
    display: flex;
    align-items: center;
    gap: 22px;
    flex-wrap: wrap;
}

.ep-avatar {
    width: 112px;
    height: 112px;
    flex: 0 0 112px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 50%;
    object-fit: cover;
    background: #dbeafe;
    color: var(--ep-blue-dark);
    font-size: 36px;
    font-weight: 750;
    border: 4px solid #fff;
    box-shadow: 0 0 0 1px var(--ep-border);
}

.ep-photo-controls {
    flex: 1;
    min-width: 220px;
}

.ep-upload {
    display: block;
    width: 100%;
    padding: 10px;
    border: 1px dashed #b7c8e5;
    border-radius: 10px;
    background: #f8faff;
    font-size: 13px;
}

.ep-actions {
    display: flex;
    gap: 11px;
    flex-wrap: wrap;
    padding-top: 23px;
    margin-top: 30px;
    border-top: 1px solid var(--ep-border);
}

.ep-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 18px;
    border: 0;
    border-radius: 10px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 750;
    cursor: pointer;
    transition: .2s;
}

.ep-btn:hover {
    transform: translateY(-1px);
}

.ep-btn-primary {
    background: var(--ep-blue);
    color: #fff;
}

.ep-btn-primary:hover {
    background: var(--ep-blue-dark);
    color: #fff;
}

.ep-btn-light {
    background: #edf2f7;
    color: #334155;
}

.ep-btn-light:hover {
    background: #e2e8f0;
    color: #172b4d;
}

@media (max-width: 700px) {
    .ep-content {
        padding: 15px;
    }

    .ep-banner,
    .ep-form {
        padding: 22px 18px;
    }

    .ep-grid {
        grid-template-columns: 1fr;
        gap: 16px;
    }

    .ep-actions .ep-btn {
        flex: 1 1 140px;
    }
}
</style>

<?php include("includes/sidebar.php"); ?>

<div class="content flex-grow-1">
    <?php include("includes/navbar.php"); ?>

    <main class="ep-content">
        <div class="ep-heading">
            <div>
                <h2>Edit Admin Profile</h2>
                <p>Manage your personal details and profile photo.</p>
            </div>

            <a href="profile.php" class="ep-back">
                <i class="fas fa-arrow-left"></i>
                Back to Profile
            </a>
        </div>

        <section class="ep-card">
            <div class="ep-banner">
                <h3><i class="fas fa-user-cog me-2"></i> Account Settings</h3>
                <p>Update your administrator account information below.</p>
            </div>

            <form method="POST" enctype="multipart/form-data" class="ep-form">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['admin_profile_csrf']) ?>"
                >

                <?php if ($error !== ''): ?>
                    <div class="ep-alert">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?= e($error) ?></span>
                    </div>
                <?php endif; ?>

                <h4 class="ep-section-title">
                    <i class="fas fa-id-card"></i>
                    Personal Information
                </h4>

                <div class="ep-grid">
                    <div class="ep-field">
                        <label for="fullname">
                            Full Name <span class="ep-required">*</span>
                        </label>
                        <input
                            class="ep-input"
                            type="text"
                            id="fullname"
                            name="fullname"
                            maxlength="100"
                            value="<?= e($fullname) ?>"
                            placeholder="Enter your full name"
                            required
                        >
                    </div>

                    <div class="ep-field">
                        <label for="email">
                            Email Address <span class="ep-required">*</span>
                        </label>
                        <input
                            class="ep-input"
                            type="email"
                            id="email"
                            name="email"
                            maxlength="255"
                            value="<?= e($email) ?>"
                            placeholder="Enter your email address"
                            required
                        >
                    </div>

                    <div class="ep-field">
                        <label for="phone">Phone Number</label>
                        <input
                            class="ep-input"
                            type="tel"
                            id="phone"
                            name="phone"
                            maxlength="20"
                            value="<?= e($phone) ?>"
                            placeholder="Enter your phone number"
                        >
                    </div>
                </div>

                <hr class="ep-divider">

                <h4 class="ep-section-title">
                    <i class="fas fa-camera"></i>
                    Profile Photo
                </h4>

                <div class="ep-photo-row">
                    <?php if ($photoUrl !== ''): ?>
                        <img
                            src="<?= e($photoUrl) ?>"
                            alt="Current admin profile photo"
                            class="ep-avatar"
                            id="photoPreview"
                        >
                    <?php else: ?>
                        <div class="ep-avatar" id="photoFallback">
                            <?= e($initial) ?>
                        </div>
                        <img
                            src=""
                            alt="New profile photo preview"
                            class="ep-avatar"
                            id="photoPreview"
                            style="display:none;"
                        >
                    <?php endif; ?>

                    <div class="ep-photo-controls">
                        <label for="photo">Choose a new photo</label>
                        <input
                            class="ep-upload"
                            type="file"
                            id="photo"
                            name="photo"
                            accept="image/jpeg,image/png,image/webp,image/gif"
                        >
                        <div class="ep-help">
                            Supported formats: JPG, PNG, WEBP, GIF. Maximum size: 5 MB.
                            Leave empty to keep your current photo.
                        </div>
                    </div>
                </div>

                <div class="ep-actions">
                    <button type="submit" name="update" class="ep-btn ep-btn-primary">
                        <i class="fas fa-save"></i>
                        Save Changes
                    </button>

                    <a href="profile.php" class="ep-btn ep-btn-light">
                        <i class="fas fa-times"></i>
                        Cancel
                    </a>
                </div>
            </form>
        </section>
    </main>

    <?php include("includes/footer.php"); ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('photo');
    const preview = document.getElementById('photoPreview');
    const fallback = document.getElementById('photoFallback');

    if (!input || !preview) return;

    input.addEventListener('change', function () {
        const file = this.files && this.files[0];

        if (!file) return;

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif'
        ];

        if (!allowedTypes.includes(file.type)) {
            alert('Please select a JPG, PNG, WEBP, or GIF image.');
            this.value = '';
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            alert('The photo must be 5 MB or smaller.');
            this.value = '';
            return;
        }

        const reader = new FileReader();

        reader.onload = function (event) {
            preview.src = event.target.result;
            preview.style.display = 'flex';

            if (fallback) {
                fallback.style.display = 'none';
            }
        };

        reader.readAsDataURL(file);
    });
});
</script>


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

if (
    !isset($_GET['id']) ||
    !filter_var($_GET['id'], FILTER_VALIDATE_INT) ||
    (int)$_GET['id'] < 1
) {
    header("Location: users.php");
    exit();
}

$id = (int) $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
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

$message = "";
$fullname = $user['fullname'] ?? '';
$email = $user['email'] ?? '';
$phone = $user['phone'] ?? '';
$role = $user['role'] ?? 'user';

if (empty($_SESSION['admin_edit_csrf'])) {
    $_SESSION['admin_edit_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'user';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['admin_edit_csrf'], $csrf)) {
        $message = '<div class="edit-alert error"><i class="fas fa-exclamation-circle"></i> Your session has expired. Please refresh the page and try again.</div>';
    } elseif (
        $fullname === '' ||
        strlen($fullname) > 100 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 255 ||
        strlen($phone) > 20 ||
        !in_array($role, ['user', 'admin'], true)
    ) {
        $message = '<div class="edit-alert error"><i class="fas fa-exclamation-circle"></i> Please enter valid user details.</div>';
    } else {
        // Prevent duplicate email addresses.
        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1"
        );
        $check->bind_param("si", $email, $id);
        $check->execute();
        $duplicate = $check->get_result()->num_rows > 0;
        $check->close();

        if ($duplicate) {
            $message = '<div class="edit-alert error"><i class="fas fa-exclamation-circle"></i> This email address is already registered to another account.</div>';
        } else {
            $photo = $user['profile_photo'] ?? '';
            $newPhotoPath = '';
            $uploadError = '';

            if (
                isset($_FILES['profile_photo']) &&
                $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                $file = $_FILES['profile_photo'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $uploadError = 'The photo upload failed. Please try again.';
                } elseif ($file['size'] > 5 * 1024 * 1024) {
                    $uploadError = 'The profile photo must be 5 MB or smaller.';
                } else {
                    $imageInfo = @getimagesize($file['tmp_name']);
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);

                    $allowed = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp',
                        'image/gif'  => 'gif'
                    ];

                    if (
                        !$imageInfo ||
                        !isset($allowed[$mime]) ||
                        !is_uploaded_file($file['tmp_name'])
                    ) {
                        $uploadError = 'Please upload a valid JPG, PNG, WEBP, or GIF image.';
                    } else {
                        $uploadDir = "../uploads/";

                        if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
                            $uploadError = 'The uploads folder is missing or not writable.';
                        } else {
                            $newName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                            $destination = $uploadDir . $newName;

                            if (move_uploaded_file($file['tmp_name'], $destination)) {
                                $photo = $newName;
                                $newPhotoPath = $destination;
                            } else {
                                $uploadError = 'Could not save the uploaded photo.';
                            }
                        }
                    }
                }
            }

            if ($uploadError !== '') {
                $message = '<div class="edit-alert error"><i class="fas fa-exclamation-circle"></i> ' . e($uploadError) . '</div>';
            } else {
                $stmt = $conn->prepare(
                    "UPDATE users
                     SET fullname = ?, email = ?, phone = ?, role = ?, profile_photo = ?
                     WHERE id = ?"
                );

                $stmt->bind_param(
                    "sssssi",
                    $fullname,
                    $email,
                    $phone,
                    $role,
                    $photo,
                    $id
                );

                if ($stmt->execute()) {
                    $stmt->close();

                    // Remove the previous photo after a successful replacement.
                    $oldPhoto = $user['profile_photo'] ?? '';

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

                    unset($_SESSION['admin_edit_csrf']);

                    header("Location: users.php?updated=1");
                    exit();
                } else {
                    if ($newPhotoPath !== '' && is_file($newPhotoPath)) {
                        @unlink($newPhotoPath);
                    }

                    $stmt->close();

                    $message = '<div class="edit-alert error"><i class="fas fa-exclamation-circle"></i> Update failed. Please check the details and try again.</div>';
                }
            }
        }
    }
}

$photoUrl = '';
if (!empty($user['profile_photo'])) {
    $currentPhoto = "../uploads/" . basename($user['profile_photo']);

    if (is_file($currentPhoto)) {
        $photoUrl = $currentPhoto;
    }
}

$initial = strtoupper(substr(trim($fullname) !== '' ? trim($fullname) : 'U', 0, 1));

include("includes/header.php");
?>

<style>
:root {
    --eu-blue: #2563eb;
    --eu-blue-dark: #1d4ed8;
    --eu-bg: #f4f7fc;
    --eu-text: #172b4d;
    --eu-muted: #718096;
    --eu-border: #e4eaf3;
}

body {
    background: var(--eu-bg);
}

.eu-content {
    padding: 26px;
    min-width: 0;
    color: var(--eu-text);
}

.eu-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 24px;
}

.eu-heading h2 {
    font-size: 25px;
    font-weight: 750;
    margin: 0 0 6px;
    letter-spacing: -.5px;
}

.eu-heading p {
    margin: 0;
    color: var(--eu-muted);
    font-size: 14px;
}

.eu-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 15px;
    border-radius: 10px;
    border: 1px solid var(--eu-border);
    color: #334155;
    background: #fff;
    text-decoration: none;
    font-size: 13px;
    font-weight: 650;
}

.eu-back:hover {
    color: var(--eu-blue);
    background: #eef4ff;
}

.eu-card {
    max-width: 1050px;
    margin: 0 auto;
    background: #fff;
    border: 1px solid var(--eu-border);
    border-radius: 18px;
    box-shadow: 0 8px 28px rgba(25, 55, 99, .05);
    overflow: hidden;
}

.eu-card-banner {
    padding: 24px 28px;
    color: #fff;
    background: linear-gradient(120deg, #1d4ed8, #3b82f6);
}

.eu-card-banner h3 {
    font-size: 19px;
    font-weight: 750;
    margin: 0 0 5px;
}

.eu-card-banner p {
    margin: 0;
    color: rgba(255,255,255,.85);
    font-size: 13px;
}

.eu-form {
    padding: 28px;
}

.eu-section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 15px;
    font-weight: 750;
    margin: 0 0 20px;
}

.eu-section-title i {
    color: var(--eu-blue);
}

.eu-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.eu-field {
    min-width: 0;
}

.eu-field label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #344563;
    margin-bottom: 8px;
}

.eu-field label .required {
    color: #dc2626;
}

.eu-input,
.eu-select {
    width: 100%;
    min-height: 46px;
    padding: 11px 13px;
    color: #243b53;
    background: #fff;
    border: 1px solid #dbe3ef;
    border-radius: 10px;
    outline: none;
    font-size: 14px;
    transition: border-color .2s, box-shadow .2s;
}

.eu-input:focus,
.eu-select:focus {
    border-color: var(--eu-blue);
    box-shadow: 0 0 0 3px rgba(37,99,235,.12);
}

.eu-help {
    color: var(--eu-muted);
    font-size: 12px;
    margin-top: 7px;
}

.eu-divider {
    border: 0;
    border-top: 1px solid var(--eu-border);
    margin: 28px 0;
}

.eu-photo-row {
    display: flex;
    align-items: center;
    gap: 22px;
    flex-wrap: wrap;
}

.eu-photo-preview {
    width: 112px;
    height: 112px;
    flex: 0 0 112px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 50%;
    background: #dbeafe;
    color: var(--eu-blue-dark);
    font-size: 36px;
    font-weight: 750;
    border: 4px solid #fff;
    box-shadow: 0 0 0 1px var(--eu-border);
    object-fit: cover;
}

.eu-photo-controls {
    flex: 1;
    min-width: 220px;
}

.eu-upload {
    width: 100%;
    padding: 10px;
    border: 1px dashed #b7c8e5;
    border-radius: 10px;
    background: #f8faff;
    font-size: 13px;
}

.eu-alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 13px 15px;
    margin-bottom: 22px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 550;
}

.eu-alert.error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
}

.eu-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 11px;
    margin-top: 28px;
    padding-top: 22px;
    border-top: 1px solid var(--eu-border);
}

.eu-btn {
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
    transition: .2s ease;
}

.eu-btn:hover {
    transform: translateY(-1px);
}

.eu-btn-primary {
    background: var(--eu-blue);
    color: #fff;
}

.eu-btn-primary:hover {
    background: var(--eu-blue-dark);
    color: #fff;
}

.eu-btn-light {
    background: #edf2f7;
    color: #334155;
}

.eu-btn-light:hover {
    background: #e2e8f0;
    color: #172b4d;
}

@media (max-width: 700px) {
    .eu-content {
        padding: 15px;
    }

    .eu-card-banner,
    .eu-form {
        padding: 21px 18px;
    }

    .eu-grid {
        grid-template-columns: 1fr;
        gap: 16px;
    }

    .eu-actions .eu-btn {
        flex: 1 1 140px;
    }
}
</style>

<?php include("includes/sidebar.php"); ?>

<div class="content flex-grow-1">
    <?php include("includes/navbar.php"); ?>

    <main class="eu-content">
        <div class="eu-heading">
            <div>
                <h2>Edit User</h2>
                <p>Update account details, permissions, and profile photo.</p>
            </div>

            <a href="users.php" class="eu-back">
                <i class="fas fa-arrow-left"></i>
                Back to Users
            </a>
        </div>

        <section class="eu-card">
            <div class="eu-card-banner">
                <h3><i class="fas fa-user-edit me-2"></i> User Account Settings</h3>
                <p>Editing account #<?= (int)$user['id'] ?></p>
            </div>

            <form method="POST" enctype="multipart/form-data" class="eu-form">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['admin_edit_csrf']) ?>"
                >

                <?php if ($message !== ''): ?>
                    <?= $message ?>
                <?php endif; ?>

                <h4 class="eu-section-title">
                    <i class="fas fa-id-card"></i>
                    Personal Information
                </h4>

                <div class="eu-grid">
                    <div class="eu-field">
                        <label for="fullname">Full Name <span class="required">*</span></label>
                        <input
                            class="eu-input"
                            type="text"
                            id="fullname"
                            name="fullname"
                            maxlength="100"
                            value="<?= e($fullname) ?>"
                            placeholder="Enter full name"
                            required
                        >
                    </div>

                    <div class="eu-field">
                        <label for="email">Email Address <span class="required">*</span></label>
                        <input
                            class="eu-input"
                            type="email"
                            id="email"
                            name="email"
                            maxlength="255"
                            value="<?= e($email) ?>"
                            placeholder="Enter email address"
                            required
                        >
                    </div>

                    <div class="eu-field">
                        <label for="phone">Phone Number</label>
                        <input
                            class="eu-input"
                            type="tel"
                            id="phone"
                            name="phone"
                            maxlength="20"
                            value="<?= e($phone) ?>"
                            placeholder="Enter phone number"
                        >
                    </div>

                    <div class="eu-field">
                        <label for="role">Account Role <span class="required">*</span></label>
                        <select class="eu-select" id="role" name="role" required>
                            <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>
                                Standard User
                            </option>
                            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>
                                Administrator
                            </option>
                        </select>
                        <div class="eu-help">
                            Administrator access should only be granted to trusted accounts.
                        </div>
                    </div>
                </div>

                <hr class="eu-divider">

                <h4 class="eu-section-title">
                    <i class="fas fa-camera"></i>
                    Profile Photo
                </h4>

                <div class="eu-photo-row">
                    <?php if ($photoUrl !== ''): ?>
                        <img
                            src="<?= e($photoUrl) ?>"
                            alt="Current profile photo"
                            class="eu-photo-preview"
                            id="photoPreview"
                        >
                    <?php else: ?>
                        <div class="eu-photo-preview" id="photoFallback">
                            <?= e($initial) ?>
                        </div>
                        <img
                            src=""
                            alt="New profile photo preview"
                            class="eu-photo-preview"
                            id="photoPreview"
                            style="display:none;"
                        >
                    <?php endif; ?>

                    <div class="eu-photo-controls">
                        <label for="profile_photo">Upload a new photo</label>
                        <input
                            class="eu-upload"
                            type="file"
                            id="profile_photo"
                            name="profile_photo"
                            accept="image/jpeg,image/png,image/webp,image/gif"
                        >
                        <div class="eu-help">
                            Accepted formats: JPG, PNG, WEBP, GIF. Maximum size: 5 MB.
                            Leave empty to keep the current photo.
                        </div>
                    </div>
                </div>

                <div class="eu-actions">
                    <button type="submit" name="update" class="eu-btn eu-btn-primary">
                        <i class="fas fa-save"></i>
                        Save Changes
                    </button>

                    <a href="users.php" class="eu-btn eu-btn-light">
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
    const input = document.getElementById('profile_photo');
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
            alert('The image must be 5 MB or smaller.');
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

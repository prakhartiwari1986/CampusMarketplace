
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once("../config/database.php");

$admin_id = (int) $_SESSION['admin_id'];
$success = "";
$error = "";

if (empty($_SESSION['admin_password_csrf'])) {
    $_SESSION['admin_password_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['admin_password_csrf'], $csrf)) {
        $error = "Your session has expired. Please refresh the page and try again.";
    } elseif (
        $current_password === '' ||
        $new_password === '' ||
        $confirm_password === ''
    ) {
        $error = "Please fill in all password fields.";
    } elseif (strlen($new_password) < 8) {
        $error = "Your new password must contain at least 8 characters.";
    } elseif (strlen($new_password) > 4096) {
        $error = "The new password is too long.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New password and confirmation do not match.";
    } elseif ($current_password === $new_password) {
        $error = "Your new password must be different from your current password.";
    } else {
        $stmt = $conn->prepare(
            "SELECT password FROM users WHERE id = ? AND role = 'admin' LIMIT 1"
        );
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $admin = $result->fetch_assoc();

            if (!password_verify($current_password, $admin['password'])) {
                $error = "Current password is incorrect.";
            } else {
                $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);

                $update = $conn->prepare(
                    "UPDATE users SET password = ? WHERE id = ? AND role = 'admin'"
                );
                $update->bind_param("si", $hashedPassword, $admin_id);

                if ($update->execute() && $update->affected_rows === 1) {
                    $success = "Your password has been changed successfully.";

                    // Generate a fresh token after a successful password change.
                    $_SESSION['admin_password_csrf'] = bin2hex(random_bytes(32));

                    // Remove any previously stored password-change messages.
                    $_SESSION['admin_password_changed'] = $success;

                    // Clear the password inputs after success.
                    $_POST['current_password'] = '';
                    $_POST['new_password'] = '';
                    $_POST['confirm_password'] = '';
                } else {
                    $error = "Unable to change the password. Please try again.";
                }

                $update->close();
            }
        } else {
            $error = "Admin account not found. Please sign in again.";
        }

        $stmt->close();
    }
}

// Show success after redirect or form submission.
if (isset($_SESSION['admin_password_changed'])) {
    $success = $_SESSION['admin_password_changed'];
    unset($_SESSION['admin_password_changed']);
}

include("includes/header.php");
?>

<style>
:root {
    --cp-blue: #2563eb;
    --cp-blue-dark: #1d4ed8;
    --cp-bg: #f4f7fc;
    --cp-text: #172b4d;
    --cp-muted: #718096;
    --cp-border: #e4eaf3;
}

body {
    background: var(--cp-bg);
}

.cp-content {
    padding: 26px;
    min-width: 0;
    color: var(--cp-text);
}

.cp-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 24px;
}

.cp-heading h2 {
    font-size: 25px;
    font-weight: 750;
    letter-spacing: -.5px;
    margin: 0 0 6px;
}

.cp-heading p {
    font-size: 14px;
    color: var(--cp-muted);
    margin: 0;
}

.cp-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 15px;
    border: 1px solid var(--cp-border);
    border-radius: 10px;
    background: #fff;
    color: #334155;
    text-decoration: none;
    font-size: 13px;
    font-weight: 650;
}

.cp-back:hover {
    color: var(--cp-blue);
    background: #eef4ff;
}

.cp-card {
    max-width: 760px;
    margin: 0 auto;
    border: 1px solid var(--cp-border);
    border-radius: 18px;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 8px 28px rgba(25, 55, 99, .05);
}

.cp-banner {
    padding: 25px 28px;
    background: linear-gradient(120deg, #1d4ed8, #3b82f6 65%, #60a5fa);
    color: #fff;
}

.cp-banner-icon {
    width: 48px;
    height: 48px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
    border-radius: 14px;
    background: rgba(255,255,255,.18);
    font-size: 21px;
}

.cp-banner h3 {
    margin: 0 0 6px;
    font-size: 20px;
    font-weight: 750;
}

.cp-banner p {
    margin: 0;
    font-size: 13px;
    color: rgba(255,255,255,.88);
}

.cp-form {
    padding: 28px;
}

.cp-alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 14px 15px;
    margin-bottom: 22px;
    border-radius: 10px;
    font-size: 13px;
}

.cp-alert.success {
    color: #166534;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
}

.cp-alert.error {
    color: #b91c1c;
    background: #fef2f2;
    border: 1px solid #fecaca;
}

.cp-field {
    margin-bottom: 21px;
}

.cp-field label {
    display: block;
    margin-bottom: 8px;
    font-size: 13px;
    font-weight: 700;
    color: #344563;
}

.cp-password-wrap {
    position: relative;
}

.cp-input {
    display: block;
    width: 100%;
    min-height: 47px;
    padding: 12px 48px 12px 14px;
    border: 1px solid #dbe3ef;
    border-radius: 10px;
    background: #fff;
    color: #243b53;
    font-size: 14px;
    outline: none;
    transition: border-color .2s, box-shadow .2s;
}

.cp-input:focus {
    border-color: var(--cp-blue);
    box-shadow: 0 0 0 3px rgba(37,99,235,.12);
}

.cp-toggle {
    position: absolute;
    top: 50%;
    right: 13px;
    transform: translateY(-50%);
    border: 0;
    padding: 5px;
    color: #718096;
    background: transparent;
    cursor: pointer;
}

.cp-toggle:hover {
    color: var(--cp-blue);
}

.cp-help {
    margin-top: 7px;
    color: var(--cp-muted);
    font-size: 12px;
    line-height: 1.5;
}

.cp-security-note {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    padding: 15px;
    margin: 8px 0 24px;
    border: 1px solid #dbeafe;
    border-radius: 11px;
    background: #f8faff;
    color: #334155;
    font-size: 12px;
    line-height: 1.6;
}

.cp-security-note i {
    color: var(--cp-blue);
    margin-top: 2px;
}

.cp-actions {
    display: flex;
    gap: 11px;
    flex-wrap: wrap;
    padding-top: 22px;
    border-top: 1px solid var(--cp-border);
}

.cp-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 44px;
    padding: 11px 17px;
    border: 0;
    border-radius: 10px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 750;
    cursor: pointer;
    transition: .2s;
}

.cp-btn:hover {
    transform: translateY(-1px);
}

.cp-btn-primary {
    background: var(--cp-blue);
    color: #fff;
}

.cp-btn-primary:hover {
    background: var(--cp-blue-dark);
    color: #fff;
}

.cp-btn-light {
    background: #edf2f7;
    color: #334155;
}

.cp-btn-light:hover {
    background: #e2e8f0;
    color: #172b4d;
}

@media (max-width: 650px) {
    .cp-content {
        padding: 15px;
    }

    .cp-banner,
    .cp-form {
        padding: 21px 18px;
    }

    .cp-actions .cp-btn {
        flex: 1 1 140px;
    }
}
</style>

<?php include("includes/sidebar.php"); ?>

<div class="content flex-grow-1">
    <?php include("includes/navbar.php"); ?>

    <main class="cp-content">
        <div class="cp-heading">
            <div>
                <h2>Change Password</h2>
                <p>Keep your administrator account secure.</p>
            </div>

            <a href="profile.php" class="cp-back">
                <i class="fas fa-arrow-left"></i>
                Back to Profile
            </a>
        </div>

        <section class="cp-card">
            <div class="cp-banner">
                <div class="cp-banner-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3>Update Your Password</h3>
                <p>Verify your current password before choosing a new one.</p>
            </div>

            <form method="POST" class="cp-form" autocomplete="off">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['admin_password_csrf'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <?php if ($success !== ''): ?>
                    <div class="cp-alert success" role="status">
                        <i class="fas fa-check-circle"></i>
                        <span><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="cp-alert error" role="alert">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>

                <div class="cp-field">
                    <label for="current_password">Current Password</label>
                    <div class="cp-password-wrap">
                        <input
                            class="cp-input"
                            type="password"
                            id="current_password"
                            name="current_password"
                            placeholder="Enter your current password"
                            autocomplete="current-password"
                            required
                        >
                        <button
                            type="button"
                            class="cp-toggle"
                            data-target="current_password"
                            aria-label="Show current password"
                        >
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="cp-field">
                    <label for="new_password">New Password</label>
                    <div class="cp-password-wrap">
                        <input
                            class="cp-input"
                            type="password"
                            id="new_password"
                            name="new_password"
                            placeholder="Create a new password"
                            minlength="8"
                            maxlength="4096"
                            autocomplete="new-password"
                            required
                        >
                        <button
                            type="button"
                            class="cp-toggle"
                            data-target="new_password"
                            aria-label="Show new password"
                        >
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="cp-help">
                        Use at least 8 characters. A longer, unique passphrase is recommended.
                    </div>
                </div>

                <div class="cp-field">
                    <label for="confirm_password">Confirm New Password</label>
                    <div class="cp-password-wrap">
                        <input
                            class="cp-input"
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Enter the new password again"
                            minlength="8"
                            maxlength="4096"
                            autocomplete="new-password"
                            required
                        >
                        <button
                            type="button"
                            class="cp-toggle"
                            data-target="confirm_password"
                            aria-label="Show confirm password"
                        >
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="cp-security-note">
                    <i class="fas fa-info-circle"></i>
                    <div>
                        <strong>Security tip</strong><br>
                        Do not reuse your password from another website. Never share your administrator password with anyone.
                    </div>
                </div>

                <div class="cp-actions">
                    <button
                        type="submit"
                        name="change_password"
                        class="cp-btn cp-btn-primary"
                    >
                        <i class="fas fa-lock"></i>
                        Change Password
                    </button>

                    <a href="profile.php" class="cp-btn cp-btn-light">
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
document.querySelectorAll('.cp-toggle').forEach(function (button) {
    button.addEventListener('click', function () {
        const input = document.getElementById(this.dataset.target);
        const icon = this.querySelector('i');

        if (!input || !icon) return;

        const showing = input.type === 'password';
        input.type = showing ? 'text' : 'password';
        icon.classList.toggle('fa-eye', !showing);
        icon.classList.toggle('fa-eye-slash', showing);

        this.setAttribute(
            'aria-label',
            showing ? 'Hide password' : 'Show password'
        );
    });
});

const newPassword = document.getElementById('new_password');
const confirmPassword = document.getElementById('confirm_password');

function validatePasswordMatch() {
    if (confirmPassword.value !== '') {
        confirmPassword.setCustomValidity(
            newPassword.value === confirmPassword.value
                ? ''
                : 'Passwords do not match.'
        );
    } else {
        confirmPassword.setCustomValidity('');
    }
}

newPassword.addEventListener('input', validatePasswordMatch);
confirmPassword.addEventListener('input', validatePasswordMatch);
</script>


<?php
session_start();

require_once("../config/database.php");

$message = "";
$messageType = "";
$fullname = "";
$email = "";
$phone = "";

if (isset($_SESSION['id'])) {
    header("Location: ../dashboard/dashboard.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['register'])) {

    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $plainPassword = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($fullname === '' || strlen($fullname) > 100) {
        $message = "Please enter your full name (maximum 100 characters).";
        $messageType = "danger";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $message = "Please enter a valid email address.";
        $messageType = "danger";

    } elseif (strlen($phone) > 20) {
        $message = "Phone number must not exceed 20 characters.";
        $messageType = "danger";

    } elseif (strlen($plainPassword) < 8) {
        $message = "Password must contain at least 8 characters.";
        $messageType = "danger";

    } elseif ($plainPassword !== $confirmPassword) {
        $message = "Passwords do not match.";
        $messageType = "danger";

    } else {

        $check = $conn->prepare("
            SELECT id
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $check->bind_param("s", $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $message = "An account with this email already exists.";
            $messageType = "danger";

        } else {

            $hashedPassword = password_hash(
                $plainPassword,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare("
                INSERT INTO users (fullname, email, phone, password)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "ssss",
                $fullname,
                $email,
                $phone,
                $hashedPassword
            );

            if ($stmt->execute()) {
                $message = "Registration successful! You can now log in.";
                $messageType = "success";

                // Clear personal form fields after successful registration.
                $fullname = "";
                $email = "";
                $phone = "";

            } else {
                $message = "Registration failed. Please try again.";
                $messageType = "danger";
            }

            $stmt->close();
        }

        $check->close();
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | Campus Marketplace</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet">

    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --text: #172554;
            --muted: #64748b;
            --border: #e5eaf2;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
            background: #f4f7fb;
            color: var(--text);
            font-family: Arial, Helvetica, sans-serif;
        }

        .navbar-custom {
            background: #fff;
            border-bottom: 1px solid var(--border);
            padding: 16px 0;
        }

        .brand {
            color: var(--primary);
            font-size: 21px;
            font-weight: 800;
            text-decoration: none;
        }

        .home-link {
            color: var(--muted);
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
        }

        .home-link:hover {
            color: var(--primary);
        }

        .register-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 38px 16px;
        }

        .register-card {
            width: 100%;
            max-width: 470px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 45px rgba(15, 23, 42, .08);
        }

        .register-header {
            padding: 30px 25px;
            color: #fff;
            text-align: center;
            background: linear-gradient(135deg, #1d4ed8, #60a5fa);
        }

        .register-icon {
            width: 68px;
            height: 68px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, .17);
            border: 1px solid rgba(255, 255, 255, .3);
            border-radius: 19px;
            font-size: 32px;
        }

        .register-header h1 {
            font-size: 26px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .register-header p {
            margin: 0;
            color: #eff6ff;
            font-size: 14px;
        }

        .register-body {
            padding: 28px 30px;
        }

        .form-label {
            color: #334155;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 7px;
        }

        .input-group-text {
            background: #f8fafc;
            border-color: #dbe3ef;
            color: var(--muted);
        }

        .form-control {
            min-height: 46px;
            border-color: #dbe3ef;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 .2rem rgba(37, 99, 235, .12);
        }

        .password-toggle {
            min-width: 46px;
            background: #fff;
            color: var(--muted);
            border-color: #dbe3ef;
        }

        .password-toggle:hover {
            color: var(--primary);
            background: #f8fafc;
        }

        .password-help {
            color: var(--muted);
            font-size: 12px;
            margin-top: 6px;
        }

        .btn-register {
            min-height: 49px;
            background: var(--primary);
            border-color: var(--primary);
            border-radius: 10px;
            color: #fff;
            font-weight: 700;
            transition: .2s;
        }

        .btn-register:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            color: #fff;
            transform: translateY(-1px);
        }

        .login-box {
            margin-top: 21px;
            padding: 16px 12px;
            background: #f8fafc;
            border: 1px solid var(--border);
            border-radius: 12px;
            text-align: center;
            color: var(--muted);
            font-size: 14px;
        }

        .login-link {
            display: inline-block;
            margin-top: 6px;
            color: var(--primary);
            font-weight: 700;
            text-decoration: none;
        }

        .login-link:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        footer {
            padding: 18px;
            text-align: center;
            color: var(--muted);
            font-size: 12px;
        }

        @media (max-width: 480px) {
            .register-body {
                padding: 23px 20px;
            }

            .register-header {
                padding: 25px 18px;
            }

            .register-header h1 {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar-custom">
    <div class="container d-flex justify-content-between align-items-center gap-3">

        <a href="../index.php" class="brand">
            <i class="bi bi-shop-window"></i>
            Campus Marketplace
        </a>

        <a href="../index.php" class="home-link">
            <i class="bi bi-arrow-left"></i>
            Home
        </a>

    </div>
</nav>

<main class="register-wrapper">

    <div class="register-card">

        <div class="register-header">

            <div class="register-icon">
                <i class="bi bi-person-plus-fill"></i>
            </div>

            <h1>Create Account</h1>

            <p>Join your campus buying and selling community.</p>

        </div>

        <div class="register-body">

            <?php if ($message !== ""): ?>
                <div class="alert alert-<?php echo e($messageType); ?>"
                     role="alert">

                    <i class="bi <?php echo $messageType === 'success'
                        ? 'bi-check-circle-fill'
                        : 'bi-exclamation-circle-fill'; ?>"></i>

                    <?php echo e($message); ?>

                    <?php if ($messageType === 'success'): ?>
                        <div class="mt-2">
                            <a href="login.php" class="alert-link">
                                Login to your account
                            </a>
                        </div>
                    <?php endif; ?>

                </div>
            <?php endif; ?>

            <form method="POST" action="" autocomplete="on">

                <div class="mb-3">
                    <label for="fullname" class="form-label">
                        Full Name
                    </label>

                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-person"></i>
                        </span>

                        <input
                            type="text"
                            id="fullname"
                            name="fullname"
                            class="form-control"
                            placeholder="Enter your full name"
                            value="<?php echo e($fullname); ?>"
                            maxlength="100"
                            autocomplete="name"
                            required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">
                        Email Address
                    </label>

                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-envelope"></i>
                        </span>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            placeholder="Enter your email"
                            value="<?php echo e($email); ?>"
                            maxlength="255"
                            autocomplete="email"
                            required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label">
                        Phone Number <span class="text-muted">(Optional)</span>
                    </label>

                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-telephone"></i>
                        </span>

                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            class="form-control"
                            placeholder="Enter your phone number"
                            value="<?php echo e($phone); ?>"
                            maxlength="20"
                            autocomplete="tel">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">
                        Password
                    </label>

                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-lock"></i>
                        </span>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            placeholder="Create a password"
                            minlength="8"
                            autocomplete="new-password"
                            required>

                        <button
                            type="button"
                            class="btn password-toggle"
                            data-toggle-password="password"
                            aria-label="Show password"
                            aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>

                    <div class="password-help">
                        Use at least 8 characters.
                    </div>
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label">
                        Confirm Password
                    </label>

                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-shield-lock"></i>
                        </span>

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            class="form-control"
                            placeholder="Re-enter your password"
                            minlength="8"
                            autocomplete="new-password"
                            required>

                        <button
                            type="button"
                            class="btn password-toggle"
                            data-toggle-password="confirm_password"
                            aria-label="Show confirm password"
                            aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button
                    type="submit"
                    name="register"
                    value="1"
                    class="btn btn-register w-100">

                    <i class="bi bi-person-check"></i>
                    Create My Account

                </button>

            </form>

            <div class="login-box">

                Already have an account?

                <br>

                <a href="login.php" class="login-link">
                    <i class="bi bi-box-arrow-in-right"></i>
                    Login Here
                </a>

            </div>

        </div>

    </div>

</main>

<footer>
    &copy; <?php echo date('Y'); ?> Campus Marketplace
</footer>

<script>
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            const inputId = button.getAttribute('data-toggle-password');
            const input = document.getElementById(inputId);
            const icon = button.querySelector('i');

            const showPassword = input.type === 'password';

            input.type = showPassword ? 'text' : 'password';

            icon.className = showPassword
                ? 'bi bi-eye-slash'
                : 'bi bi-eye';

            button.setAttribute('aria-pressed', String(showPassword));

            button.setAttribute(
                'aria-label',
                showPassword ? 'Hide password' : 'Show password'
            );
        });
    });

    const registrationForm = document.querySelector('form');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');

    registrationForm.addEventListener('submit', function (event) {
        if (password.value !== confirmPassword.value) {
            event.preventDefault();
            confirmPassword.setCustomValidity('Passwords do not match.');
            confirmPassword.reportValidity();
        } else {
            confirmPassword.setCustomValidity('');
        }
    });

    confirmPassword.addEventListener('input', function () {
        confirmPassword.setCustomValidity('');
    });
</script>

</body>
</html>

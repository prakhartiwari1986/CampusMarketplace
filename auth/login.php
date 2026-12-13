
<?php
session_start();

require_once("../config/database.php");

$message = "";
$email = "";

if (isset($_SESSION['id'])) {
    header("Location: ../dashboard/dashboard.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['login'])) {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $message = "Please enter a valid email address and password.";
    } else {

        $stmt = $conn->prepare("
            SELECT id, fullname, email, password
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password'])) {

                session_regenerate_id(true);

                $_SESSION['id'] = $user['id'];
                $_SESSION['name'] = $user['fullname'];

                header("Location: ../dashboard/dashboard.php");
                exit();

            } else {
                $message = "Invalid email or password.";
            }

        } else {
            $message = "Invalid email or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Campus Marketplace</title>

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

        .login-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 16px;
        }

        .login-card {
            width: 100%;
            max-width: 440px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 45px rgba(15, 23, 42, .08);
        }

        .login-header {
            padding: 32px 25px;
            color: #fff;
            text-align: center;
            background: linear-gradient(135deg, #1d4ed8, #60a5fa);
        }

        .login-icon {
            width: 72px;
            height: 72px;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, .17);
            border: 1px solid rgba(255, 255, 255, .3);
            border-radius: 20px;
            font-size: 34px;
        }

        .login-header h1 {
            font-size: 27px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .login-header p {
            color: #eff6ff;
            font-size: 14px;
            margin: 0;
        }

        .login-body {
            padding: 30px;
        }

        .form-label {
            color: #334155;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .input-group-text {
            background: #f8fafc;
            border-color: #dbe3ef;
            color: var(--muted);
        }

        .form-control {
            min-height: 48px;
            border-color: #dbe3ef;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 .2rem rgba(37, 99, 235, .12);
        }

        .password-toggle {
            min-width: 47px;
            color: var(--muted);
            background: #fff;
            border-color: #dbe3ef;
        }

        .password-toggle:hover {
            color: var(--primary);
            background: #f8fafc;
        }

        .btn-login {
            min-height: 49px;
            border-radius: 10px;
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
            font-weight: 700;
            transition: .2s;
        }

        .btn-login:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            color: #fff;
            transform: translateY(-1px);
        }

        .register-box {
            margin-top: 22px;
            padding: 17px 12px;
            background: #f8fafc;
            border: 1px solid var(--border);
            border-radius: 12px;
            text-align: center;
            font-size: 14px;
            color: var(--muted);
        }

        .register-link {
            display: inline-block;
            margin-top: 6px;
            color: var(--primary);
            font-weight: 700;
            text-decoration: none;
        }

        .register-link:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .security-note {
            margin-top: 20px;
            color: var(--muted);
            font-size: 12px;
            text-align: center;
        }

        footer {
            padding: 18px;
            text-align: center;
            color: var(--muted);
            font-size: 12px;
        }

        @media (max-width: 480px) {
            .login-body {
                padding: 23px 20px;
            }

            .login-header {
                padding: 27px 20px;
            }

            .login-header h1 {
                font-size: 24px;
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

<main class="login-wrapper">

    <div class="login-card">

        <div class="login-header">

            <div class="login-icon">
                <i class="bi bi-person-lock"></i>
            </div>

            <h1>Welcome Back!</h1>

            <p>Login to continue to Campus Marketplace</p>

        </div>

        <div class="login-body">

            <?php if ($message !== ""): ?>
                <div class="alert alert-danger d-flex align-items-start gap-2"
                     role="alert">

                    <i class="bi bi-exclamation-circle-fill mt-1"></i>

                    <div>
                        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                    </div>

                </div>
            <?php endif; ?>

            <form method="POST" action="" autocomplete="on">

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
                            value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                            autocomplete="username"
                            required>

                    </div>

                </div>

                <div class="mb-4">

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
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required>

                        <button
                            type="button"
                            class="btn password-toggle"
                            id="togglePassword"
                            aria-label="Show password"
                            aria-pressed="false">

                            <i class="bi bi-eye" id="eyeIcon"></i>

                        </button>

                    </div>

                </div>

                <button
                    type="submit"
                    name="login"
                    value="1"
                    class="btn btn-login w-100">

                    <i class="bi bi-box-arrow-in-right"></i>
                    Login to Your Account

                </button>

            </form>

            <div class="register-box">

                Don't have an account?

                <br>

                <a href="register.php" class="register-link">
                    <i class="bi bi-person-plus"></i>
                    Create New Account
                </a>

            </div>

            <div class="security-note">
                <i class="bi bi-shield-check"></i>
                Your account is protected by secure password verification.
            </div>

        </div>

    </div>

</main>

<footer>
    &copy; <?php echo date('Y'); ?> Campus Marketplace
</footer>

<script>
    const passwordInput = document.getElementById('password');
    const toggleButton = document.getElementById('togglePassword');
    const eyeIcon = document.getElementById('eyeIcon');

    toggleButton.addEventListener('click', function () {
        const showPassword = passwordInput.type === 'password';

        passwordInput.type = showPassword ? 'text' : 'password';

        eyeIcon.className = showPassword
            ? 'bi bi-eye-slash'
            : 'bi bi-eye';

        toggleButton.setAttribute('aria-pressed', String(showPassword));

        toggleButton.setAttribute(
            'aria-label',
            showPassword ? 'Hide password' : 'Show password'
        );
    });
</script>

</body>
</html>


<?php
session_start();

require_once("../config/database.php");

$message = "";
$email = "";

if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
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
            WHERE email = ? AND role = 'admin'
            LIMIT 1
        ");

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $admin = $result->fetch_assoc();

            if (password_verify($password, $admin['password'])) {

                session_regenerate_id(true);

                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['fullname'];

                header("Location: dashboard.php");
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

    <title>Admin Login | Campus Marketplace</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --text: #172554;
            --muted: #64748b;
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
            padding: 17px 0;
            border-bottom: 1px solid #e5eaf2;
        }

        .brand {
            color: var(--primary);
            text-decoration: none;
            font-size: 21px;
            font-weight: 800;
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
            max-width: 430px;
            background: #fff;
            border: 1px solid #e5eaf2;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 45px rgba(15, 23, 42, .08);
        }

        .login-header {
            background: linear-gradient(135deg, #1d4ed8, #3b82f6);
            color: #fff;
            padding: 32px 25px;
            text-align: center;
        }

        .admin-icon {
            width: 72px;
            height: 72px;
            margin: 0 auto 15px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, .17);
            border: 1px solid rgba(255, 255, 255, .3);
            font-size: 34px;
        }

        .login-header h1 {
            font-size: 26px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .login-header p {
            font-size: 14px;
            margin: 0;
            color: #eff6ff;
        }

        .login-body {
            padding: 30px;
        }

        .form-label {
            color: #334155;
            font-weight: 700;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .input-group-text {
            background: #f8fafc;
            color: var(--muted);
            border-color: #dbe3ef;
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
            background: #fff;
            border-color: #dbe3ef;
            color: var(--muted);
            min-width: 47px;
        }

        .password-toggle:hover {
            background: #f8fafc;
            color: var(--primary);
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

        .security-note {
            margin-top: 20px;
            padding: 12px;
            border-radius: 10px;
            background: #eff6ff;
            color: #1e40af;
            font-size: 12px;
            text-align: center;
        }

        .back-link {
            color: var(--muted);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .back-link:hover {
            color: var(--primary);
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

        <a href="../index.php" class="back-link">
            <i class="bi bi-arrow-left"></i>
            Home
        </a>
    </div>
</nav>

<main class="login-wrapper">

    <div class="login-card">

        <div class="login-header">
            <div class="admin-icon">
                <i class="bi bi-shield-lock-fill"></i>
            </div>

            <h1>Admin Login</h1>

            <p>Sign in to manage Campus Marketplace</p>
        </div>

        <div class="login-body">

            <?php if ($message !== ""): ?>
                <div class="alert alert-danger d-flex align-items-start gap-2"
                     role="alert">
                    <i class="bi bi-exclamation-circle-fill mt-1"></i>
                    <div><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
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
                            placeholder="Enter admin email"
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
                            class="btn password-toggle"
                            type="button"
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
                    Sign In as Admin
                </button>

            </form>

            <div class="security-note">
                <i class="bi bi-shield-check"></i>
                Authorized administrators only.
            </div>

            <div class="text-center mt-4">
                <a href="../index.php" class="back-link">
                    <i class="bi bi-arrow-left"></i>
                    Return to Marketplace
                </a>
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
        const isPassword = passwordInput.type === 'password';

        passwordInput.type = isPassword ? 'text' : 'password';
        eyeIcon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';

        toggleButton.setAttribute('aria-pressed', String(isPassword));
        toggleButton.setAttribute(
            'aria-label',
            isPassword ? 'Hide password' : 'Show password'
        );
    });
</script>

</body>
</html>


<?php
session_start();

if (isset($_SESSION['id'])) {
    header("Location: dashboard/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Campus Marketplace | Buy & Sell on Campus</title>
    <meta name="description" content="Buy and sell used books, electronics, bicycles and more with your campus community.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --text-dark: #172033;
            --text-muted: #64748b;
            --light-bg: #f5f8ff;
            --border: #e7edf7;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            color: var(--text-dark);
            background: #fff;
        }

        a {
            text-decoration: none;
        }

        .site-navbar {
            padding: 18px 0;
            background: rgba(255, 255, 255, 0.96);
            border-bottom: 1px solid var(--border);
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 11px;
            color: var(--text-dark);
            font-size: 21px;
            font-weight: 800;
            letter-spacing: -0.7px;
        }

        .brand-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 43px;
            height: 43px;
            border-radius: 13px;
            color: white;
            background: var(--primary);
            font-size: 21px;
        }

        .btn {
            border-radius: 10px;
            padding: 11px 21px;
            font-weight: 600;
            transition: 0.2s ease;
        }

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            transform: translateY(-1px);
        }

        .btn-outline-primary {
            color: var(--primary);
            border-color: #cbd9ff;
        }

        .btn-outline-primary:hover {
            background: var(--primary);
            border-color: var(--primary);
        }

        .hero-section {
            position: relative;
            overflow: hidden;
            padding: 85px 0 95px;
            background:
                radial-gradient(circle at 90% 15%, #e4edff 0, transparent 27%),
                linear-gradient(135deg, #f7faff 0%, #ffffff 65%);
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 14px;
            margin-bottom: 24px;
            border: 1px solid #dbe7ff;
            border-radius: 50px;
            background: #edf4ff;
            color: var(--primary-dark);
            font-size: 13px;
            font-weight: 700;
        }

        .hero-title {
            max-width: 600px;
            margin-bottom: 22px;
            font-size: clamp(38px, 5vw, 61px);
            font-weight: 800;
            line-height: 1.12;
            letter-spacing: -2.5px;
        }

        .hero-title span {
            color: var(--primary);
        }

        .hero-description {
            max-width: 510px;
            margin-bottom: 30px;
            color: var(--text-muted);
            font-size: 17px;
            line-height: 1.85;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .hero-image-wrap {
            position: relative;
            padding: 12px;
        }

        .hero-image {
            display: block;
            width: 100%;
            height: 420px;
            object-fit: cover;
            border-radius: 24px;
            box-shadow: 0 24px 60px rgba(30, 64, 175, 0.15);
        }

        .floating-card {
            position: absolute;
            bottom: 35px;
            left: -10px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 19px;
            border: 1px solid #eef2f8;
            border-radius: 15px;
            background: #fff;
            box-shadow: 0 12px 35px rgba(15, 23, 42, 0.12);
        }

        .floating-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 43px;
            height: 43px;
            border-radius: 12px;
            background: #e9f9ef;
            font-size: 22px;
        }

        .floating-card strong {
            display: block;
            font-size: 14px;
        }

        .floating-card small {
            color: var(--text-muted);
            font-size: 12px;
        }

        .features-section {
            padding: 75px 0;
        }

        .section-label {
            color: var(--primary);
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .section-title {
            margin-top: 12px;
            margin-bottom: 14px;
            font-size: clamp(28px, 4vw, 39px);
            font-weight: 800;
            letter-spacing: -1.3px;
        }

        .section-description {
            max-width: 600px;
            margin: 0 auto;
            color: var(--text-muted);
            line-height: 1.8;
        }

        .feature-card {
            height: 100%;
            padding: 28px;
            border: 1px solid var(--border);
            border-radius: 18px;
            background: #fff;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.07);
        }

        .feature-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 55px;
            height: 55px;
            margin-bottom: 21px;
            border-radius: 15px;
            background: #edf4ff;
            font-size: 26px;
        }

        .feature-card h3 {
            margin-bottom: 11px;
            font-size: 18px;
            font-weight: 700;
        }

        .feature-card p {
            margin: 0;
            color: var(--text-muted);
            font-size: 14px;
            line-height: 1.8;
        }

        .cta-section {
            padding: 25px 0 80px;
        }

        .cta-card {
            padding: 48px 30px;
            border-radius: 24px;
            color: white;
            text-align: center;
            background: linear-gradient(135deg, #2563eb, #1e40af);
        }

        .cta-card h2 {
            margin-bottom: 14px;
            font-size: clamp(27px, 4vw, 38px);
            font-weight: 800;
        }

        .cta-card p {
            max-width: 570px;
            margin: 0 auto 25px;
            color: #e5edff;
            line-height: 1.8;
        }

        .cta-card .btn {
            color: var(--primary-dark);
            background: #fff;
            border-color: #fff;
        }

        .cta-card .btn:hover {
            background: #edf4ff;
        }

        .site-footer {
            padding: 25px 0;
            border-top: 1px solid var(--border);
            background: #fff;
        }

        .footer-brand {
            color: var(--text-dark);
            font-weight: 700;
        }

        .footer-copy {
            margin: 0;
            color: var(--text-muted);
            font-size: 13px;
        }

        @media (max-width: 767px) {
            .hero-section {
                padding: 55px 0 65px;
            }

            .hero-title {
                letter-spacing: -1.5px;
            }

            .hero-description {
                font-size: 15px;
            }

            .hero-image {
                height: 300px;
            }

            .hero-image-wrap {
                margin-top: 25px;
                padding: 5px;
            }

            .floating-card {
                left: 0;
                bottom: 20px;
            }

            .features-section {
                padding: 55px 0;
            }

            .cta-card {
                padding: 38px 22px;
            }

            .navbar-brand {
                font-size: 17px;
            }

            .brand-icon {
                width: 37px;
                height: 37px;
            }

            .site-navbar .btn {
                padding: 9px 12px;
                font-size: 13px;
            }
        }
    </style>
</head>

<body>

<!-- Navigation -->
<nav class="navbar site-navbar">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <span class="brand-icon">🎓</span>
            <span>Campus Marketplace</span>
        </a>

        <div class="d-flex align-items-center gap-2">
            <a href="auth/login.php" class="btn btn-outline-primary">
                Login
            </a>

            <a href="auth/register.php" class="btn btn-primary">
                Register
            </a>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-4">

            <div class="col-lg-6">
                <div class="hero-badge">
                    <span>✦</span>
                    Your campus, your marketplace
                </div>

                <h1 class="hero-title">
                    Buy & Sell on <span>Campus</span> with Ease
                </h1>

                <p class="hero-description">
                    Give your unused items a new home. Discover affordable
                    books, electronics, calculators, bicycles and more from
                    your campus community.
                </p>

                <div class="hero-actions">
                    <a href="auth/register.php" class="btn btn-primary btn-lg">
                        Get Started <span class="ms-2">→</span>
                    </a>

                    <a href="auth/login.php" class="btn btn-outline-primary btn-lg">
                        Explore Marketplace
                    </a>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="hero-image-wrap">
                    <img
                        src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1000&q=85"
                        alt="Students studying together on campus"
                        class="hero-image"
                    >

                    <div class="floating-card">
                        <div class="floating-icon">♻️</div>
                        <div>
                            <strong>Buy. Sell. Reuse.</strong>
                            <small>Smart shopping for students</small>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Features Section -->
<section class="features-section">
    <div class="container">

        <div class="text-center mb-5">
            <div class="section-label">Why Campus Marketplace?</div>
            <h2 class="section-title">Everything You Need, in One Place</h2>
            <p class="section-description">
                A simple way for students to find useful items, save money,
                and connect with their campus community.
            </p>
        </div>

        <div class="row g-4">

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">📚</div>
                    <h3>Affordable Books</h3>
                    <p>
                        Find used textbooks, study materials and academic
                        resources at student-friendly prices.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">💻</div>
                    <h3>Buy & Sell Gadgets</h3>
                    <p>
                        Discover laptops, calculators, electronics and other
                        useful items shared by fellow students.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">🤝</div>
                    <h3>Connect with Students</h3>
                    <p>
                        Contact sellers, discuss products and make it easier
                        to find items within your campus community.
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="cta-section">
    <div class="container">
        <div class="cta-card">
            <h2>Ready to Join Your Campus Marketplace?</h2>

            <p>
                Create your account to list items, discover great deals,
                and connect with other students.
            </p>

            <a href="auth/register.php" class="btn btn-lg">
                Create Your Free Account →
            </a>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="site-footer">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <a href="index.php" class="footer-brand">
                🎓 Campus Marketplace
            </a>

            <p class="footer-copy">
                © <?php echo date("Y"); ?> Campus Marketplace. All rights reserved.
            </p>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

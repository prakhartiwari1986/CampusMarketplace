
<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once("../config/database.php");

$user_id = (int) $_SESSION['id'];

$stmt = $conn->prepare("
    SELECT *
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

$notifications = [];
$unreadCount = 0;

while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;

    if ((int)$row['is_read'] === 0) {
        $unreadCount++;
    }
}

$totalCount = count($notifications);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notifications | Campus Marketplace</title>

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
            background: #ffffff;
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
            padding: 0 18px 35px;
        }

        .page-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 18px;
            margin-bottom: 25px;
        }

        .heading-title {
            font-size: 28px;
            font-weight: 800;
            margin: 0 0 7px;
        }

        .subtitle {
            color: var(--muted);
            margin: 0;
            font-size: 14px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .summary-icon {
            width: 48px;
            height: 48px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #dbeafe;
            color: var(--primary);
            font-size: 23px;
            flex-shrink: 0;
        }

        .summary-label {
            color: var(--muted);
            font-size: 13px;
            margin-bottom: 4px;
        }

        .summary-number {
            font-size: 25px;
            font-weight: 800;
            line-height: 1.2;
        }

        .notification-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 15px;
            margin-bottom: 15px;
            padding: 21px;
            display: flex;
            gap: 16px;
            transition: box-shadow .2s, transform .2s;
        }

        .notification-card:hover {
            box-shadow: 0 8px 22px rgba(15, 23, 42, .06);
            transform: translateY(-2px);
        }

        .notification-card.unread {
            border-left: 4px solid var(--primary);
            background: #fbfdff;
        }

        .notification-icon {
            width: 45px;
            height: 45px;
            border-radius: 13px;
            background: #eff6ff;
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
            flex-shrink: 0;
        }

        .notification-content {
            flex: 1;
            min-width: 0;
        }

        .notification-title {
            font-size: 17px;
            font-weight: 750;
            margin: 0 0 8px;
            overflow-wrap: anywhere;
        }

        .notification-message {
            color: #475569;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 12px;
            overflow-wrap: anywhere;
            white-space: pre-wrap;
        }

        .notification-date {
            font-size: 12px;
            color: var(--muted);
        }

        .status-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            padding: 5px 9px;
            border-radius: 20px;
            margin-bottom: 9px;
        }

        .badge-unread {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .badge-read {
            background: #dcfce7;
            color: #166534;
        }

        .notification-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 14px;
        }

        .btn {
            border-radius: 9px;
            font-weight: 600;
        }

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .empty-state {
            text-align: center;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 55px 20px;
        }

        .empty-icon {
            width: 75px;
            height: 75px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
            border-radius: 50%;
            background: #eff6ff;
            color: var(--primary);
            font-size: 34px;
        }

        .empty-state h3 {
            font-size: 21px;
            font-weight: 750;
        }

        .empty-state p {
            color: var(--muted);
            margin: 8px 0 20px;
        }

        @media (max-width: 576px) {
            .page-wrapper {
                margin-top: 25px;
                padding-left: 12px;
                padding-right: 12px;
            }

            .heading-title {
                font-size: 24px;
            }

            .summary-grid {
                gap: 10px;
            }

            .summary-card {
                padding: 13px;
                gap: 10px;
            }

            .summary-icon {
                width: 39px;
                height: 39px;
                font-size: 19px;
            }

            .summary-number {
                font-size: 21px;
            }

            .notification-card {
                padding: 15px;
                gap: 11px;
            }

            .notification-icon {
                width: 38px;
                height: 38px;
                font-size: 18px;
            }

            .notification-title {
                font-size: 15px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar-custom">
    <div class="container d-flex align-items-center justify-content-between gap-3">
        <a class="brand" href="../index.php">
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
            <h1 class="heading-title">
                <i class="bi bi-bell-fill text-primary"></i>
                Notifications
            </h1>

            <p class="subtitle">
                Stay updated with your Campus Marketplace activity.
            </p>
        </div>

        <a href="../dashboard/dashboard.php"
           class="btn btn-light border">
            <i class="bi bi-arrow-left"></i>
            Back to Dashboard
        </a>
    </div>

    <div class="summary-grid">

        <div class="summary-card">
            <div class="summary-icon">
                <i class="bi bi-bell"></i>
            </div>

            <div>
                <div class="summary-label">Total Notifications</div>
                <div class="summary-number">
                    <?php echo $totalCount; ?>
                </div>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon">
                <i class="bi bi-envelope"></i>
            </div>

            <div>
                <div class="summary-label">Unread Notifications</div>
                <div class="summary-number">
                    <?php echo $unreadCount; ?>
                </div>
            </div>
        </div>

    </div>

    <?php if ($totalCount > 0): ?>

        <?php foreach ($notifications as $row): ?>

            <?php $isUnread = ((int)$row['is_read'] === 0); ?>

            <div class="notification-card <?php echo $isUnread ? 'unread' : ''; ?>">

                <div class="notification-icon">
                    <i class="bi <?php echo $isUnread ? 'bi-bell-fill' : 'bi-check-circle-fill'; ?>"></i>
                </div>

                <div class="notification-content">

                    <span class="status-badge <?php echo $isUnread ? 'badge-unread' : 'badge-read'; ?>">
                        <?php echo $isUnread ? 'UNREAD' : 'READ'; ?>
                    </span>

                    <h2 class="notification-title">
                        <?php echo htmlspecialchars($row['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                    </h2>

                    <p class="notification-message"><?php
                        echo htmlspecialchars($row['message'] ?? '', ENT_QUOTES, 'UTF-8');
                    ?></p>

                    <div class="notification-date">
                        <i class="bi bi-clock"></i>

                        <?php
                        $timestamp = strtotime($row['created_at'] ?? '');

                        echo $timestamp
                            ? date("d M Y, h:i A", $timestamp)
                            : "Date unavailable";
                        ?>
                    </div>

                    <div class="notification-actions">

                        <?php if ($isUnread): ?>
                            <a href="mark_read.php?id=<?php echo (int)$row['id']; ?>"
                               class="btn btn-primary btn-sm">
                                <i class="bi bi-check2-circle"></i>
                                Mark as Read
                            </a>
                        <?php endif; ?>

                        <a href="delete_notification.php?id=<?php echo (int)$row['id']; ?>"
                           class="btn btn-outline-danger btn-sm"
                           onclick="return confirm('Are you sure you want to delete this notification?');">
                            <i class="bi bi-trash"></i>
                            Delete
                        </a>

                    </div>

                </div>
            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-state">
            <div class="empty-icon">
                <i class="bi bi-bell-slash"></i>
            </div>

            <h3>No Notifications Yet</h3>

            <p>
                You are all caught up! New notifications will appear here.
            </p>

            <a href="../dashboard/dashboard.php" class="btn btn-primary">
                <i class="bi bi-speedometer2"></i>
                Return to Dashboard
            </a>
        </div>

    <?php endif; ?>

</main>

</body>
</html>

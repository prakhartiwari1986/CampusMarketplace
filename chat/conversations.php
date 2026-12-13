
<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once("../config/database.php");

$user_id = (int) $_SESSION['id'];

$sql = "
SELECT
    p.id AS product_id,
    p.title,

    CASE
        WHEN m.sender_id = ? THEN receiver.fullname
        ELSE sender.fullname
    END AS other_user,

    CASE
        WHEN m.sender_id = ? THEN m.receiver_id
        ELSE m.sender_id
    END AS other_user_id,

    MAX(m.sent_at) AS last_message

FROM messages m

INNER JOIN products p
    ON p.id = m.product_id

INNER JOIN users sender
    ON sender.id = m.sender_id

INNER JOIN users receiver
    ON receiver.id = m.receiver_id

WHERE m.sender_id = ? OR m.receiver_id = ?

GROUP BY
    p.id,
    other_user,
    other_user_id

ORDER BY last_message DESC
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "iiii",
    $user_id,
    $user_id,
    $user_id,
    $user_id
);

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Conversations | Campus Marketplace</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f6fb;
            color: #1e293b;
            font-family: Arial, sans-serif;
        }

        .navbar-custom {
            background: #ffffff;
            border-bottom: 1px solid #e5eaf2;
            padding: 16px 0;
        }

        .brand {
            text-decoration: none;
            color: #2563eb;
            font-size: 20px;
            font-weight: 800;
        }

        .brand i {
            margin-right: 7px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            border: 1px solid #dbe3ef;
            color: #334155;
            text-decoration: none;
            padding: 10px 15px;
            border-radius: 11px;
            font-size: 14px;
            font-weight: 600;
            transition: .2s;
        }

        .back-btn:hover {
            background: #eff6ff;
            color: #1d4ed8;
            border-color: #93c5fd;
        }

        .page-container {
            max-width: 950px;
            margin: 35px auto;
            padding: 0 16px;
        }

        .page-heading {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .heading-icon {
            width: 56px;
            height: 56px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            color: #ffffff;
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            font-size: 25px;
        }

        .page-heading h1 {
            font-size: 27px;
            font-weight: 800;
            margin: 0 0 5px;
        }

        .page-heading p {
            margin: 0;
            font-size: 14px;
            color: #64748b;
        }

        .conversation-count {
            margin-left: auto;
            background: #dbeafe;
            color: #1d4ed8;
            border-radius: 30px;
            padding: 8px 13px;
            font-size: 13px;
            font-weight: 700;
            white-space: nowrap;
        }

        .conversation-card {
            background: #ffffff;
            border: 1px solid #e5eaf2;
            border-radius: 17px;
            margin-bottom: 16px;
            padding: 21px;
            display: flex;
            align-items: center;
            gap: 17px;
            box-shadow: 0 5px 18px rgba(15, 23, 42, .035);
            transition: transform .2s, box-shadow .2s, border-color .2s;
        }

        .conversation-card:hover {
            transform: translateY(-2px);
            border-color: #bfdbfe;
            box-shadow: 0 10px 25px rgba(37, 99, 235, .08);
        }

        .user-avatar {
            width: 55px;
            height: 55px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 22px;
            font-weight: 800;
        }

        .conversation-details {
            flex: 1;
            min-width: 0;
        }

        .user-name {
            margin: 0 0 8px;
            font-size: 17px;
            font-weight: 750;
            overflow-wrap: anywhere;
        }

        .product-name {
            color: #475569;
            font-size: 14px;
            margin-bottom: 9px;
            overflow-wrap: anywhere;
        }

        .product-name i {
            color: #2563eb;
            margin-right: 5px;
        }

        .last-activity {
            color: #94a3b8;
            font-size: 12px;
        }

        .last-activity i {
            margin-right: 5px;
        }

        .open-chat-btn {
            flex-shrink: 0;
            background: #2563eb;
            color: #ffffff;
            border-radius: 11px;
            text-decoration: none;
            padding: 11px 15px;
            font-size: 13px;
            font-weight: 700;
            transition: .2s;
        }

        .open-chat-btn:hover {
            background: #1d4ed8;
            color: #ffffff;
        }

        .empty-state {
            background: #ffffff;
            border: 1px solid #e5eaf2;
            border-radius: 20px;
            padding: 55px 20px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(15, 23, 42, .03);
        }

        .empty-icon {
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #eff6ff;
            color: #2563eb;
            font-size: 35px;
        }

        .empty-state h2 {
            font-size: 21px;
            font-weight: 750;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 22px;
        }

        .marketplace-btn {
            display: inline-block;
            padding: 12px 18px;
            border-radius: 11px;
            background: #2563eb;
            color: #ffffff;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
        }

        .marketplace-btn:hover {
            background: #1d4ed8;
            color: #ffffff;
        }

        .page-footer {
            text-align: center;
            color: #94a3b8;
            font-size: 12px;
            padding: 10px 0 30px;
        }

        @media (max-width: 600px) {
            .page-container {
                margin-top: 23px;
            }

            .page-heading {
                gap: 11px;
                flex-wrap: wrap;
            }

            .heading-icon {
                width: 46px;
                height: 46px;
                font-size: 21px;
            }

            .page-heading h1 {
                font-size: 22px;
            }

            .conversation-count {
                margin-left: 57px;
            }

            .conversation-card {
                padding: 15px;
                gap: 12px;
                flex-wrap: wrap;
            }

            .user-avatar {
                width: 45px;
                height: 45px;
                font-size: 18px;
            }

            .conversation-details {
                width: calc(100% - 60px);
                flex: 1;
            }

            .user-name {
                font-size: 15px;
            }

            .open-chat-btn {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>

<body>

<!-- Top Navigation -->
<nav class="navbar-custom">
    <div class="container d-flex align-items-center justify-content-between gap-3">

        <a href="../index.php" class="brand">
            <i class="bi bi-mortarboard-fill"></i> Campus Marketplace
        </a>

        <a href="../dashboard/dashboard.php" class="back-btn">
            <i class="bi bi-arrow-left"></i>
            Back to Dashboard
        </a>

    </div>
</nav>

<main class="page-container">

    <!-- Page Heading -->
    <div class="page-heading">

        <div class="heading-icon">
            <i class="bi bi-chat-dots-fill"></i>
        </div>

        <div>
            <h1>My Conversations</h1>
            <p>Connect with buyers and sellers about products.</p>
        </div>

        <div class="conversation-count">
            <i class="bi bi-chat-left-text me-1"></i>
            <?php echo $result->num_rows; ?>
            <?php echo $result->num_rows === 1 ? 'Chat' : 'Chats'; ?>
        </div>

    </div>

    <!-- Conversation List -->
    <?php if ($result->num_rows > 0): ?>

        <?php while ($row = $result->fetch_assoc()): ?>

            <?php
                $otherUser = $row['other_user'] ?: 'User';
                $initial = strtoupper(substr($otherUser, 0, 1));

                $chatUrl = "chat.php?product="
                    . (int)$row['product_id']
                    . "&seller="
                    . (int)$row['other_user_id'];

                $lastActivity = 'No date available';

                if (!empty($row['last_message'])) {
                    $timestamp = strtotime($row['last_message']);

                    if ($timestamp !== false) {
                        $lastActivity = date('d M Y, h:i A', $timestamp);
                    }
                }
            ?>

            <div class="conversation-card">

                <div class="user-avatar">
                    <?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>
                </div>

                <div class="conversation-details">

                    <h2 class="user-name">
                        <?php echo htmlspecialchars($otherUser, ENT_QUOTES, 'UTF-8'); ?>
                    </h2>

                    <div class="product-name">
                        <i class="bi bi-box-seam"></i>
                        <?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>

                    <div class="last-activity">
                        <i class="bi bi-clock"></i>
                        Last activity: <?php echo htmlspecialchars($lastActivity, ENT_QUOTES, 'UTF-8'); ?>
                    </div>

                </div>

                <a href="<?php echo htmlspecialchars($chatUrl, ENT_QUOTES, 'UTF-8'); ?>"
                   class="open-chat-btn">

                    <i class="bi bi-chat-square-text me-1"></i>
                    Open Chat
                    <i class="bi bi-arrow-right ms-1"></i>

                </a>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty-state">

            <div class="empty-icon">
                <i class="bi bi-chat-square-dots"></i>
            </div>

            <h2>No Conversations Yet</h2>

            <p>
                Your conversations will appear here when you start chatting
                with a buyer or seller.
            </p>

            <a href="../marketplace/index.php" class="marketplace-btn">
                <i class="bi bi-shop me-2"></i>
                Explore Marketplace
            </a>

        </div>

    <?php endif; ?>

</main>

<footer class="page-footer">
    Campus Marketplace &copy; <?php echo date('Y'); ?>
</footer>

</body>
</html>


<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once("../config/database.php");

$sender_id = (int) $_SESSION['id'];

if (!isset($_GET['seller'], $_GET['product'])) {
    die("Invalid Request");
}

$receiver_id = (int) $_GET['seller'];
$product_id  = (int) $_GET['product'];

if ($receiver_id <= 0 || $product_id <= 0) {
    die("Invalid Request");
}

/* Fetch product and seller details */
$stmt = $conn->prepare("
    SELECT p.*, u.fullname AS seller_name
    FROM products p
    INNER JOIN users u ON p.user_id = u.id
    WHERE p.id = ?
");

$stmt->bind_param("i", $product_id);
$stmt->execute();

$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    die("Product not found");
}

/* Determine chat participant */
if ($sender_id === (int)$product['user_id']) {
    // Current user is the seller
    $stmt = $conn->prepare("
        SELECT fullname
        FROM users
        WHERE id = ?
    ");

    $stmt->bind_param("i", $receiver_id);
    $stmt->execute();

    $chatUserData = $stmt->get_result()->fetch_assoc();

    if (!$chatUserData) {
        die("Chat user not found");
    }

    $chatUser = $chatUserData['fullname'];
} else {
    // Current user is the buyer
    if ($receiver_id !== (int)$product['user_id']) {
        die("Invalid chat participant");
    }

    $chatUser = $product['seller_name'];
}

$chatUser = $chatUser ?: "User";
$initial = strtoupper(substr($chatUser, 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Campus Marketplace | Live Chat</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, sans-serif;
            background: #f3f6fb;
            color: #1e293b;
        }

        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e5eaf2;
            padding: 15px 0;
        }

        .brand {
            font-size: 20px;
            font-weight: 800;
            color: #2563eb;
            text-decoration: none;
        }

        .brand i {
            margin-right: 7px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid #dbe3ef;
            background: #ffffff;
            color: #334155;
            padding: 10px 15px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: .2s;
        }

        .back-btn:hover {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1d4ed8;
        }

        .page-container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 15px;
        }

        .chat-card {
            background: #ffffff;
            border: 1px solid #e5eaf2;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 12px 35px rgba(15, 23, 42, .07);
        }

        .chat-header {
            padding: 22px 25px;
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .avatar {
            width: 55px;
            height: 55px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255, 255, 255, .2);
            border: 2px solid rgba(255, 255, 255, .65);
            font-size: 23px;
            font-weight: 800;
        }

        .person-name {
            margin: 0 0 6px;
            font-size: 19px;
            font-weight: 700;
        }

        .product-label {
            font-size: 13px;
            color: #e0e7ff;
            overflow-wrap: anywhere;
        }

        .chat-status {
            margin-left: auto;
            align-self: flex-start;
            background: rgba(255, 255, 255, .16);
            border-radius: 20px;
            padding: 7px 11px;
            font-size: 12px;
            white-space: nowrap;
        }

        .chat-status i {
            font-size: 8px;
            margin-right: 5px;
        }

        .chat-body {
            padding: 22px;
            background: #f8fafc;
        }

        #chatBox {
            height: 430px;
            overflow-y: auto;
            padding: 18px;
            background: #ffffff;
            border: 1px solid #e8edf5;
            border-radius: 16px;
            overflow-wrap: anywhere;
        }

        .loading-message {
            min-height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 10px;
            color: #64748b;
            text-align: center;
        }

        .loading-message i {
            font-size: 30px;
            color: #2563eb;
        }

        .chat-footer {
            padding: 18px 22px 22px;
            border-top: 1px solid #edf0f5;
            background: #ffffff;
        }

        .message-input {
            min-height: 52px;
            border: 1px solid #dbe3ef;
            border-radius: 14px !important;
            padding: 13px 16px;
            box-shadow: none !important;
        }

        .message-input:focus {
            border-color: #60a5fa;
        }

        .send-btn {
            min-width: 115px;
            border: 0;
            border-radius: 14px !important;
            background: #2563eb;
            color: #ffffff;
            font-weight: 700;
            padding: 12px 18px;
        }

        .send-btn:hover {
            background: #1d4ed8;
            color: #ffffff;
        }

        .send-btn:disabled {
            opacity: .65;
        }

        .footer-note {
            margin-top: 12px;
            color: #94a3b8;
            font-size: 12px;
            text-align: center;
        }

        @media (max-width: 576px) {
            .page-container {
                margin: 18px auto;
                padding: 0 10px;
            }

            .chat-card {
                border-radius: 16px;
            }

            .chat-header {
                padding: 17px;
                gap: 11px;
            }

            .avatar {
                width: 45px;
                height: 45px;
                font-size: 19px;
            }

            .person-name {
                font-size: 16px;
            }

            .chat-status {
                display: none;
            }

            .chat-body {
                padding: 12px;
            }

            #chatBox {
                height: 55vh;
                min-height: 300px;
                padding: 12px;
            }

            .chat-footer {
                padding: 14px 12px;
            }

            .send-btn {
                min-width: auto;
                padding: 12px 14px;
            }

            .send-text {
                display: none;
            }
        }
    </style>
</head>

<body>

<!-- Navigation -->
<nav class="topbar">
    <div class="container d-flex align-items-center justify-content-between gap-3">
        <a href="../index.php" class="brand">
            <i class="bi bi-mortarboard-fill"></i> Campus Marketplace
        </a>

        <a href="javascript:void(0)" class="back-btn" id="backButton">
            <i class="bi bi-arrow-left"></i>
            <span>Back</span>
        </a>
    </div>
</nav>

<!-- Chat Page -->
<main class="page-container">

    <div class="chat-card">

        <!-- Chat Header -->
        <div class="chat-header">

            <div class="avatar">
                <?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>
            </div>

            <div class="flex-grow-1" style="min-width: 0;">
                <h1 class="person-name">
                    <?php echo htmlspecialchars($chatUser, ENT_QUOTES, 'UTF-8'); ?>
                </h1>

                <div class="product-label">
                    <i class="bi bi-box-seam me-1"></i>
                    Discussing:
                    <?php echo htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8'); ?>
                </div>
            </div>

            <div class="chat-status">
                <i class="bi bi-circle-fill"></i> Live Chat
            </div>

        </div>

        <!-- Messages -->
        <div class="chat-body">

            <div id="chatBox" aria-live="polite">
                <div class="loading-message">
                    <i class="bi bi-chat-dots"></i>
                    <span>Loading your conversation...</span>
                </div>
            </div>

        </div>

        <!-- Message Input -->
        <div class="chat-footer">

            <form id="chatForm">
                <input type="hidden" id="receiver_id"
                       value="<?php echo $receiver_id; ?>">

                <input type="hidden" id="product_id"
                       value="<?php echo $product_id; ?>">

                <div class="d-flex gap-2">
                    <input
                        type="text"
                        id="message"
                        class="form-control message-input"
                        placeholder="Write your message..."
                        autocomplete="off"
                        maxlength="2000"
                        required
                    >

                    <button type="submit" class="btn send-btn" id="sendButton">
                        <i class="bi bi-send-fill me-sm-2"></i>
                        <span class="send-text">Send</span>
                    </button>
                </div>
            </form>

            <div class="footer-note">
                <i class="bi bi-shield-check me-1"></i>
                Keep your conversation respectful and safe.
            </div>

        </div>

    </div>

</main>

<script>
$(function () {

    let loadingMessages = false;
    let sendingMessage = false;
    let previousMessageHTML = null;

    // Back button: return to the previous page, or homepage as fallback.
    $("#backButton").on("click", function () {
        if (window.history.length > 1) {
            window.history.back();
        } else {
            window.location.href = "../index.php";
        }
    });

    function loadMessages() {
        if (loadingMessages) return;

        loadingMessages = true;

        const chatBox = $("#chatBox")[0];
        const wasNearBottom =
            chatBox.scrollHeight - chatBox.scrollTop - chatBox.clientHeight < 100;

        $.ajax({
            url: "fetch_messages.php",
            type: "POST",
            data: {
                receiver_id: $("#receiver_id").val(),
                product_id: $("#product_id").val()
            },
            success: function (data) {
                const newHTML = String(data);

                if (newHTML !== previousMessageHTML) {
                    $("#chatBox").html(newHTML);
                    previousMessageHTML = newHTML;

                    // Keep the view at the bottom when the user is already there.
                    if (wasNearBottom) {
                        chatBox.scrollTop = chatBox.scrollHeight;
                    }
                }
            },
            error: function () {
                if (previousMessageHTML === null) {
                    $("#chatBox").html(
                        '<div class="loading-message">' +
                        '<i class="bi bi-wifi-off"></i>' +
                        '<span>Unable to load messages. Please try again.</span>' +
                        '</div>'
                    );
                }
            },
            complete: function () {
                loadingMessages = false;
            }
        });
    }

    loadMessages();

    // Refresh conversation every two seconds.
    setInterval(loadMessages, 2000);

    $("#chatForm").on("submit", function (e) {
        e.preventDefault();

        const message = $("#message").val().trim();

        if (!message || sendingMessage) return;

        sendingMessage = true;
        $("#sendButton").prop("disabled", true);

        $.ajax({
            url: "send_message.php",
            type: "POST",
            data: {
                receiver_id: $("#receiver_id").val(),
                product_id: $("#product_id").val(),
                message: message
            },
            success: function (response) {
                if (String(response).trim() === "success") {
                    $("#message").val("");
                    previousMessageHTML = null;
                    loadMessages();
                } else {
                    alert(String(response).trim() || "Message could not be sent.");
                }
            },
            error: function () {
                alert("Unable to send your message. Please try again.");
            },
            complete: function () {
                sendingMessage = false;
                $("#sendButton").prop("disabled", false);
                $("#message").trigger("focus");
            }
        });
    });

});
</script>

</body>
</html>

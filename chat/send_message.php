
<?php
session_start();

require_once("../config/database.php");
require_once("../notifications/create_notification.php");

// Check login
if (!isset($_SESSION['id'])) {
    http_response_code(401);
    exit("Login Required");
}

// Validate request
if (
    !isset($_POST['receiver_id']) ||
    !isset($_POST['product_id']) ||
    !isset($_POST['message'])
) {
    http_response_code(400);
    exit("Invalid Request");
}

// Get values
$sender_id   = (int) $_SESSION['id'];
$receiver_id = (int) $_POST['receiver_id'];
$product_id  = (int) $_POST['product_id'];
$message     = trim($_POST['message']);

// Validate values
if ($message === "") {
    http_response_code(400);
    exit("Message cannot be empty");
}

if (
    $receiver_id <= 0 ||
    $product_id <= 0 ||
    $receiver_id === $sender_id
) {
    http_response_code(400);
    exit("Invalid recipient or product");
}

// Prepare message query
$stmt = $conn->prepare("
    INSERT INTO messages
    (sender_id, receiver_id, product_id, message)
    VALUES (?, ?, ?, ?)
");

if (!$stmt) {
    error_log("Message prepare failed: " . $conn->error);
    http_response_code(500);
    exit("Database Error");
}

$stmt->bind_param(
    "iiis",
    $sender_id,
    $receiver_id,
    $product_id,
    $message
);

// Save message
if ($stmt->execute()) {

    $stmt->close();

    // Create notification for receiver
    $notificationCreated = createNotification(
        $conn,
        $receiver_id,
        "New Message",
        "You have received a new message."
    );

    if (!$notificationCreated) {
        error_log(
            "Message saved, but notification creation failed."
        );
    }

    echo "success";

} else {
    error_log("Message insert failed: " . $stmt->error);
    $stmt->close();

    http_response_code(500);
    exit("Database Error");
}

$conn->close();
?>

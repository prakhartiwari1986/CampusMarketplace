
<?php

function createNotification($conn, $user_id, $title, $message)
{
    $stmt = $conn->prepare("
        INSERT INTO notifications (user_id, title, message)
        VALUES (?, ?, ?)
    ");

    if (!$stmt) {
        error_log("Notification prepare failed: " . $conn->error);
        return false;
    }

    $stmt->bind_param("iss", $user_id, $title, $message);

    if (!$stmt->execute()) {
        error_log("Notification insert failed: " . $stmt->error);
        $stmt->close();
        return false;
    }

    $stmt->close();
    return true;
}

?>

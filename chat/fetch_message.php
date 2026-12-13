<?php
session_start();

if (!isset($_SESSION['id'])) {
    exit();
}

include("../config/database.php");

$current_user = $_SESSION['id'];

if (!isset($_POST['receiver_id']) || !isset($_POST['product_id'])) {
    exit();
}

$receiver_id = (int)$_POST['receiver_id'];
$product_id  = (int)$_POST['product_id'];

$sql = "
SELECT
    m.*,
    u.fullname
FROM messages m
INNER JOIN users u
ON m.sender_id = u.id
WHERE
(
    (m.sender_id=? AND m.receiver_id=?)
    OR
    (m.sender_id=? AND m.receiver_id=?)
)
AND m.product_id=?
ORDER BY m.sent_at ASC
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "iiiii",
    $current_user,
    $receiver_id,
    $receiver_id,
    $current_user,
    $product_id
);

$stmt->execute();

$result = $stmt->get_result();

if($result->num_rows==0)
{
    echo "<p class='text-center text-muted'>No messages yet.</p>";
    exit();
}

while($row=$result->fetch_assoc())
{

    if($row['sender_id']==$current_user)
    {
?>

<div class="message me">

<div class="bubble">

<?php echo nl2br(htmlspecialchars($row['message'])); ?>

<br>

<small>

<?php echo date("d M Y h:i A",strtotime($row['sent_at'])); ?>

</small>

</div>

</div>

<?php

    }
    else
    {

?>

<div class="message other">

<strong>

<?php echo htmlspecialchars($row['fullname']); ?>

</strong>

<div class="bubble">

<?php echo nl2br(htmlspecialchars($row['message'])); ?>

<br>

<small>

<?php echo date("d M Y h:i A",strtotime($row['sent_at'])); ?>

</small>

</div>

</div>

<?php

    }

}
?>
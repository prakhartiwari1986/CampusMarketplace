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
?>
<div style="text-align:center;color:#999;padding:40px;">
<i class="bi bi-chat-dots" style="font-size:50px;"></i>
<br><br>
No messages yet.<br>
Start the conversation 👋
</div>
<?php
exit();
}

while($row=$result->fetch_assoc())
{

if($row['sender_id']==$current_user)
{
?>

<div style="display:flex;justify-content:flex-end;margin-bottom:18px;">

<div style="max-width:70%;">

<div
style="
background:#0d6efd;
color:white;
padding:12px 18px;
border-radius:20px 20px 5px 20px;
display:inline-block;
font-size:15px;
box-shadow:0 3px 8px rgba(0,0,0,.15);
">

<?php echo nl2br(htmlspecialchars($row['message'])); ?>

</div>

<div
style="
font-size:11px;
color:#777;
margin-top:5px;
text-align:right;
">

<?php echo date("d M h:i A",strtotime($row['sent_at'])); ?>

&nbsp;

✔✔

</div>

</div>

</div>

<?php
}
else
{
?>

<div style="display:flex;margin-bottom:18px;">

<div style="max-width:70%;">

<div
style="
font-size:13px;
font-weight:bold;
color:#555;
margin-bottom:5px;
">

<?php echo htmlspecialchars($row['fullname']); ?>

</div>

<div
style="
background:white;
padding:12px 18px;
border-radius:20px 20px 20px 5px;
border:1px solid #ddd;
display:inline-block;
font-size:15px;
box-shadow:0 3px 8px rgba(0,0,0,.08);
">

<?php echo nl2br(htmlspecialchars($row['message'])); ?>

</div>

<div
style="
font-size:11px;
color:#777;
margin-top:5px;
">

<?php echo date("d M h:i A",strtotime($row['sent_at'])); ?>

</div>

</div>

</div>

<?php
}
}

$stmt->close();
$conn->close();
?>
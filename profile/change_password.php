<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/database.php");

$user_id = $_SESSION['id'];
$message = "";

if (isset($_POST['change_password'])) {

    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Get current password hash
    $stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!password_verify($current_password, $user['password'])) {

        $message = "<div class='alert alert-danger'>Current password is incorrect.</div>";

    } elseif ($new_password != $confirm_password) {

        $message = "<div class='alert alert-danger'>New passwords do not match.</div>";

    } elseif (strlen($new_password) < 6) {

        $message = "<div class='alert alert-danger'>Password must be at least 6 characters.</div>";

    } else {

        $hash = password_hash($new_password, PASSWORD_DEFAULT);

        $update = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $update->bind_param("si", $hash, $user_id);

        if ($update->execute()) {

            $message = "<div class='alert alert-success'>Password changed successfully.</div>";

        } else {

            $message = "<div class='alert alert-danger'>Unable to change password.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>

<title>Change Password</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body>

<div class="container mt-5">

<div class="row justify-content-center">

<div class="col-md-6">

<div class="card">

<div class="card-header bg-warning">

<h3>Change Password</h3>

</div>

<div class="card-body">

<?php echo $message; ?>

<form method="POST">

<label class="form-label">
Current Password
</label>

<input
type="password"
name="current_password"
class="form-control mb-3"
required>

<label class="form-label">
New Password
</label>

<input
type="password"
name="new_password"
class="form-control mb-3"
required>

<label class="form-label">
Confirm Password
</label>

<input
type="password"
name="confirm_password"
class="form-control mb-3"
required>

<button
type="submit"
name="change_password"
class="btn btn-success">

Change Password

</button>

<a href="profile.php"
class="btn btn-secondary">

Cancel

</a>

</form>

</div>

</div>

</div>

</div>

</div>

</body>
</html>
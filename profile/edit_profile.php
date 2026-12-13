<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/database.php");

$user_id = $_SESSION['id'];
$message = "";

/* Load Current User Data */
$stmt = $conn->prepare("SELECT fullname, email, phone FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

/* Update Profile */
if (isset($_POST['update'])) {

    $fullname = trim($_POST['fullname']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);

    /* Check if email already exists for another user */
    $check = $conn->prepare("SELECT id FROM users WHERE email=? AND id!=?");
    $check->bind_param("si", $email, $user_id);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {

        $message = "<div class='alert alert-danger'>Email already exists.</div>";

    } else {

        $stmt = $conn->prepare("
            UPDATE users
            SET fullname=?, email=?, phone=?
            WHERE id=?
        ");

        $stmt->bind_param("sssi", $fullname, $email, $phone, $user_id);

        if ($stmt->execute()) {

            $_SESSION['name'] = $fullname;

            $message = "<div class='alert alert-success'>Profile updated successfully.</div>";

            /* Refresh displayed data */
            $user['fullname'] = $fullname;
            $user['email'] = $email;
            $user['phone'] = $phone;

        } else {

            $message = "<div class='alert alert-danger'>Update failed.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>

<title>Edit Profile</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body>

<div class="container mt-5">

<div class="row justify-content-center">

<div class="col-md-6">

<div class="card">

<div class="card-header bg-primary text-white">

<h3>Edit Profile</h3>

</div>

<div class="card-body">

<?php echo $message; ?>

<form method="POST">

<label class="form-label">Full Name</label>

<input
type="text"
name="fullname"
class="form-control mb-3"
value="<?php echo htmlspecialchars($user['fullname']); ?>"
required>

<label class="form-label">Email</label>

<input
type="email"
name="email"
class="form-control mb-3"
value="<?php echo htmlspecialchars($user['email']); ?>"
required>

<label class="form-label">Phone</label>

<input
type="text"
name="phone"
class="form-control mb-3"
value="<?php echo htmlspecialchars($user['phone']); ?>"
required>

<button
type="submit"
name="update"
class="btn btn-success">

Update Profile

</button>

<a href="profile.php" class="btn btn-secondary">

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
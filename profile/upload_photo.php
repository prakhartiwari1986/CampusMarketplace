<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

include("../config/database.php");

$user_id = $_SESSION['id'];
$message = "";

/* Get Current Photo */

$stmt = $conn->prepare("SELECT profile_photo FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if(isset($_POST['upload']))
{
    if(isset($_FILES['photo']) && $_FILES['photo']['error']==0)
    {
        $allowed = array("jpg","jpeg","png");

        $fileName = $_FILES['photo']['name'];
        $tmpName = $_FILES['photo']['tmp_name'];
        $size = $_FILES['photo']['size'];

        $extension = strtolower(pathinfo($fileName,PATHINFO_EXTENSION));

        if(!in_array($extension,$allowed))
        {
            $message="<div class='alert alert-danger'>
            Only JPG, JPEG and PNG files are allowed.
            </div>";
        }
        elseif($size>2*1024*1024)
        {
            $message="<div class='alert alert-danger'>
            Maximum file size is 2MB.
            </div>";
        }
        else
        {
            $newFileName=time()."_".$user_id.".".$extension;

            move_uploaded_file(
                $tmpName,
                "../assets/profile/".$newFileName
            );

            /* Delete old photo */

            if($user['profile_photo']!="default.png")
            {
                $old="../assets/profile/".$user['profile_photo'];

                if(file_exists($old))
                {
                    unlink($old);
                }
            }

            $update=$conn->prepare("
            UPDATE users
            SET profile_photo=?
            WHERE id=?
            ");

            $update->bind_param(
            "si",
            $newFileName,
            $user_id
            );

            if($update->execute())
            {
                $message="<div class='alert alert-success'>
                Photo uploaded successfully.
                </div>";

                $user['profile_photo']=$newFileName;
            }
        }
    }
}
?>

<!DOCTYPE html>

<html>

<head>

<title>Upload Profile Photo</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

</head>

<body>

<div class="container mt-5">

<div class="row justify-content-center">

<div class="col-md-6">

<div class="card">

<div class="card-header bg-success text-white">

<h3>Upload Profile Photo</h3>

</div>

<div class="card-body text-center">

<?php echo $message; ?>

<img
src="../assets/profile/<?php echo htmlspecialchars($user['profile_photo']); ?>"
width="170"
height="170"
class="rounded-circle border mb-3">

<form
method="POST"
enctype="multipart/form-data">

<input
type="file"
name="photo"
class="form-control mb-3"
accept=".jpg,.jpeg,.png"
required>

<button
name="upload"
class="btn btn-success">

Upload Photo

</button>

<a
href="profile.php"
class="btn btn-secondary">

Back

</a>

</form>

</div>

</div>

</div>

</div>

</div>

</body>

</html>
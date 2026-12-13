
<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once("../config/database.php");

$message = "";
$messageType = "danger";

$title = "";
$category = "Books";
$description = "";
$price = "";

$categories = [
    "Books",
    "Laptop",
    "Calculator",
    "Bicycle",
    "Electronics",
    "Furniture",
    "Stationery",
    "Other"
];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['addProduct'])) {

    $user_id = (int) $_SESSION['id'];
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');

    if ($title === "" || $description === "" || $price === "") {
        $message = "Please fill in all required fields.";
    } elseif (!in_array($category, $categories, true)) {
        $message = "Please select a valid category.";
    } elseif (!is_numeric($price) || (float) $price <= 0) {
        $message = "Please enter a valid price greater than zero.";
    } else {

        $image = "";
        $uploadSuccess = true;

        // Validate and upload image
        if (
            isset($_FILES['image']) &&
            $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {
            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                $message = "Image upload failed. Please try again.";
                $uploadSuccess = false;
            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                $message = "Image size must be 5 MB or less.";
                $uploadSuccess = false;
            } else {
                $tmpPath = $_FILES['image']['tmp_name'];

                $imageInfo = @getimagesize($tmpPath);
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($tmpPath);

                $allowedTypes = [
                    "image/jpeg" => "jpg",
                    "image/png"  => "png",
                    "image/gif"  => "gif",
                    "image/webp" => "webp"
                ];

                if (
                    $imageInfo === false ||
                    !isset($allowedTypes[$mimeType])
                ) {
                    $message = "Please upload a valid JPG, PNG, GIF or WEBP image.";
                    $uploadSuccess = false;
                } else {
                    $targetDir = "../uploads/";

                    if (
                        !is_dir($targetDir) &&
                        !mkdir($targetDir, 0755, true)
                    ) {
                        $message = "Unable to create the uploads folder.";
                        $uploadSuccess = false;
                    } else {
                        $filename = bin2hex(random_bytes(16))
                            . "." . $allowedTypes[$mimeType];

                        $targetFile = $targetDir . $filename;

                        if (move_uploaded_file($tmpPath, $targetFile)) {
                            $image = $filename;
                        } else {
                            $message = "Unable to save the uploaded image.";
                            $uploadSuccess = false;
                        }
                    }
                }
            }
        }

        if ($uploadSuccess) {
            $stmt = $conn->prepare("
                INSERT INTO products
                    (user_id, title, category, description, price, image)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            if (!$stmt) {
                error_log("Add product prepare failed: " . $conn->error);
                $message = "Unable to add product right now.";
            } else {
                $numericPrice = (float) $price;

                $stmt->bind_param(
                    "isssds",
                    $user_id,
                    $title,
                    $category,
                    $description,
                    $numericPrice,
                    $image
                );

                if ($stmt->execute()) {
                    $stmt->close();
                    header("Location: my_products.php?added=1");
                    exit();
                } else {
                    error_log("Add product failed: " . $stmt->error);
                    $message = "Product could not be added. Please try again.";
                    $stmt->close();

                    // Remove uploaded image if database insertion failed
                    if ($image !== "" && is_file("../uploads/" . $image)) {
                        unlink("../uploads/" . $image);
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Product | Campus Marketplace</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/style.css">

    <style>
        body {
            background: #f5f7fc;
            color: #1e293b;
            font-family: "Segoe UI", Arial, sans-serif;
        }

        .page-container {
            max-width: 900px;
            margin: 40px auto;
        }

        .page-heading {
            color: #172554;
            font-weight: 750;
        }

        .form-card {
            background: #fff;
            border: 1px solid #e8edf5;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 8px 28px rgba(30, 41, 59, 0.07);
        }

        .form-header {
            background: linear-gradient(120deg, #3157d5, #657fee);
            color: white;
            padding: 25px 30px;
        }

        .form-header h2 {
            font-weight: 750;
            margin-bottom: 6px;
        }

        .form-header p {
            margin: 0;
            color: #edf1ff;
        }

        .form-content {
            padding: 30px;
        }

        .form-label {
            font-weight: 650;
            color: #334155;
        }

        .form-control,
        .form-select {
            border-color: #dce3ee;
            border-radius: 9px;
            padding: 11px 13px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #718af0;
            box-shadow: 0 0 0 3px rgba(49, 87, 213, 0.12);
        }

        .btn-primary {
            background: #3157d5;
            border-color: #3157d5;
        }

        .btn-primary:hover {
            background: #2546b7;
            border-color: #2546b7;
        }

        .image-preview {
            display: none;
            width: 100%;
            max-height: 230px;
            object-fit: contain;
            margin-top: 15px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 8px;
            background: #f8fafc;
        }

        .helper-text {
            color: #64748b;
            font-size: 13px;
        }

        @media (max-width: 576px) {
            .page-container {
                margin: 20px auto;
            }

            .form-header,
            .form-content {
                padding: 22px;
            }
        }
    </style>
</head>

<body>

<div class="container page-container">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>
            <h1 class="page-heading h2 mb-1">
                <i class="bi bi-plus-square text-primary"></i>
                Add Product
            </h1>

            <p class="text-secondary mb-0">
                List your item on the campus marketplace.
            </p>
        </div>

        <a href="../dashboard/dashboard.php"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i>
            Dashboard
        </a>

    </div>

    <div class="form-card">

        <div class="form-header">
            <h2 class="h4">
                <i class="bi bi-bag-plus me-2"></i>
                Product Information
            </h2>

            <p>Enter the details of the item you want to sell.</p>
        </div>

        <div class="form-content">

            <?php if ($message !== "") { ?>
                <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> alert-dismissible fade show"
                     role="alert">

                    <?php echo htmlspecialchars($message); ?>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"
                            aria-label="Close"></button>
                </div>
            <?php } ?>

            <form method="POST"
                  enctype="multipart/form-data"
                  id="productForm">

                <div class="mb-3">
                    <label for="title" class="form-label">
                        Product Title <span class="text-danger">*</span>
                    </label>

                    <input
                        type="text"
                        id="title"
                        name="title"
                        class="form-control"
                        placeholder="e.g. Engineering Mathematics Book"
                        maxlength="255"
                        value="<?php echo htmlspecialchars($title); ?>"
                        required>
                </div>

                <div class="mb-3">
                    <label for="category" class="form-label">
                        Category <span class="text-danger">*</span>
                    </label>

                    <select id="category"
                            name="category"
                            class="form-select"
                            required>

                        <?php foreach ($categories as $cat) { ?>
                            <option
                                value="<?php echo htmlspecialchars($cat); ?>"
                                <?php echo ($category === $cat) ? 'selected' : ''; ?>>

                                <?php echo htmlspecialchars($cat); ?>

                            </option>
                        <?php } ?>

                    </select>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">
                        Description <span class="text-danger">*</span>
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        class="form-control"
                        rows="5"
                        placeholder="Describe the condition and details of your product..."
                        required><?php echo htmlspecialchars($description); ?></textarea>
                </div>

                <div class="mb-3">
                    <label for="price" class="form-label">
                        Price (₹) <span class="text-danger">*</span>
                    </label>

                    <div class="input-group">
                        <span class="input-group-text">₹</span>

                        <input
                            type="number"
                            id="price"
                            name="price"
                            class="form-control"
                            min="0.01"
                            max="99999999"
                            step="0.01"
                            placeholder="Enter your asking price"
                            value="<?php echo htmlspecialchars((string) $price); ?>"
                            required>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="image" class="form-label">
                        Product Image
                    </label>

                    <input
                        type="file"
                        id="image"
                        name="image"
                        class="form-control"
                        accept=".jpg,.jpeg,.png,.gif,.webp,image/jpeg,image/png,image/gif,image/webp">

                    <div class="helper-text mt-2">
                        JPG, PNG, GIF or WEBP. Maximum file size: 5 MB.
                    </div>

                    <img id="imagePreview"
                         class="image-preview"
                         alt="Selected product image preview">
                </div>

                <div class="d-flex flex-wrap gap-2">

                    <button
                        type="submit"
                        name="addProduct"
                        value="1"
                        class="btn btn-primary btn-lg">

                        <i class="bi bi-check-circle me-1"></i>
                        Add Product
                    </button>

                    <a href="my_products.php"
                       class="btn btn-outline-secondary btn-lg">

                        <i class="bi bi-box-seam me-1"></i>
                        My Products
                    </a>

                </div>

            </form>

        </div>
    </div>

    <p class="text-center text-secondary small mt-4">
        Campus Marketplace &copy; <?php echo date("Y"); ?>
    </p>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
const imageInput = document.getElementById("image");
const imagePreview = document.getElementById("imagePreview");

imageInput.addEventListener("change", function () {
    const file = this.files && this.files[0];

    if (!file) {
        imagePreview.removeAttribute("src");
        imagePreview.style.display = "none";
        return;
    }

    const allowedTypes = [
        "image/jpeg",
        "image/png",
        "image/gif",
        "image/webp"
    ];

    if (!allowedTypes.includes(file.type) || file.size > 5 * 1024 * 1024) {
        alert("Choose a JPG, PNG, GIF or WEBP image up to 5 MB.");
        this.value = "";
        imagePreview.removeAttribute("src");
        imagePreview.style.display = "none";
        return;
    }

    imagePreview.src = URL.createObjectURL(file);
    imagePreview.style.display = "block";
});
</script>

</body>
</html>

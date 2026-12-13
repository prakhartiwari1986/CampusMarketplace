
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once("../config/database.php");

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: products.php");
    exit();
}

$product_id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");

if (!$stmt) {
    die("Unable to load product.");
}

$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    $stmt->close();
    header("Location: products.php?error=notfound");
    exit();
}

$product = $result->fetch_assoc();
$stmt->close();

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$message = "";
$title = $product['title'];
$category = $product['category'];
$price = $product['price'];
$description = $product['description'];
$status = $product['status'];

$uploadDir = __DIR__ . '/../uploads/';
$allowedExtensions = array('jpg', 'jpeg', 'png', 'gif', 'webp');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = trim($_POST['status'] ?? '');

    $image = $product['image'];
    $newImagePath = '';
    $oldImagePath = '';

    if ($title === '' || $category === '' || $description === '') {
        $message = '<div class="edit-alert error"><i class="fas fa-exclamation-circle"></i> Please fill in all required fields.</div>';
    } elseif (!is_numeric($price) || (float)$price < 0) {
        $message = '<div class="edit-alert error"><i class="fas fa-exclamation-circle"></i> Enter a valid non-negative price.</div>';
    } elseif (!in_array($status, array('Available', 'Sold'), true)) {
        $message = '<div class="edit-alert error"><i class="fas fa-exclamation-circle"></i> Select a valid product status.</div>';
    } else {

        $uploadError = '';

        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                $uploadError = "Image upload failed. Please try again.";
            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                $uploadError = "Image size must be 5 MB or less.";
            } else {

                $originalName = $_FILES['image']['name'];
                $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

                $imageInfo = @getimagesize($_FILES['image']['tmp_name']);

                if (!in_array($extension, $allowedExtensions, true) || $imageInfo === false) {
                    $uploadError = "Upload a valid JPG, JPEG, PNG, GIF, or WEBP image.";
                } elseif (!is_dir($uploadDir) || !is_writable($uploadDir)) {
                    $uploadError = "The uploads folder is missing or not writable.";
                } else {

                    $safeFileName = uniqid('product_', true) . '.' . $extension;
                    $newImagePath = $uploadDir . $safeFileName;

                    if (move_uploaded_file($_FILES['image']['tmp_name'], $newImagePath)) {
                        $oldImagePath = $uploadDir . basename((string)$product['image']);
                        $image = $safeFileName;
                    } else {
                        $uploadError = "Could not save the uploaded image.";
                    }
                }
            }
        }

        if ($uploadError !== '') {
            $message = '<div class="edit-alert error"><i class="fas fa-exclamation-circle"></i> ' . e($uploadError) . '</div>';
        } else {

            $stmt = $conn->prepare("
                UPDATE products
                SET title = ?,
                    category = ?,
                    price = ?,
                    description = ?,
                    status = ?,
                    image = ?
                WHERE id = ?
            ");

            if (!$stmt) {
                if ($newImagePath !== '' && file_exists($newImagePath)) {
                    unlink($newImagePath);
                }

                $message = '<div class="edit-alert error">Unable to prepare the product update.</div>';
            } else {

                $priceValue = (float)$price;

                $stmt->bind_param(
                    "ssdsssi",
                    $title,
                    $category,
                    $priceValue,
                    $description,
                    $status,
                    $image,
                    $product_id
                );

                if ($stmt->execute()) {
                    $stmt->close();

                    // Remove the previous image only after the database update succeeds.
                    if (
                        $newImagePath !== '' &&
                        $oldImagePath !== '' &&
                        is_file($oldImagePath) &&
                        realpath($oldImagePath) !== realpath($newImagePath)
                    ) {
                        unlink($oldImagePath);
                    }

                    header("Location: products.php?updated=1");
                    exit();
                } else {
                    if ($newImagePath !== '' && file_exists($newImagePath)) {
                        unlink($newImagePath);
                    }

                    $stmt->close();

                    $message = '<div class="edit-alert error"><i class="fas fa-exclamation-circle"></i> Product update failed. Please try again.</div>';
                }
            }
        }
    }
}

$currentImage = basename((string)($product['image'] ?? ''));
$currentImagePath = $uploadDir . $currentImage;
$currentImageExists = $currentImage !== '' && is_file($currentImagePath);

include("includes/header.php");
?>

<style>
.edit-product-page {
    min-height: calc(100vh - 75px);
    padding: 28px;
    background: #f5f7fc;
}

.edit-product-page,
.edit-product-page * {
    box-sizing: border-box;
}

.edit-product-page .page-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 24px;
}

.edit-product-page .heading-left {
    display: flex;
    align-items: center;
    gap: 14px;
}

.edit-product-page .heading-icon {
    width: 52px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #e8efff;
    color: #2457d6;
    border-radius: 15px;
    font-size: 22px;
}

.edit-product-page .page-heading h2 {
    margin: 0;
    font-size: 25px;
    font-weight: 750;
    color: #172b4d;
}

.edit-product-page .page-heading p {
    margin: 5px 0 0;
    color: #78869a;
    font-size: 13px;
}

.edit-product-page .edit-card {
    background: #fff;
    border: 1px solid #e9edf5;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 5px 24px rgba(31, 50, 90, 0.05);
}

.edit-product-page .edit-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 20px 25px;
    background: #fff;
    border-bottom: 1px solid #edf0f6;
}

.edit-product-page .edit-card-header h4 {
    margin: 0;
    font-size: 17px;
    font-weight: 700;
    color: #172b4d;
}

.edit-product-page .product-id {
    padding: 7px 12px;
    background: #eef3ff;
    color: #2457d6;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
}

.edit-product-page .edit-card-body {
    padding: 26px;
}

.edit-product-page .form-section {
    margin-bottom: 25px;
}

.edit-product-page .section-title {
    margin-bottom: 16px;
    padding-bottom: 10px;
    border-bottom: 1px solid #edf0f6;
    color: #2457d6;
    font-size: 13px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: .6px;
}

.edit-product-page .form-label {
    display: block;
    margin-bottom: 8px;
    color: #43536c;
    font-size: 13px;
    font-weight: 650;
}

.edit-product-page .form-control,
.edit-product-page .form-select {
    width: 100%;
    min-height: 44px;
    border: 1px solid #dfe5ef;
    border-radius: 10px;
    padding: 10px 13px;
    background-color: #fff;
    color: #243653;
    font-size: 14px;
    box-shadow: none;
}

.edit-product-page .form-control:focus,
.edit-product-page .form-select:focus {
    border-color: #7195f4;
    outline: 0;
    box-shadow: 0 0 0 3px rgba(36, 87, 214, .09);
}

.edit-product-page textarea.form-control {
    min-height: 130px;
    resize: vertical;
    line-height: 1.6;
}

.edit-product-page .field-help {
    margin-top: 7px;
    color: #8793a7;
    font-size: 12px;
}

.edit-product-page .image-preview-box {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 220px;
    padding: 18px;
    background: #f7f9fd;
    border: 1px dashed #d7dfed;
    border-radius: 13px;
}

.edit-product-page .current-image {
    display: block;
    max-width: 100%;
    max-height: 250px;
    object-fit: contain;
    border-radius: 9px;
}

.edit-product-page .no-image {
    text-align: center;
    color: #8793a7;
    font-size: 13px;
}

.edit-product-page .no-image i {
    display: block;
    margin-bottom: 10px;
    font-size: 45px;
}

.edit-product-page .edit-alert {
    padding: 13px 16px;
    border-radius: 10px;
    margin-bottom: 22px;
    font-size: 13px;
}

.edit-product-page .edit-alert.error {
    color: #b42332;
    background: #fff0f0;
    border: 1px solid #ffd5d5;
}

.edit-product-page .action-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    padding-top: 22px;
    border-top: 1px solid #edf0f6;
}

.edit-product-page .action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 18px;
    border: 0;
    border-radius: 9px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 650;
    cursor: pointer;
    transition: .2s ease;
}

.edit-product-page .action-btn:hover {
    transform: translateY(-1px);
    filter: brightness(.97);
}

.edit-product-page .btn-save {
    background: #2457d6;
    color: #fff;
}

.edit-product-page .btn-cancel {
    background: #edf0f5;
    color: #43536c;
}

@media (max-width: 767px) {
    .edit-product-page {
        padding: 16px;
    }

    .edit-product-page .edit-card-body {
        padding: 17px;
    }

    .edit-product-page .page-heading h2 {
        font-size: 21px;
    }

    .edit-product-page .action-btn {
        flex: 1 1 130px;
    }
}
</style>

<?php include("includes/sidebar.php"); ?>

<div class="content flex-grow-1">

    <?php include("includes/navbar.php"); ?>

    <main class="edit-product-page">

        <div class="page-heading">
            <div class="heading-left">
                <div class="heading-icon">
                    <i class="fas fa-edit"></i>
                </div>

                <div>
                    <h2>Edit Product</h2>
                    <p>Update product information, pricing, status, and image.</p>
                </div>
            </div>

            <a href="products.php" class="action-btn btn-cancel">
                <i class="fas fa-arrow-left"></i>
                Back to Products
            </a>
        </div>

        <div class="edit-card">

            <div class="edit-card-header">
                <h4>
                    <i class="fas fa-box-open me-2"></i>
                    Product Information
                </h4>

                <span class="product-id">
                    Product #<?php echo (int)$product['id']; ?>
                </span>
            </div>

            <div class="edit-card-body">

                <?php echo $message; ?>

                <form method="POST" enctype="multipart/form-data">

                    <div class="form-section">

                        <h6 class="section-title">Basic Information</h6>

                        <div class="row g-4">

                            <div class="col-md-6">
                                <label class="form-label" for="title">
                                    Product Title <span class="text-danger">*</span>
                                </label>

                                <input
                                    type="text"
                                    id="title"
                                    name="title"
                                    class="form-control"
                                    maxlength="255"
                                    value="<?php echo e($title); ?>"
                                    required
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="category">
                                    Category <span class="text-danger">*</span>
                                </label>

                                <input
                                    type="text"
                                    id="category"
                                    name="category"
                                    class="form-control"
                                    maxlength="150"
                                    value="<?php echo e($category); ?>"
                                    required
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="price">
                                    Price (₹) <span class="text-danger">*</span>
                                </label>

                                <input
                                    type="number"
                                    id="price"
                                    name="price"
                                    class="form-control"
                                    min="0"
                                    step="0.01"
                                    value="<?php echo e($price); ?>"
                                    required
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="status">
                                    Sale Status
                                </label>

                                <select id="status" name="status" class="form-select">
                                    <option value="Available" <?php echo $status === 'Available' ? 'selected' : ''; ?>>
                                        Available
                                    </option>

                                    <option value="Sold" <?php echo $status === 'Sold' ? 'selected' : ''; ?>>
                                        Sold
                                    </option>
                                </select>

                                <div class="field-help">
                                    Choose whether the product is available or sold.
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="description">
                                    Product Description <span class="text-danger">*</span>
                                </label>

                                <textarea
                                    id="description"
                                    name="description"
                                    class="form-control"
                                    rows="5"
                                    required
                                ><?php echo e($description); ?></textarea>
                            </div>

                        </div>

                    </div>

                    <div class="form-section">

                        <h6 class="section-title">Product Image</h6>

                        <div class="row g-4 align-items-start">

                            <div class="col-md-5">

                                <label class="form-label">Current Image</label>

                                <div class="image-preview-box">

                                    <?php if ($currentImageExists): ?>

                                        <img
                                            src="../uploads/<?php echo rawurlencode($currentImage); ?>"
                                            alt="Current product image"
                                            class="current-image"
                                        >

                                    <?php else: ?>

                                        <div class="no-image">
                                            <i class="fas fa-image"></i>
                                            No image available
                                        </div>

                                    <?php endif; ?>

                                </div>

                            </div>

                            <div class="col-md-7">

                                <label class="form-label" for="image">
                                    Upload New Image
                                </label>

                                <input
                                    type="file"
                                    id="image"
                                    name="image"
                                    class="form-control"
                                    accept=".jpg,.jpeg,.png,.gif,.webp,image/jpeg,image/png,image/gif,image/webp"
                                >

                                <div class="field-help">
                                    JPG, JPEG, PNG, GIF, or WEBP. Maximum file size: 5 MB.
                                    Leave empty to keep the current image.
                                </div>

                                <div id="imagePreviewContainer" style="display:none; margin-top:16px;">
                                    <label class="form-label">New Image Preview</label>
                                    <div class="image-preview-box">
                                        <img
                                            id="imagePreview"
                                            src=""
                                            alt="New image preview"
                                            class="current-image"
                                        >
                                    </div>
                                </div>

                            </div>

                        </div>

                    </div>

                    <div class="action-bar">

                        <button
                            type="submit"
                            name="update"
                            value="1"
                            class="action-btn btn-save"
                        >
                            <i class="fas fa-save"></i>
                            Update Product
                        </button>

                        <a href="products.php" class="action-btn btn-cancel">
                            <i class="fas fa-times"></i>
                            Cancel
                        </a>

                    </div>

                </form>

            </div>

        </div>

    </main>

</div>

<script>
(function () {
    var input = document.getElementById('image');
    var preview = document.getElementById('imagePreview');
    var container = document.getElementById('imagePreviewContainer');

    if (!input || !preview || !container) {
        return;
    }

    input.addEventListener('change', function () {
        var file = this.files && this.files[0];

        if (!file) {
            preview.src = '';
            container.style.display = 'none';
            return;
        }

        var allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp'
        ];

        if (allowedTypes.indexOf(file.type) === -1) {
            alert('Please select a valid JPG, PNG, GIF, or WEBP image.');
            this.value = '';
            preview.src = '';
            container.style.display = 'none';
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            alert('Image size must be 5 MB or less.');
            this.value = '';
            preview.src = '';
            container.style.display = 'none';
            return;
        }

        var reader = new FileReader();

        reader.onload = function (event) {
            preview.src = event.target.result;
            container.style.display = 'block';
        };

        reader.readAsDataURL(file);
    });
})();
</script>

<?php include("includes/footer.php"); ?>

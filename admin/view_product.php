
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

$product_id = (int) $_GET['id'];

$stmt = $conn->prepare("
    SELECT
        products.*,
        users.fullname,
        users.email,
        users.phone
    FROM products
    INNER JOIN users ON products.user_id = users.id
    WHERE products.id = ?
");

if (!$stmt) {
    die("Unable to load product details.");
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

$imageName = basename((string)($product['image'] ?? ''));
$imagePath = __DIR__ . '/../uploads/' . $imageName;
$imageExists = !empty($imageName) && is_file($imagePath);

$createdAt = !empty($product['created_at'])
    ? date("d M Y, h:i A", strtotime($product['created_at']))
    : 'Not available';

$status = isset($product['status']) ? $product['status'] : 'Unknown';
$approvalStatus = isset($product['approval_status'])
    ? $product['approval_status']
    : 'Unknown';

include("includes/header.php");
?>

<style>
.product-detail-page {
    padding: 28px;
    background: #f5f7fc;
    min-height: calc(100vh - 75px);
}

.product-detail-page,
.product-detail-page * {
    box-sizing: border-box;
}

.product-detail-page .page-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 24px;
}

.product-detail-page .heading-left {
    display: flex;
    align-items: center;
    gap: 14px;
}

.product-detail-page .heading-icon {
    width: 52px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 15px;
    background: #e8efff;
    color: #2457d6;
    font-size: 23px;
}

.product-detail-page .page-heading h2 {
    margin: 0;
    color: #172b4d;
    font-size: 25px;
    font-weight: 750;
}

.product-detail-page .page-heading p {
    color: #78869a;
    font-size: 13px;
    margin: 5px 0 0;
}

.product-detail-page .detail-card {
    background: #fff;
    border: 1px solid #e9edf5;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 5px 24px rgba(31, 50, 90, 0.05);
}

.product-detail-page .detail-card-header {
    padding: 20px 25px;
    background: #fff;
    border-bottom: 1px solid #edf0f6;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.product-detail-page .detail-card-header h4 {
    color: #172b4d;
    font-size: 17px;
    font-weight: 700;
    margin: 0;
}

.product-detail-page .product-id {
    background: #eef3ff;
    color: #2457d6;
    padding: 7px 12px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
}

.product-detail-page .detail-card-body {
    padding: 26px;
}

.product-detail-page .product-image-panel {
    background: #f7f9fd;
    border: 1px solid #edf0f6;
    border-radius: 15px;
    min-height: 280px;
    padding: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.product-detail-page .product-image {
    width: 100%;
    max-height: 330px;
    object-fit: contain;
    border-radius: 10px;
}

.product-detail-page .no-image {
    text-align: center;
    color: #96a2b5;
}

.product-detail-page .no-image i {
    display: block;
    font-size: 55px;
    margin-bottom: 12px;
}

.product-detail-page .section-title {
    color: #2457d6;
    font-size: 13px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: .7px;
    margin: 0 0 15px;
}

.product-detail-page .detail-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    margin-bottom: 0;
    border: 1px solid #edf0f6;
    border-radius: 12px;
    overflow: hidden;
}

.product-detail-page .detail-table th,
.product-detail-page .detail-table td {
    padding: 13px 15px;
    border-bottom: 1px solid #edf0f6;
    vertical-align: top;
    font-size: 13px;
    overflow-wrap: anywhere;
}

.product-detail-page .detail-table tr:last-child th,
.product-detail-page .detail-table tr:last-child td {
    border-bottom: none;
}

.product-detail-page .detail-table th {
    width: 35%;
    background: #f8faff;
    color: #65748b;
    font-weight: 650;
}

.product-detail-page .detail-table td {
    color: #243653;
    font-weight: 500;
}

.product-detail-page .detail-section {
    margin-top: 26px;
}

.product-detail-page .description-box {
    padding: 16px;
    background: #f8faff;
    border: 1px solid #edf0f6;
    border-radius: 12px;
    color: #43536c;
    font-size: 14px;
    line-height: 1.7;
    overflow-wrap: anywhere;
    min-height: 65px;
}

.product-detail-page .status-badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 750;
    text-transform: capitalize;
}

.product-detail-page .status-available,
.product-detail-page .status-approved {
    background: #e4f8ed;
    color: #16804a;
}

.product-detail-page .status-sold,
.product-detail-page .status-rejected {
    background: #ffebeb;
    color: #c43636;
}

.product-detail-page .status-pending {
    background: #fff3d9;
    color: #9b6800;
}

.product-detail-page .status-unknown {
    background: #edf0f5;
    color: #64748b;
}

.product-detail-page .action-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 25px;
    padding-top: 22px;
    border-top: 1px solid #edf0f6;
}

.product-detail-page .action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 16px;
    border: 0;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 650;
    text-decoration: none;
    transition: .2s ease;
}

.product-detail-page .action-btn:hover {
    transform: translateY(-1px);
    filter: brightness(.96);
}

.product-detail-page .btn-edit {
    background: #fff1d6;
    color: #936000;
}

.product-detail-page .btn-delete {
    background: #ffebeb;
    color: #c43636;
}

.product-detail-page .btn-back {
    background: #edf0f5;
    color: #43536c;
}

.product-detail-page .btn-primary-custom {
    background: #2457d6;
    color: #fff;
}

@media (max-width: 767px) {
    .product-detail-page {
        padding: 16px;
    }

    .product-detail-page .detail-card-body {
        padding: 16px;
    }

    .product-detail-page .page-heading h2 {
        font-size: 21px;
    }

    .product-detail-page .product-image-panel {
        min-height: 220px;
        margin-bottom: 24px;
    }

    .product-detail-page .detail-table th,
    .product-detail-page .detail-table td {
        padding: 11px 10px;
        font-size: 12px;
    }

    .product-detail-page .detail-table th {
        width: 38%;
    }

    .product-detail-page .action-btn {
        flex: 1 1 130px;
    }
}
</style>

<?php include("includes/sidebar.php"); ?>

<div class="content flex-grow-1">

    <?php include("includes/navbar.php"); ?>

    <main class="product-detail-page">

        <div class="page-heading">
            <div class="heading-left">
                <div class="heading-icon">
                    <i class="fas fa-box-open"></i>
                </div>

                <div>
                    <h2>Product Details</h2>
                    <p>View product information and seller details.</p>
                </div>
            </div>

            <a href="products.php" class="action-btn btn-back">
                <i class="fas fa-arrow-left"></i>
                Back to Products
            </a>
        </div>

        <div class="detail-card">

            <div class="detail-card-header">
                <h4>
                    <i class="fas fa-info-circle me-2"></i>
                    Product Information
                </h4>

                <span class="product-id">
                    Product #<?php echo (int)$product['id']; ?>
                </span>
            </div>

            <div class="detail-card-body">

                <div class="row g-4">

                    <div class="col-lg-4 col-md-5">

                        <h6 class="section-title">Product Image</h6>

                        <div class="product-image-panel">

                            <?php if ($imageExists): ?>

                                <img
                                    src="../uploads/<?php echo rawurlencode($imageName); ?>"
                                    alt="<?php echo e($product['title']); ?>"
                                    class="product-image"
                                >

                            <?php else: ?>

                                <div class="no-image">
                                    <i class="fas fa-image"></i>
                                    <div>No product image available</div>
                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                    <div class="col-lg-8 col-md-7">

                        <h6 class="section-title">Product Information</h6>

                        <table class="detail-table">

                            <tr>
                                <th>Product ID</th>
                                <td><?php echo (int)$product['id']; ?></td>
                            </tr>

                            <tr>
                                <th>Product Name</th>
                                <td><?php echo e($product['title']); ?></td>
                            </tr>

                            <tr>
                                <th>Category</th>
                                <td><?php echo e($product['category']); ?></td>
                            </tr>

                            <tr>
                                <th>Price</th>
                                <td>
                                    <strong>
                                        ₹<?php echo number_format((float)$product['price'], 2); ?>
                                    </strong>
                                </td>
                            </tr>

                            <tr>
                                <th>Sale Status</th>
                                <td>
                                    <?php
                                    $saleClass = 'status-unknown';

                                    if (strcasecmp($status, 'Available') === 0) {
                                        $saleClass = 'status-available';
                                    } elseif (strcasecmp($status, 'Sold') === 0) {
                                        $saleClass = 'status-sold';
                                    }
                                    ?>

                                    <span class="status-badge <?php echo $saleClass; ?>">
                                        <?php echo e($status); ?>
                                    </span>
                                </td>
                            </tr>

                            <tr>
                                <th>Approval Status</th>
                                <td>
                                    <?php
                                    $approvalClass = 'status-unknown';

                                    if (strcasecmp($approvalStatus, 'Approved') === 0) {
                                        $approvalClass = 'status-approved';
                                    } elseif (strcasecmp($approvalStatus, 'Pending') === 0) {
                                        $approvalClass = 'status-pending';
                                    } elseif (strcasecmp($approvalStatus, 'Rejected') === 0) {
                                        $approvalClass = 'status-rejected';
                                    }
                                    ?>

                                    <span class="status-badge <?php echo $approvalClass; ?>">
                                        <?php echo e($approvalStatus); ?>
                                    </span>
                                </td>
                            </tr>

                            <tr>
                                <th>Posted On</th>
                                <td><?php echo e($createdAt); ?></td>
                            </tr>

                        </table>

                    </div>

                </div>

                <div class="detail-section">

                    <h6 class="section-title">Product Description</h6>

                    <div class="description-box">
                        <?php
                        echo !empty($product['description'])
                            ? nl2br(e($product['description']))
                            : 'No description provided.';
                        ?>
                    </div>

                </div>

                <div class="detail-section">

                    <h6 class="section-title">Seller Information</h6>

                    <table class="detail-table">

                        <tr>
                            <th>Seller Name</th>
                            <td><?php echo e($product['fullname']); ?></td>
                        </tr>

                        <tr>
                            <th>Seller Email</th>
                            <td>
                                <?php if (!empty($product['email'])): ?>
                                    <a href="mailto:<?php echo e($product['email']); ?>">
                                        <?php echo e($product['email']); ?>
                                    </a>
                                <?php else: ?>
                                    Not provided
                                <?php endif; ?>
                            </td>
                        </tr>

                        <tr>
                            <th>Seller Phone</th>
                            <td>
                                <?php if (!empty($product['phone'])): ?>
                                    <a href="tel:<?php echo e($product['phone']); ?>">
                                        <?php echo e($product['phone']); ?>
                                    </a>
                                <?php else: ?>
                                    Not provided
                                <?php endif; ?>
                            </td>
                        </tr>

                    </table>

                </div>

                <div class="action-bar">

                    <a
                        href="edit_product.php?id=<?php echo (int)$product['id']; ?>"
                        class="action-btn btn-edit"
                    >
                        <i class="fas fa-edit"></i>
                        Edit Product
                    </a>

                    <a
                        href="delete_product.php?id=<?php echo (int)$product['id']; ?>"
                        class="action-btn btn-delete"
                        onclick="return confirm('Are you sure you want to delete this product?');"
                    >
                        <i class="fas fa-trash-alt"></i>
                        Delete Product
                    </a>

                    <a href="products.php" class="action-btn btn-primary-custom">
                        <i class="fas fa-list"></i>
                        All Products
                    </a>

                </div>

            </div>

        </div>

    </main>

</div>

<?php include("includes/footer.php"); ?>

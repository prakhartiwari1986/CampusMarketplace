
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once("../config/database.php");

$search = trim($_GET['search'] ?? '');
if (function_exists('mb_substr')) {
    $search = mb_substr($search, 0, 100);
} else {
    $search = substr($search, 0, 100);
}

$result = false;
$queryError = false;
$stmt = null;

if ($search !== '') {
    $stmt = $conn->prepare("
        SELECT products.*, users.fullname
        FROM products
        INNER JOIN users ON products.user_id = users.id
        WHERE products.title LIKE ?
           OR products.category LIKE ?
           OR users.fullname LIKE ?
        ORDER BY products.id DESC
    ");

    if ($stmt) {
        $like = "%" . $search . "%";
        $stmt->bind_param("sss", $like, $like, $like);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $queryError = true;
    }
} else {
    $result = $conn->query("
        SELECT products.*, users.fullname
        FROM products
        INNER JOIN users ON products.user_id = users.id
        ORDER BY products.id DESC
    ");

    if (!$result) {
        $queryError = true;
    }
}

function e($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

include("includes/header.php");
?>

<style>
    :root {
        --products-primary: #2563eb;
        --products-dark: #172033;
        --products-muted: #64748b;
        --products-border: #e8edf5;
        --products-bg: #f5f7fc;
    }

    body {
        background: var(--products-bg);
    }

    .products-page {
        width: 100%;
        min-width: 0;
        padding: 28px;
    }

    .products-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 24px;
    }

    .products-heading h1 {
        margin: 0 0 7px;
        color: var(--products-dark);
        font-size: clamp(25px, 3vw, 32px);
        font-weight: 800;
        letter-spacing: -1px;
    }

    .products-heading p {
        margin: 0;
        color: var(--products-muted);
        font-size: 14px;
    }

    .products-heading .heading-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        margin-right: 12px;
        border-radius: 14px;
        background: #eaf1ff;
        color: var(--products-primary);
        font-size: 20px;
        vertical-align: middle;
    }

    .products-panel {
        overflow: hidden;
        border: 1px solid var(--products-border);
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 5px 22px rgba(15, 23, 42, .035);
    }

    .products-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        padding: 22px 24px;
        border-bottom: 1px solid var(--products-border);
    }

    .products-panel-header h2 {
        margin: 0;
        color: var(--products-dark);
        font-size: 17px;
        font-weight: 800;
    }

    .products-panel-header p {
        margin: 5px 0 0;
        color: var(--products-muted);
        font-size: 12px;
    }

    .products-search {
        display: flex;
        flex-wrap: wrap;
        gap: 9px;
        width: min(100%, 460px);
    }

    .products-search .form-control {
        min-width: 0;
        flex: 1;
        height: 43px;
        border: 1px solid #dfe6f0;
        border-radius: 10px;
        font-size: 13px;
        box-shadow: none;
    }

    .products-search .form-control:focus {
        border-color: #93b4ff;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .09);
    }

    .products-search .btn {
        min-height: 43px;
        border-radius: 10px;
        padding: 10px 15px;
        font-size: 13px;
        font-weight: 700;
    }

    .products-search .search-submit {
        background: var(--products-primary);
        border-color: var(--products-primary);
    }

    .products-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .products-table {
        min-width: 1150px;
        margin: 0;
        vertical-align: middle;
    }

    .products-table thead th {
        padding: 15px 14px;
        border-bottom: 1px solid var(--products-border);
        background: #f8faff;
        color: #64748b;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .6px;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .products-table tbody td {
        padding: 15px 14px;
        border-color: #edf1f7;
        color: #475569;
        font-size: 13px;
    }

    .products-table tbody tr:hover td {
        background: #fafcff;
    }

    .product-id {
        color: #94a3b8;
        font-weight: 700;
    }

    .product-image {
        display: block;
        width: 54px;
        height: 54px;
        object-fit: cover;
        border-radius: 10px;
        border: 1px solid #e5eaf2;
        background: #f3f6fb;
    }

    .product-no-image {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 54px;
        height: 54px;
        border-radius: 10px;
        background: #edf4ff;
        color: #94a3b8;
        font-size: 20px;
    }

    .product-name {
        max-width: 190px;
        overflow-wrap: anywhere;
        color: var(--products-dark);
        font-weight: 700;
    }

    .product-seller {
        min-width: 130px;
        overflow-wrap: anywhere;
    }

    .product-price {
        color: #15803d !important;
        font-weight: 800;
        white-space: nowrap;
    }

    .product-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 7px 10px;
        border-radius: 30px;
        font-size: 11px;
        font-weight: 800;
        white-space: nowrap;
    }

    .badge-available,
    .badge-approved {
        background: #e9f9ef;
        color: #15803d;
    }

    .badge-sold {
        background: #e9eef5;
        color: #475569;
    }

    .badge-pending {
        background: #fff7df;
        color: #a16207;
    }

    .badge-rejected {
        background: #fff1f2;
        color: #dc2626;
    }

    .product-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        min-width: 175px;
    }

    .product-actions .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        min-height: 32px;
        padding: 7px 9px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .product-action-view {
        border: 1px solid #cfe4ff;
        background: #eff7ff;
        color: #1d4ed8;
    }

    .product-action-view:hover {
        background: #dcecff;
        color: #1d4ed8;
    }

    .product-action-edit {
        border: 1px solid #f7dca0;
        background: #fff8e6;
        color: #a16207;
    }

    .product-action-edit:hover {
        background: #ffedbd;
        color: #854d0e;
    }

    .product-action-delete {
        border: 1px solid #fecaca;
        background: #fff1f2;
        color: #dc2626;
    }

    .product-action-delete:hover {
        background: #dc2626;
        color: #fff;
    }

    .product-action-approve {
        border: 1px solid #bbf7d0;
        background: #e9f9ef;
        color: #15803d;
    }

    .product-action-approve:hover {
        background: #15803d;
        color: #fff;
    }

    .product-action-reject {
        border: 1px solid #fecaca;
        background: #fff1f2;
        color: #dc2626;
    }

    .product-action-reject:hover {
        background: #dc2626;
        color: #fff;
    }

    .product-action-sold {
        border: 1px solid #bfdbfe;
        background: #eff6ff;
        color: #1d4ed8;
    }

    .product-action-sold:hover {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .product-action-disabled {
        border: 1px solid #e2e8f0;
        background: #f1f5f9;
        color: #94a3b8;
        cursor: not-allowed;
    }

    .products-alert {
        margin-bottom: 18px;
        border: 0;
        border-radius: 12px;
        font-size: 13px;
    }

    .products-alert i {
        margin-right: 8px;
    }

    .products-empty {
        padding: 55px 20px !important;
        color: var(--products-muted) !important;
        text-align: center;
    }

    .products-empty i {
        display: block;
        margin-bottom: 14px;
        color: #94a3b8;
        font-size: 35px;
    }

    .products-empty strong {
        display: block;
        margin-bottom: 7px;
        color: var(--products-dark);
        font-size: 15px;
    }

    .products-footer {
        padding: 16px 22px;
        border-top: 1px solid var(--products-border);
        color: var(--products-muted);
        font-size: 12px;
    }

    @media (max-width: 767px) {
        .products-page {
            padding: 18px 13px;
        }

        .products-panel-header {
            padding: 18px;
        }

        .products-search {
            width: 100%;
        }

        .products-heading .heading-icon {
            width: 42px;
            height: 42px;
            margin-right: 7px;
            border-radius: 12px;
        }
    }
</style>

<?php include("includes/sidebar.php"); ?>

<div class="content flex-grow-1">

    <?php include("includes/navbar.php"); ?>

    <main class="products-page">

        <!-- Page heading -->
        <div class="products-heading">
            <div>
                <h1>
                    <span class="heading-icon">
                        <i class="fas fa-boxes-stacked"></i>
                    </span>
                    Product Management
                </h1>
                <p>View, search, approve and manage marketplace products.</p>
            </div>
        </div>

        <!-- Feedback alerts -->
        <?php
        $alerts = [
            'approved' => 'Product approved successfully.',
            'rejected' => 'Product rejected successfully.',
            'updated'  => 'Product updated successfully.',
            'deleted'  => 'Product deleted successfully.',
            'sold'     => 'Product marked as sold successfully.',
        ];

        foreach ($alerts as $key => $message):
            if (isset($_GET[$key])):
        ?>
            <div class="alert alert-success products-alert">
                <i class="fas fa-check-circle"></i>
                <?= e($message) ?>
            </div>
        <?php
            endif;
        endforeach;

        $errors = [
            'approve'  => 'Failed to approve product.',
            'reject'   => 'Failed to reject product.',
            'delete'   => 'Failed to delete the product.',
            'sold'     => 'Unable to update product status.',
            'notfound' => 'Product not found.',
        ];

        $errorKey = $_GET['error'] ?? '';

        if (isset($errors[$errorKey])):
        ?>
            <div class="alert alert-danger products-alert">
                <i class="fas fa-exclamation-circle"></i>
                <?= e($errors[$errorKey]) ?>
            </div>
        <?php endif; ?>

        <!-- Products panel -->
        <section class="products-panel">

            <div class="products-panel-header">
                <div>
                    <h2>All Products</h2>
                    <p>Search by product name, category or seller.</p>
                </div>

                <form method="GET"
                      action="products.php"
                      class="products-search">

                    <input
                        type="search"
                        name="search"
                        class="form-control"
                        placeholder="Search products..."
                        aria-label="Search products by name, category or seller"
                        value="<?= e($search) ?>"
                    >

                    <button type="submit" class="btn btn-primary search-submit">
                        <i class="fas fa-search me-1"></i> Search
                    </button>

                    <?php if ($search !== ''): ?>
                        <a href="products.php"
                           class="btn btn-outline-secondary d-flex align-items-center justify-content-center"
                           aria-label="Clear search">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="products-table-wrap">
                <table class="table products-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Product</th>
                            <th>Seller</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Sale Status</th>
                            <th>Approval</th>
                            <th>Approval Actions</th>
                            <th>Manage</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($queryError): ?>

                        <tr>
                            <td colspan="10" class="products-empty">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Unable to load products</strong>
                                Please check the database connection and try again.
                            </td>
                        </tr>

                    <?php elseif ($result && $result->num_rows > 0): ?>

                        <?php while ($row = $result->fetch_assoc()): ?>
                            <?php
                            $productId = (int)$row['id'];

                            $saleStatus = strtolower(
                                trim((string)($row['status'] ?? 'available'))
                            );

                            $approvalStatus = strtolower(
                                trim((string)($row['approval_status'] ?? 'pending'))
                            );

                            $saleBadge = $saleStatus === 'sold'
                                ? 'badge-sold'
                                : 'badge-available';

                            if ($approvalStatus === 'approved') {
                                $approvalBadge = 'badge-approved';
                            } elseif ($approvalStatus === 'rejected') {
                                $approvalBadge = 'badge-rejected';
                            } else {
                                $approvalBadge = 'badge-pending';
                            }

                            $imageName = basename((string)($row['image'] ?? ''));
                            $imagePath = __DIR__ . '/../uploads/' . $imageName;

                            $hasImage = $imageName !== ''
                                && is_file($imagePath)
                                && preg_match(
                                    '/\.(jpg|jpeg|png|gif|webp)$/i',
                                    $imageName
                                );
                            ?>

                            <tr>
                                <td class="product-id">#<?= $productId ?></td>

                                <td>
                                    <?php if ($hasImage): ?>
                                        <img
                                            src="../uploads/<?= e(rawurlencode($imageName)) ?>"
                                            class="product-image"
                                            alt="<?= e($row['title'] ?? 'Product image') ?>"
                                            loading="lazy"
                                        >
                                    <?php else: ?>
                                        <div class="product-no-image">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="product-name">
                                        <?= e($row['title'] ?? 'Untitled product') ?>
                                    </div>
                                </td>

                                <td class="product-seller">
                                    <?= e($row['fullname'] ?? 'Unknown seller') ?>
                                </td>

                                <td><?= e($row['category'] ?? 'Uncategorized') ?></td>

                                <td class="product-price">
                                    ₹<?= number_format((float)($row['price'] ?? 0), 2) ?>
                                </td>

                                <td>
                                    <span class="product-badge <?= e($saleBadge) ?>">
                                        <i class="fas <?= $saleStatus === 'sold'
                                            ? 'fa-check-circle'
                                            : 'fa-circle-check' ?>"></i>
                                        <?= e(ucfirst($saleStatus)) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="product-badge <?= e($approvalBadge) ?>">
                                        <?= e(ucfirst($approvalStatus)) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="product-actions">
                                        <?php if ($approvalStatus === 'pending'): ?>

                                            <a
                                                href="approve_product.php?id=<?= $productId ?>"
                                                class="btn product-action-approve"
                                                onclick="return confirm('Approve this product?');">
                                                <i class="fas fa-check"></i> Approve
                                            </a>

                                            <a
                                                href="reject_product.php?id=<?= $productId ?>"
                                                class="btn product-action-reject"
                                                onclick="return confirm('Reject this product?');">
                                                <i class="fas fa-times"></i> Reject
                                            </a>

                                        <?php else: ?>
                                            <span class="text-muted">No action needed</span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td>
                                    <div class="product-actions">

                                        <a
                                            href="view_product.php?id=<?= $productId ?>"
                                            class="btn product-action-view">
                                            <i class="fas fa-eye"></i> View
                                        </a>

                                        <a
                                            href="edit_product.php?id=<?= $productId ?>"
                                            class="btn product-action-edit">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>

                                        <a
                                            href="delete_product.php?id=<?= $productId ?>"
                                            class="btn product-action-delete"
                                            onclick="return confirm('Are you sure you want to delete this product?');">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>

                                        <?php if ($saleStatus !== 'sold'): ?>
                                            <a
                                                href="mark_sold.php?id=<?= $productId ?>"
                                                class="btn product-action-sold"
                                                onclick="return confirm('Mark this product as sold?');">
                                                <i class="fas fa-check-circle"></i> Mark Sold
                                            </a>
                                        <?php else: ?>
                                            <button type="button"
                                                    class="btn product-action-disabled"
                                                    disabled>
                                                <i class="fas fa-check-circle"></i> Sold
                                            </button>
                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="10" class="products-empty">
                                <i class="fas fa-box-open"></i>
                                <strong>No products found</strong>
                                <?php if ($search !== ''): ?>
                                    Try another product name, category or seller.
                                <?php else: ?>
                                    Products will appear here when they are listed.
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>

            <div class="products-footer">
                <i class="fas fa-info-circle me-1"></i>
                <?php if ($search !== ''): ?>
                    Search results for:
                    <strong><?= e($search) ?></strong>
                <?php else: ?>
                    Products are displayed newest first.
                <?php endif; ?>
            </div>

        </section>

    </main>
</div>

<?php
if ($stmt) {
    $stmt->close();
}

include("includes/footer.php");
?>


<?php
session_start();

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

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$sql = "
    SELECT
        reviews.*,
        reviewer.fullname AS reviewer_name,
        seller.fullname AS seller_name,
        products.title AS product_title
    FROM reviews
    INNER JOIN users reviewer
        ON reviews.reviewer_id = reviewer.id
    INNER JOIN users seller
        ON reviews.seller_id = seller.id
    INNER JOIN products
        ON reviews.product_id = products.id
";

if ($search !== '') {
    $sql .= "
        WHERE reviewer.fullname LIKE ?
           OR seller.fullname LIKE ?
           OR products.title LIKE ?
    ";
}

$sql .= " ORDER BY reviews.id DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Unable to load reviews.");
}

if ($search !== '') {
    $like = "%" . $search . "%";
    $stmt->bind_param("sss", $like, $like, $like);
}

$stmt->execute();
$result = $stmt->get_result();

include("includes/header.php");
?>

<style>
.reviews-page {
    padding: 28px;
    background: #f5f7fc;
    min-height: calc(100vh - 75px);
}

.reviews-page,
.reviews-page * {
    box-sizing: border-box;
}

.reviews-page .page-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 24px;
}

.reviews-page .heading-left {
    display: flex;
    align-items: center;
    gap: 14px;
}

.reviews-page .heading-icon {
    width: 52px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 15px;
    background: #e8efff;
    color: #2457d6;
    font-size: 22px;
}

.reviews-page .page-heading h2 {
    margin: 0;
    color: #172b4d;
    font-size: 25px;
    font-weight: 750;
}

.reviews-page .page-heading p {
    margin: 5px 0 0;
    color: #78869a;
    font-size: 13px;
}

.reviews-page .reviews-card {
    background: #fff;
    border: 1px solid #e9edf5;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 5px 24px rgba(31, 50, 90, .05);
}

.reviews-page .card-heading {
    padding: 20px 24px;
    border-bottom: 1px solid #edf0f6;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.reviews-page .card-heading h4 {
    margin: 0;
    color: #172b4d;
    font-size: 17px;
    font-weight: 700;
}

.reviews-page .review-count {
    padding: 7px 11px;
    border-radius: 8px;
    background: #eef3ff;
    color: #2457d6;
    font-size: 12px;
    font-weight: 700;
}

.reviews-page .card-body {
    padding: 24px;
}

.reviews-page .search-form {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 22px;
}

.reviews-page .search-input {
    flex: 1 1 250px;
    max-width: 430px;
    min-height: 43px;
    padding: 10px 14px;
    border: 1px solid #dfe5ef;
    border-radius: 10px;
    outline: none;
    color: #243653;
    font-size: 13px;
}

.reviews-page .search-input:focus {
    border-color: #7195f4;
    box-shadow: 0 0 0 3px rgba(36, 87, 214, .08);
}

.reviews-page .btn-search,
.reviews-page .btn-reset {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    min-height: 43px;
    padding: 10px 17px;
    border: 0;
    border-radius: 9px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 650;
    cursor: pointer;
}

.reviews-page .btn-search {
    background: #2457d6;
    color: #fff;
}

.reviews-page .btn-reset {
    background: #edf0f5;
    color: #43536c;
}

.reviews-page .table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #edf0f6;
    border-radius: 12px;
}

.reviews-page .reviews-table {
    width: 100%;
    min-width: 900px;
    margin: 0;
    border-collapse: collapse;
}

.reviews-page .reviews-table thead th {
    padding: 15px 14px;
    background: #f7f9fd;
    color: #64748b;
    border-bottom: 1px solid #e9edf5;
    font-size: 11px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: .5px;
    white-space: nowrap;
}

.reviews-page .reviews-table tbody td {
    padding: 15px 14px;
    border-bottom: 1px solid #edf0f6;
    color: #43536c;
    font-size: 13px;
    vertical-align: middle;
}

.reviews-page .reviews-table tbody tr:last-child td {
    border-bottom: none;
}

.reviews-page .reviews-table tbody tr:hover {
    background: #fafbff;
}

.reviews-page .review-id {
    color: #2457d6;
    font-weight: 750;
}

.reviews-page .product-name {
    color: #172b4d;
    font-weight: 650;
}

.reviews-page .rating {
    color: #c78300;
    font-weight: 750;
    white-space: nowrap;
}

.reviews-page .date-text {
    color: #78869a;
    white-space: nowrap;
}

.reviews-page .action-group {
    display: flex;
    gap: 7px;
    align-items: center;
}

.reviews-page .action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 8px 11px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 650;
    white-space: nowrap;
    transition: .2s ease;
}

.reviews-page .action-btn:hover {
    filter: brightness(.96);
    transform: translateY(-1px);
}

.reviews-page .btn-view {
    background: #e8efff;
    color: #2457d6;
}

.reviews-page .btn-delete {
    background: #ffebeb;
    color: #c43636;
}

.reviews-page .empty-state {
    padding: 45px 20px !important;
    text-align: center;
    color: #8793a7 !important;
}

.reviews-page .empty-state i {
    display: block;
    margin-bottom: 12px;
    color: #b3bfd2;
    font-size: 36px;
}

.reviews-page .success-alert {
    padding: 13px 16px;
    margin-bottom: 20px;
    border-radius: 10px;
    background: #e6f8ed;
    border: 1px solid #c6eed5;
    color: #187647;
    font-size: 13px;
}

@media (max-width: 767px) {
    .reviews-page {
        padding: 16px;
    }

    .reviews-page .card-body {
        padding: 16px;
    }

    .reviews-page .page-heading h2 {
        font-size: 21px;
    }

    .reviews-page .search-input {
        max-width: none;
    }

    .reviews-page .btn-search,
    .reviews-page .btn-reset {
        flex: 1;
    }
}
</style>

<?php include("includes/sidebar.php"); ?>

<div class="content flex-grow-1">

    <?php include("includes/navbar.php"); ?>

    <main class="reviews-page">

        <div class="page-heading">
            <div class="heading-left">
                <div class="heading-icon">
                    <i class="fas fa-star"></i>
                </div>

                <div>
                    <h2>Review Management</h2>
                    <p>View and manage product reviews and seller ratings.</p>
                </div>
            </div>
        </div>

        <div class="reviews-card">

            <div class="card-heading">
                <h4>
                    <i class="fas fa-comments me-2"></i>
                    All Reviews
                </h4>

                <span class="review-count">
                    <?php echo (int)$result->num_rows; ?> results
                </span>
            </div>

            <div class="card-body">

                <?php if (isset($_GET['deleted'])): ?>
                    <div class="success-alert">
                        <i class="fas fa-check-circle me-2"></i>
                        Review deleted successfully.
                    </div>
                <?php endif; ?>

                <form method="GET" class="search-form">

                    <input
                        type="text"
                        name="search"
                        class="search-input"
                        placeholder="Search by product, reviewer, or seller..."
                        value="<?php echo e($search); ?>"
                    >

                    <button type="submit" class="btn-search">
                        <i class="fas fa-search"></i>
                        Search
                    </button>

                    <?php if ($search !== ''): ?>
                        <a href="reviews.php" class="btn-reset">
                            <i class="fas fa-times"></i>
                            Clear
                        </a>
                    <?php endif; ?>

                </form>

                <div class="table-wrap">

                    <table class="reviews-table">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Product</th>
                                <th>Reviewer</th>
                                <th>Seller</th>
                                <th>Rating</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if ($result->num_rows > 0): ?>

                                <?php while ($row = $result->fetch_assoc()): ?>

                                    <tr>
                                        <td class="review-id">
                                            #<?php echo (int)$row['id']; ?>
                                        </td>

                                        <td class="product-name">
                                            <?php echo e($row['product_title']); ?>
                                        </td>

                                        <td>
                                            <?php echo e($row['reviewer_name']); ?>
                                        </td>

                                        <td>
                                            <?php echo e($row['seller_name']); ?>
                                        </td>

                                        <td>
                                            <span class="rating">
                                                <i class="fas fa-star"></i>
                                                <?php echo e($row['rating']); ?>/5
                                            </span>
                                        </td>

                                        <td class="date-text">
                                            <?php
                                            echo !empty($row['created_at'])
                                                ? e(date("d M Y", strtotime($row['created_at'])))
                                                : 'N/A';
                                            ?>
                                        </td>

                                        <td>
                                            <div class="action-group">

                                                <a
                                                    href="view_review.php?id=<?php echo (int)$row['id']; ?>"
                                                    class="action-btn btn-view"
                                                >
                                                    <i class="fas fa-eye"></i>
                                                    View
                                                </a>

                                                <a
                                                    href="delete_review.php?id=<?php echo (int)$row['id']; ?>"
                                                    class="action-btn btn-delete"
                                                    onclick="return confirm('Are you sure you want to delete this review?');"
                                                >
                                                    <i class="fas fa-trash-alt"></i>
                                                    Delete
                                                </a>

                                            </div>
                                        </td>
                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="7" class="empty-state">
                                        <i class="fas fa-comments"></i>

                                        <?php if ($search !== ''): ?>
                                            No reviews found matching your search.
                                        <?php else: ?>
                                            No reviews are available yet.
                                        <?php endif; ?>
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </main>

</div>

<?php
$stmt->close();
include("includes/footer.php");
?>

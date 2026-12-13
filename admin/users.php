
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once("../config/database.php");

$search = trim($_GET['search'] ?? '');
$search = mb_substr($search, 0, 100);
$result = false;
$queryError = false;

/* Load users using a prepared statement */
if ($search !== '') {
    $stmt = $conn->prepare("
        SELECT id, fullname, email, phone, role
        FROM users
        WHERE fullname LIKE ? OR email LIKE ?
        ORDER BY id DESC
    ");

    if ($stmt) {
        $like = "%" . $search . "%";
        $stmt->bind_param("ss", $like, $like);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $queryError = true;
    }
} else {
    $result = mysqli_query(
        $conn,
        "SELECT id, fullname, email, phone, role
         FROM users
         ORDER BY id DESC"
    );

    if (!$result) {
        $queryError = true;
    }
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

include("includes/header.php");
?>

<style>
    :root {
        --users-primary: #2563eb;
        --users-dark: #172033;
        --users-muted: #64748b;
        --users-border: #e8edf5;
        --users-bg: #f5f7fc;
    }

    body {
        background: var(--users-bg);
    }

    .users-page {
        width: 100%;
        min-width: 0;
        padding: 28px;
    }

    .users-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 24px;
    }

    .users-heading h1 {
        margin: 0 0 7px;
        color: var(--users-dark);
        font-size: clamp(25px, 3vw, 32px);
        font-weight: 800;
        letter-spacing: -1px;
    }

    .users-heading p {
        margin: 0;
        color: var(--users-muted);
        font-size: 14px;
    }

    .users-heading .heading-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        margin-right: 12px;
        border-radius: 14px;
        background: #eaf1ff;
        color: var(--users-primary);
        font-size: 20px;
        vertical-align: middle;
    }

    .users-panel {
        overflow: hidden;
        border: 1px solid var(--users-border);
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 5px 22px rgba(15, 23, 42, .035);
    }

    .users-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        padding: 22px 24px;
        border-bottom: 1px solid var(--users-border);
    }

    .users-panel-header h2 {
        margin: 0;
        color: var(--users-dark);
        font-size: 17px;
        font-weight: 800;
    }

    .users-panel-header p {
        margin: 5px 0 0;
        color: var(--users-muted);
        font-size: 12px;
    }

    .users-search {
        display: flex;
        flex-wrap: wrap;
        gap: 9px;
        width: min(100%, 430px);
    }

    .users-search .form-control {
        min-width: 0;
        flex: 1;
        height: 43px;
        border: 1px solid #dfe6f0;
        border-radius: 10px;
        font-size: 13px;
        box-shadow: none;
    }

    .users-search .form-control:focus {
        border-color: #93b4ff;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .09);
    }

    .users-search .btn {
        border-radius: 10px;
        padding: 10px 16px;
        background: var(--users-primary);
        font-size: 13px;
        font-weight: 700;
    }

    .users-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .users-table {
        min-width: 850px;
        margin: 0;
        vertical-align: middle;
    }

    .users-table thead th {
        padding: 15px 18px;
        border-bottom: 1px solid var(--users-border);
        background: #f8faff;
        color: #64748b;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .6px;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .users-table tbody td {
        padding: 16px 18px;
        border-color: #edf1f7;
        color: #475569;
        font-size: 13px;
    }

    .users-table tbody tr:hover td {
        background: #fafcff;
    }

    .user-id {
        color: #94a3b8;
        font-weight: 700;
    }

    .user-name-cell {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 180px;
    }

    .user-avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 39px;
        width: 39px;
        height: 39px;
        border-radius: 12px;
        background: #edf4ff;
        color: var(--users-primary);
        font-size: 15px;
    }

    .user-name {
        max-width: 220px;
        overflow-wrap: anywhere;
        color: var(--users-dark);
        font-weight: 700;
    }

    .user-email {
        overflow-wrap: anywhere;
    }

    .role-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 10px;
        border-radius: 30px;
        font-size: 11px;
        font-weight: 800;
    }

    .role-admin {
        background: #e9f9ef;
        color: #15803d;
    }

    .role-user {
        background: #edf4ff;
        color: #1d4ed8;
    }

    .user-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }

    .user-actions .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 33px;
        padding: 7px 10px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 700;
    }

    .action-view {
        border: 1px solid #cfe4ff;
        background: #eff7ff;
        color: #1d4ed8;
    }

    .action-view:hover {
        background: #dcecff;
        color: #1d4ed8;
    }

    .action-edit {
        border: 1px solid #f7dca0;
        background: #fff8e6;
        color: #a16207;
    }

    .action-edit:hover {
        background: #ffedbd;
        color: #854d0e;
    }

    .action-delete {
        border: 1px solid #fecaca;
        background: #fff1f2;
        color: #dc2626;
    }

    .action-delete:hover {
        background: #dc2626;
        color: #fff;
    }

    .users-alert {
        margin-bottom: 18px;
        border: 0;
        border-radius: 12px;
        font-size: 13px;
    }

    .users-alert i {
        margin-right: 8px;
    }

    .users-empty {
        padding: 55px 20px !important;
        color: var(--users-muted) !important;
        text-align: center;
    }

    .users-empty i {
        display: block;
        margin-bottom: 14px;
        color: #94a3b8;
        font-size: 35px;
    }

    .users-empty strong {
        display: block;
        margin-bottom: 7px;
        color: var(--users-dark);
        font-size: 15px;
    }

    .users-footer {
        padding: 16px 22px;
        border-top: 1px solid var(--users-border);
        color: var(--users-muted);
        font-size: 12px;
    }

    @media (max-width: 767px) {
        .users-page {
            padding: 18px 13px;
        }

        .users-panel-header {
            padding: 18px;
        }

        .users-search {
            width: 100%;
        }
    }
</style>

<?php include("includes/sidebar.php"); ?>

<div class="content flex-grow-1">

    <?php include("includes/navbar.php"); ?>

    <main class="users-page">

        <!-- Page heading -->
        <div class="users-heading">
            <div>
                <h1>
                    <span class="heading-icon">
                        <i class="fas fa-users"></i>
                    </span>
                    User Management
                </h1>
                <p>View, search and manage Campus Marketplace accounts.</p>
            </div>
        </div>

        <!-- Feedback alerts -->
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-success users-alert">
                <i class="fas fa-check-circle"></i>
                User deleted successfully.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success users-alert">
                <i class="fas fa-check-circle"></i>
                User updated successfully.
            </div>
        <?php endif; ?>

        <?php if (($_GET['error'] ?? '') === 'selfdelete'): ?>
            <div class="alert alert-danger users-alert">
                <i class="fas fa-exclamation-circle"></i>
                You cannot delete your own admin account.
            </div>
        <?php elseif (($_GET['error'] ?? '') === 'delete'): ?>
            <div class="alert alert-danger users-alert">
                <i class="fas fa-exclamation-circle"></i>
                Failed to delete the user.
            </div>
        <?php endif; ?>

        <!-- Users table -->
        <section class="users-panel">

            <div class="users-panel-header">
                <div>
                    <h2>All Users</h2>
                    <p>Search by name or email address.</p>
                </div>

                <form method="GET" action="users.php" class="users-search">
                    <input
                        type="search"
                        name="search"
                        class="form-control"
                        placeholder="Search users..."
                        aria-label="Search users by name or email"
                        value="<?php echo e($search); ?>">

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search me-1"></i> Search
                    </button>

                    <?php if ($search !== ''): ?>
                        <a href="users.php"
                           class="btn btn-outline-secondary d-flex align-items-center"
                           aria-label="Clear search">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="users-table-wrap">

                <table class="table users-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Email Address</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($queryError): ?>

                        <tr>
                            <td colspan="6" class="users-empty">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Unable to load users</strong>
                                Please check the database connection and try again.
                            </td>
                        </tr>

                    <?php elseif ($result && mysqli_num_rows($result) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <?php
                                $userId = (int) $row['id'];
                                $isAdmin = strtolower((string)($row['role'] ?? 'user')) === 'admin';
                                $isCurrentAdmin = $userId === (int)$_SESSION['admin_id'];
                            ?>

                            <tr>
                                <td class="user-id">#<?php echo $userId; ?></td>

                                <td>
                                    <div class="user-name-cell">
                                        <div class="user-avatar">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <div class="user-name">
                                            <?php echo e($row['fullname']); ?>
                                            <?php if ($isCurrentAdmin): ?>
                                                <div class="small text-primary mt-1">You</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>

                                <td class="user-email"><?php echo e($row['email']); ?></td>

                                <td>
                                    <?php echo !empty($row['phone']) ? e($row['phone']) : '—'; ?>
                                </td>

                                <td>
                                    <?php if ($isAdmin): ?>
                                        <span class="role-badge role-admin">
                                            <i class="fas fa-shield-alt"></i> Admin
                                        </span>
                                    <?php else: ?>
                                        <span class="role-badge role-user">
                                            <i class="fas fa-user"></i> User
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="user-actions">

                                        <a
                                            href="view_user.php?id=<?php echo $userId; ?>"
                                            class="btn action-view">
                                            <i class="fas fa-eye"></i> View
                                        </a>

                                        <a
                                            href="edit_user.php?id=<?php echo $userId; ?>"
                                            class="btn action-edit">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>

                                        <?php if (!$isCurrentAdmin): ?>
                                            <a
                                                href="delete_user.php?id=<?php echo $userId; ?>"
                                                class="btn action-delete"
                                                onclick="return confirm('Are you sure you want to delete this account? This action may be permanent.');">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="users-empty">
                                <i class="fas fa-user-slash"></i>
                                <strong>No users found</strong>
                                <?php if ($search !== ''): ?>
                                    Try another name or email search.
                                <?php else: ?>
                                    Registered users will appear here.
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>

            <div class="users-footer">
                <i class="fas fa-info-circle me-1"></i>
                <?php if ($search !== ''): ?>
                    Search results for: <strong><?php echo e($search); ?></strong>
                <?php else: ?>
                    Showing the latest registered accounts first.
                <?php endif; ?>
            </div>

        </section>

    </main>

</div>

<?php include("includes/footer.php"); ?>
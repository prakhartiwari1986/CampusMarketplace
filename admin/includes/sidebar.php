
<?php
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
?>

<style>
    .admin-sidebar {
        width: 255px;
        min-width: 255px;
        min-height: 100vh;
        background: #ffffff;
        border-right: 1px solid #e8edf5;
        display: flex;
        flex-direction: column;
        transition: transform 0.3s ease;
        z-index: 1050;
    }

    .admin-sidebar .sidebar-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 25px 21px;
        border-bottom: 1px solid #edf0f6;
        text-decoration: none;
    }

    .admin-sidebar .brand-icon {
        width: 43px;
        height: 43px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border-radius: 13px;
        background: #2563eb;
        color: #ffffff;
        font-size: 20px;
    }

    .admin-sidebar .brand-name {
        margin: 0;
        color: #172033;
        font-size: 17px;
        font-weight: 800;
        letter-spacing: -0.4px;
    }

    .admin-sidebar .brand-caption {
        display: block;
        margin-top: 3px;
        color: #94a3b8;
        font-size: 11px;
        font-weight: 500;
    }

    .admin-sidebar .sidebar-label {
        padding: 25px 22px 11px;
        color: #94a3b8;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 1.4px;
        text-transform: uppercase;
    }

    .admin-sidebar .sidebar-menu {
        padding: 0 13px;
        flex: 1;
    }

    .admin-sidebar .sidebar-link {
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 13px 15px;
        margin-bottom: 5px;
        border-radius: 11px;
        color: #64748b;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.2s ease;
    }

    .admin-sidebar .sidebar-link i {
        width: 20px;
        text-align: center;
        font-size: 16px;
    }

    .admin-sidebar .sidebar-link:hover {
        color: #2563eb;
        background: #f1f5ff;
    }

    .admin-sidebar .sidebar-link.active {
        color: #2563eb;
        background: #eaf1ff;
        font-weight: 700;
    }

    .admin-sidebar .sidebar-bottom {
        padding: 17px 13px;
        border-top: 1px solid #edf0f6;
    }

    .admin-sidebar .sidebar-link.logout-link {
        color: #dc2626;
    }

    .admin-sidebar .sidebar-link.logout-link:hover {
        background: #fff1f2;
        color: #b91c1c;
    }

    .sidebar-mobile-toggle {
        display: none;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #ffffff;
        color: #1e293b;
        font-size: 18px;
    }

    .sidebar-overlay {
        display: none;
    }

    @media (max-width: 991px) {
        .admin-sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            height: 100vh;
            overflow-y: auto;
            transform: translateX(-100%);
            box-shadow: 12px 0 35px rgba(15, 23, 42, 0.08);
        }

        .admin-sidebar.sidebar-open {
            transform: translateX(0);
        }

        .sidebar-mobile-toggle {
            display: inline-flex;
        }

        .sidebar-overlay.overlay-visible {
            display: block;
            position: fixed;
            inset: 0;
            z-index: 1040;
            background: rgba(15, 23, 42, 0.42);
        }
    }
</style>

<aside class="admin-sidebar" id="adminSidebar">

    <a href="dashboard.php" class="sidebar-brand">
        <span class="brand-icon">
            <i class="fas fa-graduation-cap"></i>
        </span>

        <span>
            <span class="brand-name">Campus Admin</span>
            <span class="brand-caption">Marketplace Management</span>
        </span>
    </a>

    <div class="sidebar-label">Main Menu</div>

    <nav class="sidebar-menu">

        <a href="dashboard.php"
           class="sidebar-link <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-house"></i>
            <span>Dashboard</span>
        </a>

        <a href="profile.php"
           class="sidebar-link <?php echo $currentPage === 'profile.php' ? 'active' : ''; ?>">
            <i class="fas fa-user-circle"></i>
            <span>Profile</span>
        </a>

        <a href="users.php"
           class="sidebar-link <?php echo $currentPage === 'users.php' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>
            <span>Users</span>
        </a>

        <a href="products.php"
           class="sidebar-link <?php echo $currentPage === 'products.php' ? 'active' : ''; ?>">
            <i class="fas fa-box"></i>
            <span>Products</span>
        </a>

        <a href="reviews.php"
           class="sidebar-link <?php echo $currentPage === 'reviews.php' ? 'active' : ''; ?>">
            <i class="fas fa-star"></i>
            <span>Reviews</span>
        </a>

        <a href="reports.php"
           class="sidebar-link <?php echo $currentPage === 'reports.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i>
            <span>Reports</span>
        </a>

        <!-- <a href="settings.php"
           class="sidebar-link <?php echo $currentPage === 'settings.php' ? 'active' : ''; ?>">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a> -->

    </nav>

    <div class="sidebar-bottom">
        <a href="logout.php"
           class="sidebar-link logout-link"
           onclick="return confirm('Are you sure you want to logout?');">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>

</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<script>
(function () {
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (!sidebar || !overlay) return;

    // The navbar can use this function for its mobile menu button.
    window.toggleAdminSidebar = function () {
        sidebar.classList.toggle('sidebar-open');
        overlay.classList.toggle('overlay-visible');
    };

    function closeSidebar() {
        sidebar.classList.remove('sidebar-open');
        overlay.classList.remove('overlay-visible');
    }

    overlay.addEventListener('click', closeSidebar);

    sidebar.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth <= 991 && link.getAttribute('href') !== 'logout.php') {
                closeSidebar();
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });
})();
</script>

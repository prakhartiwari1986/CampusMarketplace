
<?php
$adminName = $_SESSION['admin_name'] ?? 'Administrator';
?>

<style>
    .admin-topbar {
        position: sticky;
        top: 0;
        z-index: 1030;
        min-height: 76px;
        padding: 14px 26px;
        background: #ffffff;
        border-bottom: 1px solid #e8edf5;
        box-shadow: 0 3px 12px rgba(15, 23, 42, 0.025);
    }

    .admin-topbar .menu-toggle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border: 1px solid #dbe7ff;
        border-radius: 11px;
        background: #edf4ff;
        color: #2563eb;
        font-size: 17px;
        transition: all 0.2s ease;
    }

    .admin-topbar .menu-toggle:hover {
        background: #2563eb;
        color: #ffffff;
    }

    .admin-topbar .navbar-title {
        margin: 0;
        color: #172033;
        font-size: 18px;
        font-weight: 800;
        letter-spacing: -0.5px;
    }

    .admin-topbar .navbar-subtitle {
        margin-top: 3px;
        color: #94a3b8;
        font-size: 11px;
    }

    .admin-topbar .admin-profile {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 5px 12px 5px 5px;
        border: 1px solid #e8edf5;
        border-radius: 13px;
        background: #ffffff;
    }

    .admin-topbar .admin-avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        border-radius: 11px;
        background: #eaf1ff;
        color: #2563eb;
        font-size: 17px;
    }

    .admin-topbar .admin-name {
        max-width: 180px;
        overflow: hidden;
        color: #172033;
        font-size: 13px;
        font-weight: 700;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .admin-topbar .admin-role {
        margin-top: 2px;
        color: #94a3b8;
        font-size: 11px;
    }

    .admin-topbar .logout-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 14px;
        border: 1px solid #fee2e2;
        border-radius: 10px;
        background: #fff1f2;
        color: #dc2626;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .admin-topbar .logout-btn:hover {
        border-color: #dc2626;
        background: #dc2626;
        color: #ffffff;
    }

    @media (max-width: 767px) {
        .admin-topbar {
            min-height: 68px;
            padding: 12px 14px;
        }

        .admin-topbar .navbar-title {
            font-size: 14px;
        }

        .admin-topbar .navbar-subtitle {
            display: none;
        }

        .admin-topbar .admin-profile {
            gap: 7px;
            padding: 4px;
            border: none;
        }

        .admin-topbar .admin-avatar {
            width: 35px;
            height: 35px;
        }

        .admin-topbar .admin-name {
            max-width: 95px;
            font-size: 11px;
        }

        .admin-topbar .admin-role {
            display: none;
        }

        .admin-topbar .logout-btn {
            justify-content: center;
            width: 36px;
            height: 36px;
            padding: 0;
        }

        .admin-topbar .logout-text {
            display: none;
        }
    }

    @media (max-width: 400px) {
        .admin-topbar .navbar-title {
            font-size: 12px;
        }

        .admin-topbar .admin-name {
            max-width: 70px;
        }

        .admin-topbar .menu-toggle {
            width: 37px;
            height: 37px;
        }
    }
</style>

<nav class="admin-topbar navbar">
    <div class="container-fluid p-0">

        <div class="d-flex align-items-center gap-3">

            <button
                type="button"
                class="menu-toggle"
                id="menu-btn"
                onclick="if (typeof window.toggleAdminSidebar === 'function') { window.toggleAdminSidebar(); }"
                aria-label="Toggle sidebar"
                aria-controls="adminSidebar"
                aria-expanded="false">

                <i class="fas fa-bars"></i>
            </button>

            <div>
                <h1 class="navbar-title">Campus Marketplace</h1>
                <div class="navbar-subtitle">Administration Panel</div>
            </div>

        </div>

        <div class="d-flex align-items-center gap-2 gap-md-3">

            <div class="admin-profile">
                <div class="admin-avatar">
                    <i class="fas fa-user-shield"></i>
                </div>

                <div>
                    <div class="admin-name">
                        <?php echo htmlspecialchars((string)$adminName, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <div class="admin-role">Administrator</div>
                </div>
            </div>

            <a
                href="logout.php"
                class="logout-btn"
                onclick="return confirm('Are you sure you want to logout?');">

                <i class="fas fa-sign-out-alt"></i>
                <span class="logout-text">Logout</span>
            </a>

        </div>

    </div>
</nav>

<script>
(function () {
    const menuButton = document.getElementById('menu-btn');

    if (!menuButton) return;

    menuButton.addEventListener('click', function () {
        const sidebar = document.getElementById('adminSidebar');

        if (sidebar) {
            const isOpen = sidebar.classList.contains('sidebar-open');
            menuButton.setAttribute('aria-expanded', String(!isOpen));
        }
    });
})();
</script>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
$role = $_SESSION['role'];
$username = $_SESSION['username'] ?? 'User';
$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DJLN Wholesale Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f0f2f5;
            overflow-x: hidden;
            margin: 0;
        }

        /* ── Sidebar ── */
        #sidebar {
            width: 265px;
            min-height: 100vh;
            background: linear-gradient(180deg, #1e1b4b 0%, #312e81 55%, #3730a3 100%);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 4px 0 24px rgba(0, 0, 0, 0.18);
            z-index: 100;
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 1.75rem 1.5rem 1.25rem;
            text-decoration: none;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            margin-bottom: 0.5rem;
        }

        .brand-icon {
            width: 42px;
            height: 42px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .brand-text {
            font-size: 1.15rem;
            font-weight: 800;
            color: #fff;
            letter-spacing: 0.5px;
            line-height: 1.1;
        }

        .brand-sub {
            font-size: 0.68rem;
            color: rgba(255, 255, 255, 0.45);
            font-weight: 400;
            letter-spacing: 0.3px;
        }

        .sidebar-section-label {
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: rgba(255, 255, 255, 0.35);
            padding: 1rem 1.5rem 0.35rem;
        }

        .nav-link-custom {
            display: flex;
            align-items: center;
            gap: 10px;
            color: rgba(199, 210, 254, 0.85);
            border-radius: 10px;
            margin: 2px 10px;
            padding: 10px 14px;
            transition: all 0.22s ease;
            font-size: 0.88rem;
            font-weight: 500;
            text-decoration: none;
            position: relative;
        }

        .nav-link-custom .nav-icon {
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 7px;
            font-size: 0.95rem;
            background: rgba(255, 255, 255, 0.06);
            flex-shrink: 0;
            transition: background 0.22s;
        }

        .nav-link-custom:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            transform: translateX(4px);
        }

        .nav-link-custom:hover .nav-icon {
            background: rgba(255, 255, 255, 0.15);
        }

        .nav-link-custom.active {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
            font-weight: 600;
            box-shadow: inset 3px 0 0 #a5b4fc;
        }

        .nav-link-custom.active .nav-icon {
            background: rgba(165, 180, 252, 0.25);
        }

        /* User badge at bottom */
        .sidebar-footer {
            margin-top: auto;
            padding: 1rem 1.25rem 1.25rem;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .user-badge {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.07);
            border-radius: 12px;
            padding: 10px 12px;
            margin-bottom: 10px;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, #6366f1, #a78bfa);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            color: #fff;
            flex-shrink: 0;
            font-weight: 700;
        }

        .user-name {
            font-size: 0.82rem;
            font-weight: 600;
            color: #fff;
            line-height: 1.2;
        }

        .user-role-tag {
            font-size: 0.65rem;
            color: rgba(255, 255, 255, 0.45);
            text-transform: capitalize;
        }

        .btn-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.25);
            border-radius: 10px;
            color: #fca5a5;
            font-size: 0.82rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            padding: 8px;
            text-decoration: none;
            transition: all 0.25s;
        }

        .btn-logout:hover {
            background: rgba(239, 68, 68, 0.25);
            border-color: rgba(239, 68, 68, 0.5);
            color: #fff;
        }

        /* ── Main Content ── */
        .layout-wrapper {
            display: flex;
            min-height: 100vh;
        }

        .main-content {
            flex-grow: 1;
            min-width: 0;
            height: 100vh;
            overflow-y: auto;
            background: #f0f2f5;
        }

        .page-inner {
            padding: 2.5rem 2.5rem;
            max-width: 1300px;
        }

        /* ── Glass Card (available globally) ── */
        .glass-card {
            background: #fff;
            border-radius: 18px;
            border: 1px solid #e8eaed;
            box-shadow: 0 2px 16px rgba(0, 0, 0, 0.05);
        }

        /* ── Stat Cards ── */
        .stat-card {
            border-radius: 18px;
            border: none;
            padding: 1.5rem;
            color: #fff;
            position: relative;
            overflow: hidden;
        }

        .stat-card::after {
            content: '';
            position: absolute;
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            top: -30px;
            right: -30px;
        }

        /* ── Badges ── */
        .status-badge {
            font-size: 0.72rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
        }

        /* ── Page header ── */
        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h2 {
            font-size: 1.6rem;
            font-weight: 800;
            color: #1e1b4b;
            margin-bottom: 2px;
        }

        .page-header p {
            color: #6b7280;
            font-size: 0.88rem;
            margin: 0;
        }

        /* ── Indigo text helper ── */
        .text-indigo {
            color: #4338ca;
        }
    </style>
</head>

<body>
    <div class="layout-wrapper">


        <div id="sidebar">
            <a href="<?= $role == 'admin' ? 'admin_dashboard.php' : 'customer_dashboard.php' ?>" class="sidebar-brand">
                <div class="brand-icon">🍬</div>
                <div>
                    <div class="brand-text">DJLN Marketing</div>
                </div>
            </a>

            <nav>
                <?php if ($role == 'admin'): ?>

                    <div class="sidebar-section-label">Overview</div>
                    <a href="admin_dashboard.php"
                        class="nav-link-custom <?= $current == 'admin_dashboard.php' ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="bi bi-speedometer2"></i></span> Dashboard
                    </a>

                    <div class="sidebar-section-label">Inventory</div>
                    <a href="admin_products.php"
                        class="nav-link-custom <?= $current == 'admin_products.php' ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="bi bi-box-seam"></i></span> Manage Products
                    </a>
                    <a href="admin_promotions.php"
                        class="nav-link-custom <?= $current == 'admin_promotions.php' ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="bi bi-tag"></i></span> Promo
                    </a>

                    <div class="sidebar-section-label">Customers</div>
                    <a href="admin_customers.php"
                        class="nav-link-custom <?= $current == 'admin_customers.php' ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="bi bi-people"></i></span> Customers
                    </a>

                    <?php

                    $notif_count = 0;
                    $nr = $conn->query("SELECT COUNT(*) as cnt FROM NOTIFICATION WHERE recipient_type = 'admin'");
                    if ($nr)
                        $notif_count = (int) $nr->fetch_assoc()['cnt'];
                    ?>
                    <div class="sidebar-section-label">Alerts</div>
                    <a href="admin_notifications.php"
                        class="nav-link-custom <?= $current == 'admin_notifications.php' ? 'active' : '' ?>"
                        style="<?= $notif_count > 0 ? 'color:#fca5a5;' : '' ?>">
                        <span class="nav-icon" style="<?= $notif_count > 0 ? 'background:rgba(239,68,68,.2);' : '' ?>">
                            <i class="bi bi-bell<?= $notif_count > 0 ? '-fill' : '' ?>"></i>
                        </span>
                        Notifications
                        <?php if ($notif_count > 0): ?>
                            <span style="margin-left:auto;background:#ef4444;color:#fff;font-size:.65rem;font-weight:800;
                            padding:2px 7px;border-radius:20px;line-height:1.6;">
                                <?= $notif_count > 99 ? '99+' : $notif_count ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <div class="sidebar-section-label">Transactions</div>
                    <a href="admin_process_orders.php"
                        class="nav-link-custom <?= $current == 'admin_process_orders.php' ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="bi bi-check2-circle"></i></span> Process Orders
                    </a>

                <?php elseif ($role == 'customer'): ?>

                    <div class="sidebar-section-label">Overview</div>
                    <a href="customer_dashboard.php"
                        class="nav-link-custom <?= $current == 'customer_dashboard.php' ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="bi bi-house"></i></span> Dashboard
                    </a>
                    <a href="customer_profile.php"
                        class="nav-link-custom <?= $current == 'customer_profile.php' ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="bi bi-person-circle"></i></span> My Profile
                    </a>

                    <div class="sidebar-section-label">Purchasing</div>
                    <a href="place_order.php" class="nav-link-custom <?= $current == 'place_order.php' ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="bi bi-plus-circle"></i></span> Place Order
                    </a>
                    <a href="customer_orders.php"
                        class="nav-link-custom <?= $current == 'customer_orders.php' ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="bi bi-truck"></i></span> My Orders
                    </a>

                    <div class="sidebar-section-label">Feedback</div>
                    <a href="customer_reviews.php"
                        class="nav-link-custom <?= $current == 'customer_reviews.php' ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="bi bi-star"></i></span> My Reviews
                    </a>

                <?php endif; ?>
            </nav>

            <div class="sidebar-footer">
                <div class="user-badge">
                    <div class="user-avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
                    <div>
                        <div class="user-name"><?= htmlspecialchars($username) ?></div>
                        <div class="user-role-tag"><?= ucfirst($role) ?></div>
                    </div>
                </div>
                <a href="logout.php" class="btn-logout">
                    <i class="bi bi-box-arrow-right"></i> Sign Out
                </a>
            </div>
        </div>



        <div class="main-content">
            <div class="page-inner">
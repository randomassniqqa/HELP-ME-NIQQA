<?php
require 'db.php';
include 'sidebar.php';

if ($role != 'admin') {
    header("Location: index.php");
    exit();
}

function safe_count($conn, $sql) {
    $res = $conn->query($sql);
    return ($res && $row = $res->fetch_assoc()) ? (int)$row['cnt'] : 0;
}

$admin_id   = (int) $_SESSION['reference_id'];
$admin_res  = $conn->query("SELECT name FROM EMPLOYEE WHERE employee_id = $admin_id LIMIT 1");
$admin_name = ($admin_res && $ar = $admin_res->fetch_assoc()) ? $ar['name'] : htmlspecialchars($username);

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

$low_stock = safe_count($conn, "SELECT COUNT(*) as cnt FROM INVENTORY WHERE quantity <= 10 AND quantity > 0");
$out_stock  = safe_count($conn, "SELECT COUNT(*) as cnt FROM INVENTORY WHERE quantity = 0");
$total_products = safe_count($conn, "SELECT COUNT(*) as cnt FROM PRODUCT");
$total_orders   = safe_count($conn, "SELECT COUNT(*) as cnt FROM `ORDER`");
$pending_orders = safe_count($conn, "SELECT COUNT(*) as cnt FROM `ORDER` WHERE status = 'Pending'");
?>

<div style="background:linear-gradient(135deg,#1e1b4b 0%,#4338ca 60%,#6366f1 100%);
    border-radius:20px;padding:2rem 2.2rem;margin-bottom:1.8rem;
    box-shadow:0 8px 32px rgba(99,102,241,.3);position:relative;overflow:hidden;">
    <div style="position:absolute;right:-20px;top:-20px;width:180px;height:180px;
        background:rgba(255,255,255,.05);border-radius:50%;"></div>
    <div style="position:absolute;right:60px;bottom:-40px;width:120px;height:120px;
        background:rgba(255,255,255,.04);border-radius:50%;"></div>
    <div style="position:relative;z-index:1;">
        <div style="font-size:.78rem;font-weight:700;color:#a5b4fc;letter-spacing:1.5px;
            text-transform:uppercase;margin-bottom:.3rem;">
            <?= $greeting ?>, Admin
        </div>
        <h2 style="color:#fff;font-weight:800;font-size:1.9rem;margin-bottom:.2rem;">
            <?= htmlspecialchars($admin_name) ?> 👋
        </h2>
        <p style="color:#c7d2fe;font-size:.88rem;margin:0;">
            Logged in as
            <code style="background:rgba(255,255,255,.12);padding:2px 8px;border-radius:6px;font-size:.82rem;"><?= htmlspecialchars($username) ?></code>
            &nbsp;&middot;&nbsp; <?= date('l, F j, Y') ?>
        </p>
    </div>
</div>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
        <h2><i class="bi bi-speedometer2 me-2 text-indigo"></i>Overview</h2>
        <p>Here's your business snapshot for today.</p>
    </div>
    <span class="badge rounded-pill" style="background:#ede9fe;color:#5b21b6;font-size:0.78rem;padding:6px 14px;">
        <i class="bi bi-shield-check me-1"></i>System Administrator
    </span>
</div>

<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#4338ca,#6366f1);">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div style="font-size:0.75rem;opacity:0.75;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;">Total Products</div>
                    <div style="font-size:2.2rem;font-weight:800;line-height:1.1;margin-top:6px;"><?= $total_products ?></div>
                </div>
                <div style="background:rgba(255,255,255,0.15);border-radius:12px;width:48px;height:48px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">
                    <i class="bi bi-box-seam" style="color:#fff;"></i>
                </div>
            </div>
            <a href="admin_products.php" style="font-size:0.78rem;opacity:0.75;text-decoration:none;color:#fff;margin-top:12px;display:inline-block;">
                View catalog <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#0891b2,#0ea5e9);">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div style="font-size:0.75rem;opacity:0.75;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;">Total Orders</div>
                    <div style="font-size:2.2rem;font-weight:800;line-height:1.1;margin-top:6px;"><?= $total_orders ?></div>
                </div>
                <div style="background:rgba(255,255,255,0.15);border-radius:12px;width:48px;height:48px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">
                    <i class="bi bi-receipt" style="color:#fff;"></i>
                </div>
            </div>
            <a href="admin_process_orders.php" style="font-size:0.78rem;opacity:0.75;text-decoration:none;color:#fff;margin-top:12px;display:inline-block;">
                Manage orders <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#b45309,#f59e0b);">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div style="font-size:0.75rem;opacity:0.75;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;">Pending Orders</div>
                    <div style="font-size:2.2rem;font-weight:800;line-height:1.1;margin-top:6px;">
                        <?= $pending_orders ?>
                    </div>
                </div>
                <div style="background:rgba(255,255,255,0.15);border-radius:12px;width:48px;height:48px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">
                    <i class="bi bi-hourglass-split" style="color:#fff;"></i>
                </div>
            </div>
            <a href="admin_process_orders.php" style="font-size:0.78rem;opacity:0.75;text-decoration:none;color:#fff;margin-top:12px;display:inline-block;">
                Process now <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#be123c,#f43f5e);">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div style="font-size:0.75rem;opacity:0.75;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;">Low Stock Items</div>
                    <div style="font-size:2.2rem;font-weight:800;line-height:1.1;margin-top:6px;"><?= $low_stock ?></div>
                    <?php if ($out_stock > 0): ?>
                    <div style="font-size:.72rem;opacity:.8;margin-top:2px;">+<?= $out_stock ?> out of stock</div>
                    <?php endif; ?>
                </div>
                <div style="background:rgba(255,255,255,0.15);border-radius:12px;width:48px;height:48px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">
                    <i class="bi bi-exclamation-triangle" style="color:#fff;"></i>
                </div>
            </div>
            <a href="admin_products.php" style="font-size:0.78rem;opacity:0.75;text-decoration:none;color:#fff;margin-top:12px;display:inline-block;">
                View inventory <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</div>

        </div>
    </div>
</div>
</body>
</html>
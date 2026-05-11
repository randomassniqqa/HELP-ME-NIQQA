<?php
require 'db.php';
include 'sidebar.php';

if ($role != 'customer') {
    header("Location: index.php");
    exit();
}

$cust_id = $_SESSION['reference_id'];

$total_orders   = $conn->query("SELECT COUNT(*) as cnt FROM `ORDER` WHERE customer_id = $cust_id")->fetch_assoc()['cnt'] ?? 0;
$pending_orders = $conn->query("SELECT COUNT(*) as cnt FROM `ORDER` WHERE customer_id = $cust_id AND status = 'Pending'")->fetch_assoc()['cnt'] ?? 0;
$total_spent    = $conn->query("SELECT IFNULL(SUM(total_amount),0) as s FROM `ORDER` WHERE customer_id = $cust_id AND status != 'Cancelled'")->fetch_assoc()['s'] ?? 0;

$cust_info = $conn->query("SELECT name FROM CUSTOMER WHERE customer_id = $cust_id")->fetch_assoc();
$cust_name = $cust_info['name'] ?? htmlspecialchars($username);

$products = $conn->query(
    "SELECT p.product_id, p.name, p.category, p.price, i.quantity AS stock
     FROM PRODUCT p
     JOIN INVENTORY i ON p.product_id = i.product_id
     ORDER BY i.quantity DESC, p.name ASC"
);
?>

<div style="position:relative;border-radius:24px;overflow:hidden;margin-bottom:2rem;
    min-height:200px;background:linear-gradient(135deg,#1e1b4b 0%,#4338ca 60%,#6366f1 100%);
    box-shadow:0 8px 40px rgba(99,102,241,.3);">
    <img src="candy_banner.png" alt="Candies"
        style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.35;mix-blend-mode:luminosity;">
    <div style="position:relative;z-index:2;padding:2.5rem 2rem;">
        <div style="font-size:.8rem;font-weight:700;color:#a5b4fc;text-transform:uppercase;letter-spacing:1.5px;margin-bottom:.4rem;">
            DJLN Marketing Wholesale
        </div>
        <h2 style="color:#fff;font-weight:800;font-size:1.8rem;margin-bottom:.3rem;">
            Welcome back, <?= htmlspecialchars($cust_name) ?>! 🎉
        </h2>
        <p style="color:#c7d2fe;font-size:.92rem;margin-bottom:1.4rem;">
            Browse our candy catalog and place your wholesale order in seconds.
        </p>
        <a href="place_order.php"
            style="display:inline-flex;align-items:center;gap:8px;
                background:#fff;color:#4338ca;font-weight:700;font-size:.88rem;
                padding:10px 22px;border-radius:50px;text-decoration:none;
                box-shadow:0 4px 16px rgba(0,0,0,.2);transition:transform .2s,box-shadow .2s;"
            onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 8px 24px rgba(0,0,0,.25)'"
            onmouseout="this.style.transform='';this.style.boxShadow='0 4px 16px rgba(0,0,0,.2)'">
            <i class="bi bi-cart3"></i> Order Now
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['🛒', $total_orders,   'Total Orders',   '#ede9fe', '#5b21b6'],
        ['⏳', $pending_orders, 'Pending',         '#fef9c3', '#92400e'],
        ['💰', '₱'.number_format($total_spent,2), 'Total Spent', '#dcfce7', '#166534'],
    ] as [$icon, $val, $label, $bg, $color]): ?>
    <div class="col-sm-4">
        <div class="glass-card p-3 d-flex align-items-center gap-3">
            <div style="background:<?= $bg ?>;border-radius:12px;width:46px;height:46px;
                display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;">
                <?= $icon ?>
            </div>
            <div>
                <div style="font-size:1.4rem;font-weight:800;color:#1e1b4b;line-height:1;">
                    <?= $val ?>
                </div>
                <div style="font-size:.75rem;color:#6b7280;font-weight:500;"><?= $label ?></div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="glass-card overflow-hidden">
    <div class="d-flex justify-content-between align-items-center p-4 pb-0">
        <div class="fw-bold" style="color:#1e1b4b;font-size:.95rem;">
            <i class="bi bi-grid me-2 text-indigo"></i>Available Products
        </div>
        <a href="place_order.php"
            class="btn fw-semibold px-4"
            style="background:linear-gradient(135deg,#4338ca,#6366f1);color:#fff;border-radius:10px;border:none;font-size:.82rem;">
            <i class="bi bi-cart-plus me-1"></i>Order Now
        </a>
    </div>

    <div class="row g-3 p-4">
    <?php if (!$products || $products->num_rows === 0): ?>
        <div class="col-12 text-center py-4 text-muted">No products available.</div>
    <?php else:
        while ($p = $products->fetch_assoc()):
            $stock = (int) $p['stock'];
            if ($stock === 0) {
                $status = 'Out of Stock'; $sbg = '#fee2e2'; $sc = '#991b1b'; $border = '#fca5a5';
            } elseif ($stock <= 10) {
                $status = 'Low Stock'; $sbg = '#fef3c7'; $sc = '#92400e'; $border = '#fcd34d';
            } else {
                $status = 'In Stock'; $sbg = '#dcfce7'; $sc = '#166534'; $border = '#86efac';
            }
            
            $emoji = '🍬';
            $name_lower = strtolower($p['name']);
            $cat_lower  = strtolower($p['category'] ?? '');
            if (str_contains($name_lower,'gummy') || str_contains($name_lower,'gummie') || str_contains($cat_lower,'gummy')) $emoji = '🐻';
            elseif (str_contains($name_lower,'choco') || str_contains($cat_lower,'chocolate')) $emoji = '🍫';
            elseif (str_contains($name_lower,'lolly') || str_contains($name_lower,'lollipop')) $emoji = '🍭';
            elseif (str_contains($name_lower,'jelly') || str_contains($cat_lower,'jelly')) $emoji = '🍮';
            elseif (str_contains($name_lower,'mint') || str_contains($name_lower,'mento')) $emoji = '🌿';
            elseif (str_contains($name_lower,'marshmallow') || str_contains($name_lower,'mallow')) $emoji = '☁️';
            elseif (str_contains($name_lower,'sour')) $emoji = '😝';
            elseif (str_contains($name_lower,'bubblegum') || str_contains($name_lower,'gum')) $emoji = '🫧';
    ?>
        <div class="col-sm-6 col-md-4 col-xl-3">
            <div style="background:#fff;border:1.5px solid #f3f4f6;border-radius:18px;overflow:hidden;
                transition:transform .25s,box-shadow .25s;cursor:default;"
                onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='0 12px 32px rgba(99,102,241,.13)'"
                onmouseout="this.style.transform='';this.style.boxShadow=''">

                
                <div style="background:linear-gradient(135deg,#f5f3ff,#ede9fe);height:110px;
                    display:flex;align-items:center;justify-content:center;font-size:3.5rem;
                    position:relative;">
                    <?= $emoji ?>
                    
                    <span style="position:absolute;top:10px;right:10px;background:<?= $sbg ?>;color:<?= $sc ?>;
                        font-size:.65rem;font-weight:700;padding:3px 9px;border-radius:20px;border:1px solid <?= $border ?>;">
                        <?= $status ?>
                    </span>
                </div>

                
                <div style="padding:14px 16px;">
                    <div class="fw-bold" style="color:#1e1b4b;font-size:.9rem;margin-bottom:2px;
                        white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        <?= htmlspecialchars($p['name']) ?>
                    </div>
                    <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;
                        color:#9ca3af;margin-bottom:8px;">
                        <?= htmlspecialchars($p['category'] ?? 'General') ?>
                    </div>

                    
                    <?php $bar_pct = min(100, ($stock / max($stock, 100)) * 100); ?>
                    <div style="height:4px;background:#f3f4f6;border-radius:99px;margin-bottom:8px;overflow:hidden;">
                        <div style="height:100%;width:<?= $bar_pct ?>%;border-radius:99px;
                            background:<?= $stock === 0 ? '#ef4444' : ($stock <= 10 ? '#f59e0b' : '#22c55e') ?>;
                            transition:width .5s ease;"></div>
                    </div>
                    <div style="font-size:.72rem;color:#9ca3af;margin-bottom:10px;">
                        <?= number_format($stock) ?> units available
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <div style="font-size:1.05rem;font-weight:800;color:#4338ca;">
                            ₱<?= number_format($p['price'], 2) ?>
                        </div>
                        <?php if ($stock > 0): ?>
                        <a href="place_order.php"
                            style="font-size:.75rem;font-weight:700;background:#ede9fe;color:#5b21b6;
                                padding:5px 14px;border-radius:8px;text-decoration:none;">
                            Order
                        </a>
                        <?php else: ?>
                        <span style="font-size:.75rem;color:#9ca3af;">Unavailable</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
    </div>
</div>

<div class="row g-3 mt-2">
    <div class="col-md-6">
        <a href="customer_orders.php" style="text-decoration:none;">
            <div class="glass-card p-3 d-flex align-items-center gap-3 h-100"
                style="border-left:4px solid #f59e0b;transition:transform .2s;"
                onmouseover="this.style.transform='translateX(4px)'"
                onmouseout="this.style.transform=''">
                <div style="font-size:1.8rem;">🚚</div>
                <div>
                    <div class="fw-bold" style="color:#1e1b4b;">Track My Orders</div>
                    <div style="font-size:.8rem;color:#6b7280;">View delivery status & history</div>
                </div>
                <i class="bi bi-chevron-right ms-auto" style="color:#9ca3af;"></i>
            </div>
        </a>
    </div>
    <div class="col-md-6">
        <a href="customer_reviews.php" style="text-decoration:none;">
            <div class="glass-card p-3 d-flex align-items-center gap-3 h-100"
                style="border-left:4px solid #10b981;transition:transform .2s;"
                onmouseover="this.style.transform='translateX(4px)'"
                onmouseout="this.style.transform=''">
                <div style="font-size:1.8rem;">⭐</div>
                <div>
                    <div class="fw-bold" style="color:#1e1b4b;">My Reviews</div>
                    <div style="font-size:.8rem;color:#6b7280;">Rate and review your purchases</div>
                </div>
                <i class="bi bi-chevron-right ms-auto" style="color:#9ca3af;"></i>
            </div>
        </a>
    </div>
</div>

        </div>
    </div>
</div>
</body>
</html>
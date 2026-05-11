<?php
require 'db.php';
include 'sidebar.php';

if ($role != 'customer') {
    header("Location: index.php");
    exit();
}

$cust_id = $_SESSION['reference_id'];

$filter_status = $_GET['status'] ?? 'all';

$ord_col_res = $conn->query("SHOW COLUMNS FROM `ORDER`");
$ord_cols    = [];
while ($c = $ord_col_res->fetch_assoc()) $ord_cols[] = $c['Field'];
$has_status  = in_array('status', $ord_cols);
$has_source  = in_array('source', $ord_cols);
$has_pm_id   = in_array('payment_method_id', $ord_cols);

$where = "WHERE o.customer_id = $cust_id";
if ($filter_status !== 'all' && $has_status) {
    $fs     = $conn->real_escape_string($filter_status);
    $where .= " AND o.status = '$fs'";
}

$status_sel = $has_status ? "o.status"  : "'Pending' AS status";
$source_sel = $has_source ? "o.source"  : "'—' AS source";

$pm_join = $has_pm_id
    ? "LEFT JOIN PAYMENT_METHOD pm ON o.payment_method_id = pm.payment_method_id"
    : "";
$pm_sel  = $has_pm_id ? "IFNULL(pm.method_name, 'N/A')" : "'N/A'";

$orders = $conn->query("
    SELECT o.order_id, o.order_date,
           $source_sel,
           $status_sel,
           o.total_amount,
           GROUP_CONCAT(CONCAT(p.name, ' x', oi.quantity) SEPARATOR ', ') AS items_summary,
           $pm_sel                        AS payment_method,
           IFNULL(d.status, 'Pending')    AS delivery_status
    FROM `ORDER` o
    LEFT JOIN ORDER_ITEM oi  ON o.order_id    = oi.order_id
    LEFT JOIN PRODUCT p      ON oi.product_id = p.product_id
    $pm_join
    LEFT JOIN DELIVERY d     ON o.order_id    = d.order_id
    $where
    GROUP BY o.order_id
    ORDER BY o.order_id DESC
");

$status_options = ['all', 'Pending', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'];

$status_color = [
    'Pending'   => ['bg' => '#fef3c7', 'color' => '#92400e', 'icon' => 'bi-hourglass-split'],
    'Confirmed' => ['bg' => '#dbeafe', 'color' => '#1e40af', 'icon' => 'bi-check-circle'],
    'Shipped'   => ['bg' => '#e0f2fe', 'color' => '#0369a1', 'icon' => 'bi-truck'],
    'Delivered' => ['bg' => '#dcfce7', 'color' => '#166534', 'icon' => 'bi-bag-check'],
    'Cancelled' => ['bg' => '#fee2e2', 'color' => '#991b1b', 'icon' => 'bi-x-circle'],
];
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
        <h2><i class="bi bi-truck me-2 text-indigo"></i>My Orders</h2>
        <p>Track the status, payment, and delivery of all your orders.</p>
    </div>
    <a href="place_order.php" class="btn fw-bold px-4 py-2"
        style="background:linear-gradient(135deg,#4338ca,#6366f1);color:#fff;border-radius:12px;border:none;">
        <i class="bi bi-plus-circle me-1"></i>New Order
    </a>
</div>

<div class="d-flex gap-2 flex-wrap mb-4">
    <?php foreach ($status_options as $opt): ?>
        <a href="?status=<?= $opt ?>"
            class="btn btn-sm fw-semibold px-3"
            style="border-radius:20px;font-size:0.8rem;
                   <?= $filter_status == $opt
                       ? 'background:linear-gradient(135deg,#4338ca,#6366f1);color:#fff;border:none;'
                       : 'background:#f3f4f6;color:#374151;border:1px solid #e5e7eb;' ?>">
            <?= $opt === 'all' ? 'All' : $opt ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if (!$orders || $orders->num_rows === 0): ?>
    <div class="glass-card p-5 text-center text-muted">
        <div style="font-size:3rem;margin-bottom:12px;">🛒</div>
        <div class="fw-bold mb-1" style="color:#1e1b4b;">No orders found</div>
        <div style="font-size:0.88rem;">
            <?= $filter_status !== 'all' ? "No \"$filter_status\" orders yet." : "You haven't placed any orders yet." ?>
        </div>
        <a href="place_order.php" class="btn mt-3 fw-bold px-4"
            style="background:#ede9fe;color:#5b21b6;border-radius:12px;border:none;">
            <i class="bi bi-plus-circle me-1"></i>Place Your First Order
        </a>
    </div>
<?php else: ?>
    <div class="d-flex flex-column gap-3">
        <?php while ($o = $orders->fetch_assoc()):
            $sc = $status_color[$o['status']] ?? ['bg' => '#f3f4f6', 'color' => '#6b7280', 'icon' => 'bi-circle'];
        ?>
            <div class="glass-card p-4" style="border-left:4px solid <?= $sc['color'] ?>;">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                    <div style="flex:1;">
                        <div class="fw-bold" style="color:#1e1b4b;font-size:1rem;">
                            #ORD-<?= str_pad($o['order_id'], 4, '0', STR_PAD_LEFT) ?>
                            <span class="ms-2 status-badge"
                                style="background:<?= $sc['bg'] ?>;color:<?= $sc['color'] ?>;font-size:0.72rem;">
                                <i class="bi <?= $sc['icon'] ?> me-1"></i><?= $o['status'] ?>
                            </span>
                        </div>
                        <div style="font-size:0.82rem;color:#6b7280;margin-top:4px;">
                            <i class="bi bi-calendar3 me-1"></i>
                            <?= date('F d, Y', strtotime($o['order_date'])) ?>
                            &nbsp;|&nbsp;
                            <i class="bi bi-broadcast me-1"></i>
                            <?= htmlspecialchars($o['source']) ?>
                        </div>
                        <div style="font-size:0.82rem;color:#374151;margin-top:6px;">
                            <i class="bi bi-box-seam me-1 text-indigo"></i>
                            <span><?= htmlspecialchars($o['items_summary'] ?? 'No items') ?></span>
                        </div>
                        
                        <div class="d-flex gap-2 flex-wrap mt-2">
                            <span style="font-size:0.75rem;color:#374151;">
                                <i class="bi bi-credit-card me-1"></i><?= htmlspecialchars($o['payment_method']) ?>
                            </span>
                            <span class="status-badge" style="background:#f3f4f6;color:#374151;font-size:0.72rem;">
                                <i class="bi bi-truck me-1"></i><?= htmlspecialchars($o['delivery_status']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="text-end">
                        <div style="font-size:1.4rem;font-weight:800;color:#1e1b4b;">
                            ₱<?= number_format($o['total_amount'], 2) ?>
                        </div>
                        <div style="font-size:0.75rem;color:#9ca3af;">Order Total</div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php endif; ?>

        </div>
    </div>
</div>
</body>
</html>

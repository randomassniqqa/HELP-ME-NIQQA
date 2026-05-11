<?php
require 'db.php';
include 'sidebar.php';

if ($role != 'admin') {
    header("Location: index.php");
    exit();
}

$admin_id = $_SESSION['reference_id'];
$success  = "";
$error    = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id'], $_POST['new_status'])) {
    $order_id   = (int) $_POST['order_id'];
    $new_status = $_POST['new_status'];
    $allowed    = ['Pending', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'];

    if (in_array($new_status, $allowed) && $order_id > 0) {
        $conn->begin_transaction();
        try {
            
            $stmt = $conn->prepare("UPDATE `ORDER` SET status = ?, admin_id = ? WHERE order_id = ?");
            $stmt->bind_param("sii", $new_status, $admin_id, $order_id);
            $stmt->execute();
            $stmt->close();

            
            $del_status = match($new_status) {
                'Confirmed' => 'Pending',
                'Shipped'   => 'In Transit',
                'Delivered' => 'Delivered',
                'Cancelled' => 'Pending',
                default     => 'Pending',
            };
            $conn->query("
                INSERT INTO DELIVERY (order_id, salesman_name, status)
                VALUES ($order_id, 'TBD', '$del_status')
                ON DUPLICATE KEY UPDATE
                    status        = '$del_status',
                    delivery_date = " . ($new_status === 'Delivered' ? "NOW()" : "delivery_date") . "
            ");

            
            if ($new_status === 'Confirmed') {
                $items = $conn->query("SELECT product_id, quantity FROM ORDER_ITEM WHERE order_id = $order_id");
                while ($item = $items->fetch_assoc()) {
                    $pid = (int) $item['product_id'];
                    $conn->query("UPDATE INVENTORY SET quantity = GREATEST(0, quantity - {$item['quantity']}) WHERE product_id = $pid");

                    
                    $stock_res = $conn->query("SELECT i.quantity, p.name FROM INVENTORY i JOIN PRODUCT p ON i.product_id = p.product_id WHERE i.product_id = $pid LIMIT 1");
                    if ($stock_res && $sr = $stock_res->fetch_assoc()) {
                        $new_qty  = (int) $sr['quantity'];
                        $pname    = $conn->real_escape_string($sr['name']);
                        $msg      = null;
                        if ($new_qty === 0) {
                            $msg = "⚠️ OUT OF STOCK: \"$pname\" has 0 units remaining.";
                        } elseif ($new_qty <= 10) {
                            $msg = "🔔 LOW STOCK: \"$pname\" is down to $new_qty units.";
                        }
                        if ($msg) {
                            $dup = $conn->query("SELECT notif_id FROM NOTIFICATION WHERE product_id = $pid AND message = '$msg' AND created_at >= NOW() - INTERVAL 24 HOUR LIMIT 1");
                            if (!$dup || $dup->num_rows === 0) {
                                $conn->query("INSERT INTO NOTIFICATION (product_id, message, recipient_type) VALUES ($pid, '$msg', 'admin')");
                            }
                        }
                    }
                }
            }

            $conn->commit();
            $success = "Order #ORD-" . str_pad($order_id, 4, '0', STR_PAD_LEFT) . " updated to \"$new_status\".";

            
            $tbl_check = $conn->query("SHOW TABLES LIKE 'CUSTOMER_NOTIFICATION'");
            if ($tbl_check && $tbl_check->num_rows > 0) {
                
                $cust_res = $conn->query("SELECT customer_id FROM `ORDER` WHERE order_id = $order_id LIMIT 1");
                if ($cust_res && $crow = $cust_res->fetch_assoc()) {
                    $cust_id = (int) $crow['customer_id'];
                    $ord_label = "#ORD-" . str_pad($order_id, 4, '0', STR_PAD_LEFT);
                    $notif_msg = match($new_status) {
                        'Confirmed'  => "✅ Your order $ord_label has been confirmed and is being prepared.",
                        'Shipped'    => "🚚 Your order $ord_label is on its way! Expect delivery soon.",
                        'Delivered'  => "🎉 Your order $ord_label has been delivered. Enjoy your purchase!",
                        'Cancelled'  => "❌ Your order $ord_label has been cancelled. Contact us for assistance.",
                        default      => "📦 Your order $ord_label status has been updated to \"$new_status\".",
                    };
                    $msg_esc = $conn->real_escape_string($notif_msg);
                    $conn->query("INSERT INTO CUSTOMER_NOTIFICATION (customer_id, order_id, message) VALUES ($cust_id, $order_id, '$msg_esc')");
                }
            }
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to update order: " . $e->getMessage();
        }
    } else {
        $error = "Invalid order or status.";
    }
}

$has_status = (bool) $conn->query("SHOW COLUMNS FROM `ORDER` LIKE 'status'")->num_rows;
$has_source = (bool) $conn->query("SHOW COLUMNS FROM `ORDER` LIKE 'source'")->num_rows;
$has_pm_id  = (bool) $conn->query("SHOW COLUMNS FROM `ORDER` LIKE 'payment_method_id'")->num_rows;
$has_del    = (bool) $conn->query("SHOW TABLES LIKE 'DELIVERY'")->num_rows;

$status_sel = $has_status ? "o.status"  : "'Pending' AS status";
$source_sel = $has_source ? "o.source"  : "'Direct' AS source";
$pm_join    = $has_pm_id  ? "LEFT JOIN PAYMENT_METHOD pm ON o.payment_method_id = pm.payment_method_id" : "";
$pm_sel     = $has_pm_id  ? "IFNULL(pm.method_name, 'N/A')" : "'N/A'";
$del_join   = $has_del    ? "LEFT JOIN DELIVERY d ON o.order_id = d.order_id" : "";
$del_sel    = $has_del    ? "IFNULL(d.status, '—')" : "'—'";

$filter_status = $_GET['status'] ?? 'all';
$where = "WHERE 1";
if ($filter_status !== 'all' && $has_status) {
    $fs    = $conn->real_escape_string($filter_status);
    $where .= " AND o.status = '$fs'";
}

$orders = $conn->query("
    SELECT o.order_id, o.order_date,
           $status_sel,
           $source_sel,
           o.total_amount,
           c.name    AS customer_name,
           c.address AS address,
           COUNT(oi.order_id)   AS item_count,
           $pm_sel              AS payment_method,
           $del_sel             AS delivery_status
    FROM `ORDER` o
    JOIN  CUSTOMER c        ON o.customer_id = c.customer_id
    LEFT JOIN ORDER_ITEM oi ON o.order_id    = oi.order_id
    $pm_join
    $del_join
    $where
    GROUP BY o.order_id
    ORDER BY o.order_id DESC
");

$status_options = ['all', 'Pending', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'];

$status_color = [
    'Pending'   => ['bg' => '#fef3c7', 'color' => '#92400e'],
    'Confirmed' => ['bg' => '#dbeafe', 'color' => '#1e40af'],
    'Shipped'   => ['bg' => '#e0f2fe', 'color' => '#0369a1'],
    'Delivered' => ['bg' => '#dcfce7', 'color' => '#166534'],
    'Cancelled' => ['bg' => '#fee2e2', 'color' => '#991b1b'],
];
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
        <h2><i class="bi bi-check2-circle me-2 text-indigo"></i>Process Orders</h2>
        <p>Review, update, and manage all customer orders.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert d-flex align-items-center gap-2 mb-4 fw-semibold"
        style="background:#dcfce7;border:1px solid #86efac;border-radius:14px;color:#166534;padding:14px 18px;">
        <i class="bi bi-check-circle-fill fs-5"></i><span><?= htmlspecialchars($success) ?></span>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert d-flex align-items-center gap-2 mb-4"
        style="background:#fee2e2;border:1px solid #fca5a5;border-radius:14px;color:#991b1b;padding:14px 18px;">
        <i class="bi bi-exclamation-circle-fill fs-5"></i><span><?= htmlspecialchars($error) ?></span>
    </div>
<?php endif; ?>

<div class="d-flex gap-2 flex-wrap mb-4">
    <?php foreach ($status_options as $opt): ?>
        <a href="?status=<?= $opt ?>"
            class="btn btn-sm fw-semibold px-3"
            style="border-radius:20px;font-size:0.8rem;
                   <?= $filter_status == $opt
                       ? 'background:linear-gradient(135deg,#4338ca,#6366f1);color:#fff;border:none;'
                       : 'background:#f3f4f6;color:#374151;border:1px solid #e5e7eb;' ?>">
            <?= $opt === 'all' ? 'All Orders' : $opt ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="glass-card overflow-hidden">
    <div class="d-flex justify-content-between align-items-center p-4 pb-0">
        <div class="fw-bold" style="color:#1e1b4b;font-size:0.95rem;">
            <i class="bi bi-table me-2 text-indigo"></i>Order Queue
        </div>
        <div style="font-size:0.8rem;color:#9ca3af;"><?= $orders ? $orders->num_rows : 0 ?> order(s)</div>
    </div>
    <div class="table-responsive mt-3">
        <table class="table table-hover align-middle mb-0">
            <thead style="background:#f8fafc;">
                <tr style="font-size:0.78rem;text-transform:uppercase;letter-spacing:0.5px;color:#6b7280;font-weight:700;">
                    <th class="px-4 py-3">Order #</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Channel</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Delivery</th>
                    <th>Status</th>
                    <th>Update</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$orders || $orders->num_rows === 0): ?>
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            <div style="font-size:2.5rem;margin-bottom:10px;">📭</div>
                            No orders found<?= $filter_status !== 'all' ? " with status \"$filter_status\"" : "" ?>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($o = $orders->fetch_assoc()):
                        $sc = $status_color[$o['status']] ?? ['bg' => '#f3f4f6', 'color' => '#6b7280'];
                    ?>
                        <tr style="font-size:0.87rem;">
                            <td class="px-4 py-3">
                                <span style="font-weight:800;color:#1e1b4b;">
                                    #ORD-<?= str_pad($o['order_id'], 4, '0', STR_PAD_LEFT) ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($o['customer_name']) ?></div>
                                <div style="font-size:0.75rem;color:#9ca3af;max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    <?= htmlspecialchars($o['address'] ?? '—') ?>
                                </div>
                            </td>
                            <td style="color:#6b7280;"><?= date('M d, Y', strtotime($o['order_date'])) ?></td>
                            <td>
                                <span style="background:#f3f4f6;color:#374151;font-size:0.75rem;font-weight:600;padding:3px 10px;border-radius:20px;">
                                    <?= htmlspecialchars($o['source']) ?>
                                </span>
                            </td>
                            <td class="fw-semibold text-center" style="color:#4338ca;"><?= $o['item_count'] ?></td>
                            <td class="fw-bold" style="color:#1e1b4b;">₱<?= number_format($o['total_amount'], 2) ?></td>
                            <td>
                                <div style="font-size:0.78rem;color:#374151;"><?= htmlspecialchars($o['payment_method'] ?? 'N/A') ?></div>
                            </td>
                            <td>
                                <span class="status-badge" style="background:#f3f4f6;color:#374151;font-size:0.72rem;">
                                    <?= htmlspecialchars($o['delivery_status']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge"
                                    style="background:<?= $sc['bg'] ?>;color:<?= $sc['color'] ?>;">
                                    <?= $o['status'] ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" class="d-flex gap-2 align-items-center">
                                    <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                                    <select name="new_status" class="form-select form-select-sm"
                                        style="min-width:120px;border-radius:8px;font-size:0.8rem;">
                                        <?php foreach (['Pending','Confirmed','Shipped','Delivered','Cancelled'] as $s): ?>
                                            <option value="<?= $s ?>" <?= $o['status'] == $s ? 'selected' : '' ?>><?= $s ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm fw-bold px-3"
                                        style="background:#4338ca;color:#fff;border-radius:8px;border:none;font-size:0.78rem;white-space:nowrap;">
                                        <i class="bi bi-arrow-repeat me-1"></i>Update
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
    .form-select {
        border: 1px solid #e5e7eb;
        font-family: 'Poppins', sans-serif;
        color: #1f2937;
        transition: border-color 0.25s, box-shadow 0.25s;
    }
    .form-select:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
        outline: none;
    }
    .table > :not(caption) > * > * { border-color: #f3f4f6; }
    .table tbody tr:hover { background: #fafbff; }
</style>

        </div>
    </div>
</div>
</body>
</html>

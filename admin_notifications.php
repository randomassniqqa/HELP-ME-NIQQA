<?php
require 'db.php';
include 'sidebar.php';

if ($role != 'admin') {
    header("Location: index.php");
    exit();
}

$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['dismiss'])) {
    $nid = (int) $_POST['notif_id'];
    $conn->query("DELETE FROM NOTIFICATION WHERE notif_id = $nid AND recipient_type = 'admin'");
    $success = "Notification dismissed.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['dismiss_all'])) {
    $conn->query("DELETE FROM NOTIFICATION WHERE recipient_type = 'admin'");
    $success = "All notifications cleared.";
}

$notifications = $conn->query(
    "SELECT n.notif_id, n.message, n.created_at,
            p.name AS product_name, p.product_id,
            i.quantity AS current_stock
     FROM NOTIFICATION n
     LEFT JOIN PRODUCT p   ON n.product_id = p.product_id
     LEFT JOIN INVENTORY i ON i.product_id = p.product_id
     WHERE n.recipient_type = 'admin'
     ORDER BY n.created_at DESC"
);
$total = $notifications ? $notifications->num_rows : 0;
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
        <h2><i class="bi bi-bell-fill me-2" style="color:#ef4444;"></i>Notifications</h2>
        <p>Stock alerts triggered when inventory drops to low or out-of-stock levels.</p>
    </div>
    <?php if ($total > 0): ?>
        <form method="POST">
            <button type="submit" name="dismiss_all" value="1"
                onclick="return confirm('Clear all <?= $total ?> notification(s)?')"
                class="btn fw-semibold px-4 py-2"
                style="background:#fee2e2;color:#991b1b;border-radius:12px;border:none;font-size:.88rem;">
                <i class="bi bi-trash me-1"></i>Clear All (<?= $total ?>)
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if ($success): ?>
    <div class="alert d-flex align-items-center gap-2 mb-4 fw-semibold"
        style="background:#dcfce7;border:1px solid #86efac;border-radius:14px;color:#166534;padding:14px 18px;">
        <i class="bi bi-check-circle-fill fs-5"></i><span><?= htmlspecialchars($success) ?></span>
    </div>
<?php endif; ?>

<?php if ($total === 0): ?>
    
    <div class="glass-card d-flex flex-column align-items-center justify-content-center py-5"
        style="min-height:320px;text-align:center;">
        <div style="width:80px;height:80px;background:linear-gradient(135deg,#f0fdf4,#dcfce7);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:2.2rem;margin-bottom:1.2rem;box-shadow:0 4px 20px rgba(34,197,94,.15);">
            ✅
        </div>
        <h5 style="font-weight:800;color:#1e1b4b;margin-bottom:.4rem;">All Clear!</h5>
        <p style="color:#6b7280;font-size:.9rem;max-width:300px;">
            No stock alerts at the moment. Notifications will appear here when inventory runs low after an order is confirmed.
        </p>
        <a href="admin_products.php" class="btn mt-3 fw-semibold px-4"
            style="background:linear-gradient(135deg,#4338ca,#6366f1);color:#fff;border-radius:12px;border:none;font-size:.88rem;">
            <i class="bi bi-box-seam me-1"></i>View Inventory
        </a>
    </div>

<?php else: ?>
    <div class="d-flex flex-column gap-3">
    <?php while ($n = $notifications->fetch_assoc()):
        $msg      = $n['message'];
        $is_order = str_starts_with($msg, '🛒');
        $is_out   = str_contains($msg, 'OUT OF STOCK');

        if ($is_order) {
            $accent = '#4338ca'; $bg = '#f0f4ff'; $border = '#a5b4fc';
            $icon = '🛒'; $label = 'New Order'; $label_bg = '#ede9fe'; $label_c = '#5b21b6';
        } elseif ($is_out) {
            $accent = '#dc2626'; $bg = '#fff5f5'; $border = '#fca5a5';
            $icon = '🚨'; $label = 'Out of Stock'; $label_bg = '#fee2e2'; $label_c = '#991b1b';
        } else {
            $accent = '#d97706'; $bg = '#fffbeb'; $border = '#fcd34d';
            $icon = '⚠️'; $label = 'Low Stock'; $label_bg = '#fef3c7'; $label_c = '#92400e';
        }
        $ago = human_time_diff(strtotime($n['created_at']));
    ?>
        <div style="background:<?= $bg ?>;border:1px solid <?= $border ?>;border-left:5px solid <?= $accent ?>;border-radius:16px;padding:1.2rem 1.5rem;display:flex;align-items:center;gap:1rem;animation:fadeIn .4s ease;">
            <div style="font-size:1.8rem;flex-shrink:0;"><?= $icon ?></div>

            <div style="flex:1;min-width:0;">
                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <span style="background:<?= $label_bg ?>;color:<?= $label_c ?>;font-size:.7rem;font-weight:700;padding:2px 10px;border-radius:20px;">
                        <?= $label ?>
                    </span>
                    <?php if (!$is_order && $n['product_name']): ?>
                        <span style="font-weight:700;color:#1e1b4b;font-size:.88rem;"><?= htmlspecialchars($n['product_name']) ?></span>
                    <?php endif; ?>
                    <?php if (!$is_order && $n['current_stock'] !== null): ?>
                        <span style="background:#f3f4f6;color:#6b7280;font-size:.7rem;font-weight:600;padding:2px 10px;border-radius:20px;">
                            <?= number_format($n['current_stock']) ?> units left
                        </span>
                    <?php endif; ?>
                </div>
                <p style="margin:0;color:#374151;font-size:.9rem;font-weight:500;"><?= htmlspecialchars($msg) ?></p>
                <div style="margin-top:4px;font-size:.75rem;color:#9ca3af;">
                    <i class="bi bi-clock me-1"></i><?= $ago ?>
                    &bull; #<?= str_pad($n['notif_id'], 4, '0', STR_PAD_LEFT) ?>
                </div>
            </div>

            <div class="d-flex gap-2 flex-shrink-0">
                <?php if ($is_order): ?>
                    <a href="admin_process_orders.php" class="btn btn-sm fw-semibold px-3"
                        style="background:#ede9fe;color:#5b21b6;border-radius:8px;border:none;font-size:.78rem;white-space:nowrap;">
                        <i class="bi bi-check2-circle me-1"></i>Process
                    </a>
                <?php else: ?>
                    <a href="admin_products.php" class="btn btn-sm fw-semibold px-3"
                        style="background:#ede9fe;color:#5b21b6;border-radius:8px;border:none;font-size:.78rem;white-space:nowrap;">
                        <i class="bi bi-box-seam me-1"></i>Restock
                    </a>
                <?php endif; ?>
                <form method="POST" style="margin:0;">
                    <input type="hidden" name="notif_id" value="<?= $n['notif_id'] ?>">
                    <button type="submit" name="dismiss" value="1"
                        class="btn btn-sm fw-semibold px-3"
                        style="background:#fee2e2;color:#991b1b;border-radius:8px;border:none;font-size:.78rem;">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </form>
            </div>
        </div>
    <?php endwhile; ?>
    </div>
<?php endif; ?>

<style>
    @keyframes fadeIn {
        from { opacity:0; transform:translateY(8px); }
        to   { opacity:1; transform:translateY(0); }
    }
</style>

<?php

function human_time_diff(int $ts): string {
    $diff = time() - $ts;
    if ($diff < 60)     return "Just now";
    if ($diff < 3600)   return floor($diff / 60) . "m ago";
    if ($diff < 86400)  return floor($diff / 3600) . "h ago";
    if ($diff < 604800) return floor($diff / 86400) . "d ago";
    return date('M d, Y', $ts);
}
?>

        </div>
    </div>
</div>
</body>
</html>

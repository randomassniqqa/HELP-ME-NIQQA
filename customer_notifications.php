<?php
require 'db.php';
include 'sidebar.php';

if ($role != 'customer') {
    header("Location: index.php");
    exit();
}

$cust_id = (int) $_SESSION['reference_id'];

$notif_table = $conn->query("SHOW TABLES LIKE 'NOTIFICATION'")->num_rows > 0
    ? 'NOTIFICATION'
    : 'CUSTOMER_NOTIFICATION';

$conn->query("UPDATE $notif_table SET is_read = 1 WHERE customer_id = $cust_id AND is_read = 0");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['dismiss'])) {
    $nid = (int) $_POST['notif_id'];
    $conn->query("DELETE FROM $notif_table WHERE notif_id = $nid AND customer_id = $cust_id");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['clear_all'])) {
    $conn->query("DELETE FROM $notif_table WHERE customer_id = $cust_id");
}

$notifications = $conn->query(
    "SELECT n.notif_id, n.message, n.is_read, n.created_at, n.order_id,
            o.status AS order_status, o.total_amount
     FROM $notif_table n
     LEFT JOIN `ORDER` o ON n.order_id = o.order_id
     WHERE n.customer_id = $cust_id
     " . (($notif_table === 'NOTIFICATION') ? "AND n.recipient_type = 'customer'" : "") . "
     ORDER BY n.created_at DESC"
);
$total = $notifications ? $notifications->num_rows : 0;

function time_ago(string $dt): string {
    $diff = time() - strtotime($dt);
    if ($diff < 60)     return "Just now";
    if ($diff < 3600)   return floor($diff / 60) . "m ago";
    if ($diff < 86400)  return floor($diff / 3600) . "h ago";
    if ($diff < 604800) return floor($diff / 86400) . "d ago";
    return date('M d, Y', strtotime($dt));
}
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
        <h2><i class="bi bi-bell-fill me-2" style="color:#6366f1;"></i>My Notifications</h2>
        <p>Order updates and alerts from DJLN Marketing.</p>
    </div>
    <?php if ($total > 0): ?>
        <form method="POST">
            <button type="submit" name="clear_all" value="1"
                onclick="return confirm('Clear all <?= $total ?> notification(s)?')"
                class="btn fw-semibold px-4 py-2"
                style="background:#fee2e2;color:#991b1b;border-radius:12px;border:none;font-size:.88rem;">
                <i class="bi bi-trash me-1"></i>Clear All
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if ($total === 0): ?>
    
    <div class="glass-card d-flex flex-column align-items-center justify-content-center py-5"
        style="min-height:340px;text-align:center;">
        <div style="width:80px;height:80px;background:linear-gradient(135deg,#ede9fe,#ddd6fe);border-radius:50%;
            display:flex;align-items:center;justify-content:center;font-size:2.2rem;
            margin-bottom:1.2rem;box-shadow:0 4px 20px rgba(99,102,241,.15);">
            🔔
        </div>
        <h5 style="font-weight:800;color:#1e1b4b;margin-bottom:.4rem;">No Notifications Yet</h5>
        <p style="color:#6b7280;font-size:.9rem;max-width:320px;">
            You'll get notified here when your order is confirmed, shipped, or delivered.
        </p>
        <a href="place_order.php" class="btn mt-3 fw-semibold px-4"
            style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border-radius:12px;border:none;font-size:.88rem;">
            <i class="bi bi-plus-circle me-1"></i>Place an Order
        </a>
    </div>

<?php else: ?>
    <div class="d-flex flex-column gap-3">
    <?php while ($n = $notifications->fetch_assoc()):
        
        $msg = $n['message'];
        if (str_starts_with($msg, '✅')) {
            $accent = '#4338ca'; $bg = '#f0f4ff'; $border = '#a5b4fc'; $dot_color = '#6366f1';
        } elseif (str_starts_with($msg, '🚚')) {
            $accent = '#0369a1'; $bg = '#f0f9ff'; $border = '#7dd3fc'; $dot_color = '#0ea5e9';
        } elseif (str_starts_with($msg, '🎉')) {
            $accent = '#166534'; $bg = '#f0fdf4'; $border = '#86efac'; $dot_color = '#22c55e';
        } elseif (str_starts_with($msg, '❌')) {
            $accent = '#991b1b'; $bg = '#fff5f5'; $border = '#fca5a5'; $dot_color = '#ef4444';
        } else {
            $accent = '#374151'; $bg = '#f9fafb'; $border = '#e5e7eb'; $dot_color = '#9ca3af';
        }
        $is_unread = !$n['is_read']; 
    ?>
        <div style="background:<?= $bg ?>;border:1px solid <?= $border ?>;border-left:5px solid <?= $accent ?>;
            border-radius:16px;padding:1.2rem 1.5rem;display:flex;align-items:flex-start;gap:1rem;
            animation:fadeIn .4s ease;">

            
            <div style="font-size:1.8rem;flex-shrink:0;margin-top:2px;">
                <?php
                if (str_starts_with($msg, '✅'))      echo '✅';
                elseif (str_starts_with($msg, '🚚'))  echo '🚚';
                elseif (str_starts_with($msg, '🎉'))  echo '🎉';
                elseif (str_starts_with($msg, '❌'))  echo '❌';
                else                                   echo '📦';
                ?>
            </div>

            
            <div style="flex:1;min-width:0;">
                <p style="margin:0 0 4px;color:#1f2937;font-size:.92rem;font-weight:<?= $is_unread ? '600' : '400' ?>;">
                    <?= htmlspecialchars($msg) ?>
                </p>

                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <span style="font-size:.75rem;color:#9ca3af;">
                        <i class="bi bi-clock me-1"></i><?= time_ago($n['created_at']) ?>
                    </span>
                    <?php if ($n['order_id']): ?>
                        <a href="customer_orders.php"
                            style="font-size:.75rem;font-weight:600;color:<?= $accent ?>;text-decoration:none;
                                background:rgba(99,102,241,.08);padding:2px 10px;border-radius:20px;border:1px solid <?= $border ?>;">
                            View Order #ORD-<?= str_pad($n['order_id'], 4, '0', STR_PAD_LEFT) ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($n['total_amount']): ?>
                        <span style="font-size:.75rem;color:#6b7280;">
                            ₱<?= number_format($n['total_amount'], 2) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            
            <form method="POST" style="margin:0;flex-shrink:0;">
                <input type="hidden" name="notif_id" value="<?= $n['notif_id'] ?>">
                <button type="submit" name="dismiss" value="1"
                    title="Dismiss"
                    style="background:none;border:none;cursor:pointer;font-size:1rem;color:#9ca3af;padding:4px 8px;
                        border-radius:8px;transition:background .2s,color .2s;"
                    onmouseover="this.style.background='#fee2e2';this.style.color='#991b1b';"
                    onmouseout="this.style.background='none';this.style.color='#9ca3af';">
                    <i class="bi bi-x-lg"></i>
                </button>
            </form>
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

        </div>
    </div>
</div>
</body>
</html>

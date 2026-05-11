<?php

require 'db.php';
$results = [];

$sql = "
CREATE TABLE IF NOT EXISTS CUSTOMER_NOTIFICATION (
    notif_id    INT(11)      NOT NULL AUTO_INCREMENT,
    customer_id INT(11)      NOT NULL,
    order_id    INT(11)      DEFAULT NULL,
    message     TEXT         NOT NULL,
    is_read     TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (notif_id),
    KEY fk_cn_customer (customer_id),
    KEY fk_cn_order    (order_id),
    CONSTRAINT fk_cn_customer FOREIGN KEY (customer_id) REFERENCES CUSTOMER (customer_id) ON DELETE CASCADE,
    CONSTRAINT fk_cn_order    FOREIGN KEY (order_id)    REFERENCES \`ORDER\`   (order_id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if ($conn->query($sql)) {
    $results[] = ['status'=>'success', 'msg'=>'Table <code>CUSTOMER_NOTIFICATION</code> created (or already existed).'];
} else {
    $results[] = ['status'=>'error', 'msg'=>'Error: ' . $conn->error];
}

$cols = $conn->query("SHOW COLUMNS FROM CUSTOMER_NOTIFICATION");
$schema = [];
if ($cols) while ($r = $cols->fetch_assoc()) $schema[] = $r;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Migration — Customer Notifications</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family:'Poppins',sans-serif; background:#f8fafc; padding:40px; color:#1f2937; }
        h2   { color:#1e1b4b; margin-bottom:1rem; }
        .card { background:#fff; border-radius:16px; padding:24px; box-shadow:0 4px 20px rgba(0,0,0,.08); margin-bottom:20px; }
        .success { color:#166534; background:#dcfce7; border:1px solid #86efac; border-radius:10px; padding:12px 18px; }
        .error   { color:#991b1b; background:#fee2e2; border:1px solid #fca5a5; border-radius:10px; padding:12px 18px; }
        table    { width:100%; border-collapse:collapse; font-size:.88rem; }
        th,td    { padding:10px 14px; text-align:left; border-bottom:1px solid #e5e7eb; }
        th       { background:#f3f4f6; font-weight:700; color:#6b7280; text-transform:uppercase; font-size:.75rem; }
        .btn     { display:inline-block; margin-top:16px; padding:10px 24px; background:linear-gradient(135deg,#4338ca,#6366f1); color:#fff; border-radius:10px; text-decoration:none; font-weight:700; }
        .warn    { color:#92400e; background:#fef3c7; border-radius:10px; padding:10px 16px; font-size:.85rem; margin-top:16px; }
    </style>
</head>
<body>
<h2>⚙️ Migration — Customer Notification Table</h2>
<div class="card">
    <?php foreach ($results as $r): ?>
        <div class="<?= $r['status'] ?>" style="margin-bottom:8px;"><?= $r['msg'] ?></div>
    <?php endforeach; ?>
</div>
<?php if (!empty($schema)): ?>
<div class="card">
    <h3 style="margin:0 0 14px;font-size:1rem;">CUSTOMER_NOTIFICATION Schema</h3>
    <table>
        <thead><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr></thead>
        <tbody>
            <?php foreach ($schema as $col): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($col['Field']) ?></strong></td>
                    <td><?= htmlspecialchars($col['Type']) ?></td>
                    <td><?= $col['Null'] ?></td>
                    <td><?= $col['Key'] ?></td>
                    <td><?= $col['Default'] ?? 'NULL' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<a href="customer_dashboard.php" class="btn">→ Go to Dashboard</a>
<div class="warn">⚠️ Delete <code>setup_customer_notif.php</code> after confirming migration.</div>
</body>
</html>

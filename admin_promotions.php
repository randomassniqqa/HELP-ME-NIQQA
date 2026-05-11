<?php
require 'db.php';
include 'sidebar.php';

if ($role != 'admin') {
    header("Location: index.php");
    exit();
}

$success = "";
$error   = "";

$admin_id = $_SESSION['reference_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $code_name       = strtoupper(trim($_POST['code_name']));
    $discount_amount = (float) $_POST['discount_amount'];

    if (empty($code_name) || $discount_amount <= 0) {
        $error = "Please enter a code name and a valid discount amount.";
    } else {
        $stmt = $conn->prepare("INSERT INTO PROMOTION (admin_id, code_name, discount_amount) VALUES (?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("isd", $admin_id, $code_name, $discount_amount);
            if ($stmt->execute()) {
                $success = "Promotion \"$code_name\" created successfully!";
            } else {
                $error = "Failed to create promotion: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = "Database error: " . $conn->error;
        }
    }
}

$promos = $conn->query("SELECT * FROM PROMOTION ORDER BY promo_code_id DESC");
$today  = date('Y-m-d');
?>

<div class="page-header d-flex justify-content-between align-items-start">
    <div>
        <h2><i class="bi bi-tag me-2 text-indigo"></i>Promos</h2>
        <p>Create and manage discount codes for your customers.</p>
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

<div class="glass-card p-4 mb-4" style="border-left:4px solid #8b5cf6;">
    <div class="fw-bold mb-3" style="color:#1e1b4b;font-size:0.95rem;">
        <i class="bi bi-plus-circle me-2 text-indigo"></i>Create New Promo
    </div>
    <form method="POST" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Code Name</label>
            <input type="text" name="code_name" class="form-control text-uppercase" placeholder="e.g. SALE20" maxlength="50" required>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Discount Amount (₱)</label>
            <input type="number" step="0.01" min="0.01" name="discount_amount" class="form-control" placeholder="0.00" required>
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn w-100 fw-bold py-2"
                style="background:linear-gradient(135deg,#7c3aed,#8b5cf6);color:#fff;border-radius:12px;border:none;">
                <i class="bi bi-plus-lg me-1"></i>Add Promo
            </button>
        </div>
    </form>
</div>

<div class="glass-card overflow-hidden">
    <div class="d-flex justify-content-between align-items-center p-4 pb-0">
        <div class="fw-bold" style="color:#1e1b4b;font-size:0.95rem;">
            <i class="bi bi-table me-2 text-indigo"></i>All Promos
        </div>
        <div style="font-size:0.8rem;color:#9ca3af;"><?= $promos ? $promos->num_rows : 0 ?> record(s)</div>
    </div>
    <div class="table-responsive mt-3">
        <table class="table table-hover align-middle mb-0">
            <thead style="background:#f8fafc;">
                <tr style="font-size:0.78rem;text-transform:uppercase;letter-spacing:0.5px;color:#6b7280;font-weight:700;">
                    <th class="px-4 py-3">ID</th>
                    <th>Code Name</th>
                    <th>Discount Amount</th>
                    <th>Created By (Admin ID)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$promos || $promos->num_rows === 0): ?>
                    <tr>
                        <td colspan="4" class="text-center py-5 text-muted">
                            <div style="font-size:2.5rem;margin-bottom:10px;">🏷️</div>
                            No promos found. Create your first promo above.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($promo = $promos->fetch_assoc()): ?>
                        <tr style="font-size:0.88rem;">
                            <td class="px-4 py-3">
                                <span style="font-size:0.75rem;font-weight:700;color:#9ca3af;background:#f3f4f6;padding:3px 8px;border-radius:6px;">
                                    #<?= str_pad($promo['promo_code_id'], 3, '0', STR_PAD_LEFT) ?>
                                </span>
                            </td>
                            <td>
                                <span style="background:#ede9fe;color:#5b21b6;font-size:0.82rem;font-weight:800;padding:5px 12px;border-radius:8px;letter-spacing:1px;font-family:monospace;">
                                    <?= htmlspecialchars($promo['code_name']) ?>
                                </span>
                            </td>
                            <td class="fw-bold" style="color:#7c3aed;">
                                ₱<?= number_format($promo['discount_amount'], 2) ?>
                            </td>
                            <td style="color:#6b7280;">#<?= str_pad($promo['admin_id'], 4, '0', STR_PAD_LEFT) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
    .form-control, .form-select {
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        font-family: 'Poppins', sans-serif;
        font-size: 0.88rem;
        padding: 0.6rem 1rem;
        color: #1f2937;
        transition: border-color 0.25s, box-shadow 0.25s;
    }
    .form-control:focus {
        border-color: #8b5cf6;
        box-shadow: 0 0 0 3px rgba(139,92,246,0.15);
        outline: none;
    }
    .table > :not(caption) > * > * { border-color: #f3f4f6; }
    .table tbody tr:hover { background: #fafbff; }
    .text-uppercase { text-transform: uppercase; }
</style>

        </div>
    </div>
</div>
</body>
</html>

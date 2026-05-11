<?php
require 'db.php';
include 'sidebar.php';

if ($role != 'admin') {
    header("Location: index.php");
    exit();
}

$success = "";
$error   = "";

$col_res   = $conn->query("SHOW COLUMNS FROM CUSTOMER");
$cust_cols = [];
while ($c = $col_res->fetch_assoc()) $cust_cols[] = $c['Field'];
$has_contact = in_array('contact_no', $cust_cols);
$has_phone   = in_array('phone', $cust_cols) || $has_contact;
$phone_col   = $has_contact ? 'contact_no' : ($has_phone ? 'phone' : null);
$has_email   = in_array('email', $cust_cols);

$extra_cols = "";
if ($phone_col)  $extra_cols .= ", c.$phone_col AS contact_no";
if ($has_email)  $extra_cols .= ", c.email";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_customer'])) {
    $del_id = (int) $_POST['customer_id'];
    $conn->begin_transaction();
    try {
        
        $conn->query("DELETE FROM USER_ACCOUNT WHERE reference_id = $del_id AND role = 'customer'");
        
        $stmt_del = $conn->prepare("DELETE FROM CUSTOMER WHERE customer_id = ?");
        $stmt_del->bind_param("i", $del_id);
        $stmt_del->execute();
        $stmt_del->close();
        $conn->commit();
        $success = "Customer #" . str_pad($del_id, 4, '0', STR_PAD_LEFT) . " has been removed.";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Failed to delete customer: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_customer'])) {
    $customer_id = (int) $_POST['customer_id'];
    $name        = trim($_POST['name']);
    $address     = trim($_POST['address']);

    if (empty($name)) {
        $error = "Name cannot be empty.";
    } else {
        $set_parts  = ["name = ?", "address = ?"];
        $bind_types = "ss";
        $bind_vals  = [$name, $address];

        if ($phone_col) {
            $set_parts[]  = "$phone_col = ?";
            $bind_types  .= "s";
            $bind_vals[]  = trim($_POST['contact_no'] ?? '');
        }
        if ($has_email) {
            $set_parts[]  = "email = ?";
            $bind_types  .= "s";
            $bind_vals[]  = trim($_POST['email'] ?? '');
        }

        $bind_types .= "i";
        $bind_vals[] = $customer_id;

        $stmt = $conn->prepare("UPDATE CUSTOMER SET " . implode(", ", $set_parts) . " WHERE customer_id = ?");
        $stmt->bind_param($bind_types, ...$bind_vals);
        $success = $stmt->execute() ? "Customer #" . str_pad($customer_id, 4, '0', STR_PAD_LEFT) . " updated." : "Update failed: " . $stmt->error;
        $stmt->close();
    }
}

$search = trim($_GET['search'] ?? '');
$where  = "WHERE 1";
if (!empty($search)) {
    $s      = $conn->real_escape_string($search);
    $where .= " AND (c.name LIKE '%$s%' OR c.address LIKE '%$s%'";
    if ($phone_col) $where .= " OR c.$phone_col LIKE '%$s%'";
    if ($has_email) $where .= " OR c.email LIKE '%$s%'";
    $where .= ")";
}

$customers = $conn->query("
    SELECT c.customer_id, c.name, c.address $extra_cols,
           COUNT(DISTINCT o.order_id)  AS order_count,
           IFNULL(SUM(o.total_amount), 0) AS total_spent,
           ua.username, ua.user_id
    FROM CUSTOMER c
    LEFT JOIN `ORDER` o       ON c.customer_id = o.customer_id
    LEFT JOIN USER_ACCOUNT ua ON ua.reference_id = c.customer_id AND ua.role = 'customer'
    $where
    GROUP BY c.customer_id
    ORDER BY c.customer_id DESC
");
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
        <h2><i class="bi bi-people me-2 text-indigo"></i>Customers</h2>
        <p>View and manage all registered customer accounts.</p>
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

<form method="GET" class="mb-4">
    <div class="input-group" style="max-width:420px;">
        <input type="text" name="search" class="form-control"
            placeholder="Search by name, contact, address..."
            value="<?= htmlspecialchars($search) ?>"
            style="border-radius:12px 0 0 12px;border:1px solid #e5e7eb;font-family:'Poppins',sans-serif;font-size:.9rem;">
        <button type="submit" class="btn fw-semibold px-4"
            style="background:linear-gradient(135deg,#4338ca,#6366f1);color:#fff;border-radius:0 12px 12px 0;border:none;font-size:.88rem;">
            <i class="bi bi-search me-1"></i>Search
        </button>
        <?php if (!empty($search)): ?>
            <a href="admin_customers.php" class="btn fw-semibold px-3"
                style="background:#f3f4f6;color:#374151;border-radius:0 8px 8px 0;border:1px solid #e5e7eb;font-size:.88rem;margin-left:4px;">
                <i class="bi bi-x-lg"></i>
            </a>
        <?php endif; ?>
    </div>
</form>

<div class="glass-card overflow-hidden">
    <div class="d-flex justify-content-between align-items-center p-4 pb-0">
        <div class="fw-bold" style="color:#1e1b4b;font-size:.95rem;">
            <i class="bi bi-table me-2 text-indigo"></i>Customer Directory
        </div>
        <div style="font-size:.8rem;color:#9ca3af;">
            <?= $customers ? $customers->num_rows : 0 ?> customer(s)
            <?= !empty($search) ? " matching \"" . htmlspecialchars($search) . "\"" : "" ?>
        </div>
    </div>

    <div class="table-responsive mt-3">
        <table class="table table-hover align-middle mb-0">
            <thead style="background:#f8fafc;">
                <tr style="font-size:.78rem;text-transform:uppercase;letter-spacing:.5px;color:#6b7280;font-weight:700;">
                    <th class="px-4 py-3">ID</th>
                    <th>Customer</th>
                    <?php if ($phone_col): ?><th>Contact</th><?php endif; ?>
                    <?php if ($has_email):  ?><th>Email</th><?php endif; ?>
                    <th>Address</th>
                    <th>Orders</th>
                    <th>Total Spent</th>
                    <th>Username</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$customers || $customers->num_rows === 0): ?>
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <div style="font-size:2.5rem;margin-bottom:10px;">👥</div>
                            <?= !empty($search) ? "No customers match your search." : "No customers registered yet." ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($c = $customers->fetch_assoc()): ?>
                        <tr style="font-size:.87rem;" id="row-<?= $c['customer_id'] ?>">
                            
                            <td class="px-4 py-3 view-row-<?= $c['customer_id'] ?>">
                                <span style="font-weight:800;color:#1e1b4b;">
                                    #<?= str_pad($c['customer_id'], 4, '0', STR_PAD_LEFT) ?>
                                </span>
                            </td>
                            <td class="view-row-<?= $c['customer_id'] ?>">
                                <div class="d-flex align-items-center gap-2">
                                    <div style="width:34px;height:34px;background:linear-gradient(135deg,#6366f1,#a78bfa);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.95rem;font-weight:800;color:#fff;flex-shrink:0;">
                                        <?= strtoupper(substr($c['name'], 0, 1)) ?>
                                    </div>
                                    <div class="fw-semibold" style="color:#1e1b4b;"><?= htmlspecialchars($c['name']) ?></div>
                                </div>
                            </td>
                            <?php if ($phone_col): ?>
                            <td class="view-row-<?= $c['customer_id'] ?>" style="color:#6b7280;">
                                <?= htmlspecialchars($c['contact_no'] ?? '—') ?>
                            </td>
                            <?php endif; ?>
                            <?php if ($has_email): ?>
                            <td class="view-row-<?= $c['customer_id'] ?>" style="color:#6b7280;">
                                <?= htmlspecialchars($c['email'] ?? '—') ?>
                            </td>
                            <?php endif; ?>
                            <td class="view-row-<?= $c['customer_id'] ?>"
                                style="max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:#6b7280;">
                                <?= htmlspecialchars($c['address'] ?? '—') ?>
                            </td>
                            <td class="view-row-<?= $c['customer_id'] ?>">
                                <a href="admin_process_orders.php" style="text-decoration:none;">
                                    <span class="status-badge" style="background:#ede9fe;color:#5b21b6;">
                                        <?= $c['order_count'] ?> order<?= $c['order_count'] != 1 ? 's' : '' ?>
                                    </span>
                                </a>
                            </td>
                            <td class="view-row-<?= $c['customer_id'] ?>" class="fw-bold" style="color:#1e1b4b;">
                                ₱<?= number_format($c['total_spent'], 2) ?>
                            </td>
                            <td class="view-row-<?= $c['customer_id'] ?>">
                                <?php if ($c['username']): ?>
                                    <span style="background:#f0fdf4;color:#166534;border:1px solid #bbf7d0;font-size:.75rem;font-weight:600;padding:3px 10px;border-radius:20px;">
                                        <i class="bi bi-person-check me-1"></i><?= htmlspecialchars($c['username']) ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:#9ca3af;font-size:.8rem;">No account</span>
                                <?php endif; ?>
                            </td>
                            <td class="view-row-<?= $c['customer_id'] ?>">
                                <div class="d-flex gap-2">
                                    <button onclick="showEdit(<?= $c['customer_id'] ?>)"
                                        class="btn btn-sm fw-semibold px-3"
                                        style="background:#ede9fe;color:#5b21b6;border-radius:8px;border:none;font-size:.78rem;">
                                        <i class="bi bi-pencil me-1"></i>Edit
                                    </button>
                                    <button onclick="confirmDelete(<?= $c['customer_id'] ?>, '<?= htmlspecialchars(addslashes($c['name']), ENT_QUOTES) ?>')"
                                        class="btn btn-sm fw-semibold px-3"
                                        style="background:#fee2e2;color:#991b1b;border-radius:8px;border:none;font-size:.78rem;">
                                        <i class="bi bi-trash me-1"></i>Remove
                                    </button>
                                </div>
                            </td>

                            
                            <td colspan="9" class="edit-row-<?= $c['customer_id'] ?> d-none p-3" style="background:#fafbff;">
                                <form method="POST" class="d-flex flex-wrap gap-3 align-items-end">
                                    <input type="hidden" name="edit_customer" value="1">
                                    <input type="hidden" name="customer_id" value="<?= $c['customer_id'] ?>">

                                    <div>
                                        <label class="d-block" style="font-size:.72rem;font-weight:700;text-transform:uppercase;color:#6b7280;letter-spacing:.5px;">Full Name</label>
                                        <input type="text" name="name" class="form-control form-control-sm"
                                            value="<?= htmlspecialchars($c['name']) ?>" required
                                            style="min-width:150px;">
                                    </div>
                                    <?php if ($phone_col): ?>
                                    <div>
                                        <label class="d-block" style="font-size:.72rem;font-weight:700;text-transform:uppercase;color:#6b7280;letter-spacing:.5px;">Contact No.</label>
                                        <input type="text" name="contact_no" class="form-control form-control-sm"
                                            value="<?= htmlspecialchars($c['contact_no'] ?? '') ?>"
                                            style="min-width:130px;">
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($has_email): ?>
                                    <div>
                                        <label class="d-block" style="font-size:.72rem;font-weight:700;text-transform:uppercase;color:#6b7280;letter-spacing:.5px;">Email</label>
                                        <input type="email" name="email" class="form-control form-control-sm"
                                            value="<?= htmlspecialchars($c['email'] ?? '') ?>"
                                            style="min-width:170px;">
                                    </div>
                                    <?php endif; ?>
                                    <div style="flex:1;min-width:180px;">
                                        <label class="d-block" style="font-size:.72rem;font-weight:700;text-transform:uppercase;color:#6b7280;letter-spacing:.5px;">Address</label>
                                        <input type="text" name="address" class="form-control form-control-sm"
                                            value="<?= htmlspecialchars($c['address'] ?? '') ?>">
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-sm fw-bold px-3"
                                            style="background:#4338ca;color:#fff;border-radius:8px;border:none;font-size:.78rem;white-space:nowrap;">
                                            <i class="bi bi-check-lg me-1"></i>Save
                                        </button>
                                        <button type="button" onclick="hideEdit(<?= $c['customer_id'] ?>)"
                                            class="btn btn-sm fw-semibold px-3"
                                            style="background:#f3f4f6;color:#374151;border-radius:8px;border:none;font-size:.78rem;">
                                            Cancel
                                        </button>
                                    </div>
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
    .form-control {
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        font-family: 'Poppins', sans-serif;
        font-size: .88rem;
        padding: .55rem .9rem;
        color: #1f2937;
        transition: border-color .25s, box-shadow .25s;
    }
    .form-control:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99,102,241,.15);
        outline: none;
    }
    .table > :not(caption) > * > * { border-color: #f3f4f6; }
    .table tbody tr:hover { background: #fafbff; }
    @keyframes slideUp {
        from { opacity:0; transform:translateY(20px); }
        to   { opacity:1; transform:translateY(0); }
    }
</style>

<div id="deleteModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:20px;padding:2rem;max-width:420px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,.25);animation:slideUp .3s ease;">
        <div style="font-size:2.5rem;text-align:center;margin-bottom:1rem;">⚠️</div>
        <h5 style="text-align:center;font-weight:800;color:#1e1b4b;margin-bottom:.4rem;">Remove Customer?</h5>
        <p style="text-align:center;color:#6b7280;font-size:.88rem;margin-bottom:1.5rem;">
            You are about to permanently remove <strong id="delName"></strong> and their login account.
            Their order history will remain in the system.
        </p>
        <form method="POST" id="deleteForm">
            <input type="hidden" name="delete_customer" value="1">
            <input type="hidden" name="customer_id" id="delId">
            <div class="d-flex gap-3 justify-content-center">
                <button type="button" onclick="closeDeleteModal()"
                    style="padding:.65rem 1.6rem;border-radius:12px;border:1px solid #e5e7eb;background:#f9fafb;font-family:'Poppins',sans-serif;font-weight:600;font-size:.9rem;color:#374151;cursor:pointer;">
                    Cancel
                </button>
                <button type="submit"
                    style="padding:.65rem 1.6rem;border-radius:12px;border:none;background:linear-gradient(135deg,#dc2626,#ef4444);color:#fff;font-family:'Poppins',sans-serif;font-weight:700;font-size:.9rem;cursor:pointer;">
                    <i class="bi bi-trash me-1"></i>Yes, Remove
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function showEdit(id) {
        document.querySelectorAll('.view-row-' + id).forEach(el => el.classList.add('d-none'));
        document.querySelectorAll('.edit-row-' + id).forEach(el => {
            el.classList.remove('d-none');
            el.style.display = 'table-cell';
        });
    }
    function hideEdit(id) {
        document.querySelectorAll('.view-row-' + id).forEach(el => el.classList.remove('d-none'));
        document.querySelectorAll('.edit-row-' + id).forEach(el => el.classList.add('d-none'));
    }
    function confirmDelete(id, name) {
        document.getElementById('delId').value   = id;
        document.getElementById('delName').textContent = name;
        const modal = document.getElementById('deleteModal');
        modal.style.display = 'flex';
    }
    function closeDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
    }
    // Close on backdrop click
    document.getElementById('deleteModal').addEventListener('click', function(e) {
        if (e.target === this) closeDeleteModal();
    });
</script>

        </div>
    </div>
</div>
</body>
</html>

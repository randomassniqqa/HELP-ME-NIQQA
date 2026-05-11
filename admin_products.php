<?php
require 'db.php';
include 'sidebar.php';

if ($role != 'admin') {
    header("Location: index.php");
    exit();
}

$success = "";
$error   = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $name     = trim($_POST['name']);
    $category = trim($_POST['category']);
    $price    = (float) $_POST['price'];
    $stock    = (int)   $_POST['stock'];
    $admin_id = $_SESSION['reference_id'];

    if (empty($name) || empty($category) || $price <= 0 || $stock < 0) {
        $error = "Please fill in all fields with valid values.";
    } else {
        $conn->begin_transaction();
        try {
            $stmt1 = $conn->prepare("INSERT INTO PRODUCT (name, category, price, admin_id) VALUES (?, ?, ?, ?)");
            $stmt1->bind_param("ssdi", $name, $category, $price, $admin_id);
            $stmt1->execute();
            $new_product_id = $conn->insert_id;
            $stmt1->close();

            $stmt2 = $conn->prepare("INSERT INTO INVENTORY (product_id, quantity) VALUES (?, ?)");
            $stmt2->bind_param("ii", $new_product_id, $stock);
            $stmt2->execute();
            $stmt2->close();

            $conn->commit();
            $success = "Product \"" . htmlspecialchars($name) . "\" added successfully!";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Error adding product: " . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit') {
    $product_id = (int) $_POST['product_id'];
    $name       = trim($_POST['name']);
    $category   = trim($_POST['category']);
    $price      = (float) $_POST['price'];
    $stock      = (int) $_POST['stock'];

    if (empty($name) || empty($category) || $price <= 0 || $stock < 0) {
        $error = "Please fill in all fields with valid values.";
    } else {
        $conn->begin_transaction();
        try {
            $stmt_p = $conn->prepare("UPDATE PRODUCT SET name = ?, category = ?, price = ? WHERE product_id = ?");
            $stmt_p->bind_param("ssdi", $name, $category, $price, $product_id);
            $stmt_p->execute();
            $stmt_p->close();

            $stmt_i = $conn->prepare("UPDATE INVENTORY SET quantity = ? WHERE product_id = ?");
            $stmt_i->bind_param("ii", $stock, $product_id);
            $stmt_i->execute();
            $stmt_i->close();

            $conn->commit();
            $success = "Product #" . str_pad($product_id, 4, '0', STR_PAD_LEFT) . " updated successfully!";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to update product: " . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete') {
    $product_id = (int) $_POST['product_id'];
    $conn->begin_transaction();
    try {
        $conn->query("DELETE FROM INVENTORY WHERE product_id = $product_id");
        $stmt_del = $conn->prepare("DELETE FROM PRODUCT WHERE product_id = ?");
        $stmt_del->bind_param("i", $product_id);
        $stmt_del->execute();
        $stmt_del->close();
        $conn->commit();
        $success = "Product #" . str_pad($product_id, 4, '0', STR_PAD_LEFT) . " deleted.";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Failed to delete product: " . $e->getMessage();
    }
}

$products = $conn->query("
    SELECT p.product_id, p.name, p.category, p.price, i.quantity AS stock
    FROM PRODUCT p
    JOIN INVENTORY i ON p.product_id = i.product_id
    ORDER BY p.product_id DESC
");
?>

<div class="page-header d-flex justify-content-between align-items-start">
    <div>
        <h2><i class="bi bi-box-seam me-2 text-indigo"></i>Inventory Management</h2>
        <p>Manage your product catalog and monitor stock levels.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert d-flex align-items-center gap-2 mb-4 fw-semibold"
        style="background:#dcfce7;border:1px solid #86efac;border-radius:14px;color:#166534;padding:14px 18px;">
        <i class="bi bi-check-circle-fill fs-5"></i>
        <span><?= $success ?></span>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert d-flex align-items-center gap-2 mb-4"
        style="background:#fee2e2;border:1px solid #fca5a5;border-radius:14px;color:#991b1b;padding:14px 18px;">
        <i class="bi bi-exclamation-circle-fill fs-5"></i>
        <span><?= $error ?></span>
    </div>
<?php endif; ?>

<div class="glass-card p-4 mb-4" style="border-left:4px solid #6366f1;">
    <div class="fw-bold mb-3" style="color:#1e1b4b;font-size:0.95rem;">
        <i class="bi bi-plus-circle me-2 text-indigo"></i>Add New Product
        <span style="font-size:0.75rem;font-weight:400;color:#6b7280;margin-left:8px;">
            (Uses a transaction — product + inventory inserted atomically)
        </span>
    </div>
    <form method="POST" class="row g-3 align-items-end">
        <input type="hidden" name="action" value="add">
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Product Name</label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Choco Mallows" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Category</label>
            <input type="text" name="category" class="form-control" placeholder="e.g. Snacks" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Price (₱)</label>
            <input type="number" step="0.01" min="0.01" name="price" class="form-control" placeholder="0.00" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Stock Qty</label>
            <input type="number" min="0" name="stock" class="form-control" placeholder="0" required>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn w-100 fw-bold py-2"
                style="background:linear-gradient(135deg,#4338ca,#6366f1);color:#fff;border-radius:12px;border:none;">
                <i class="bi bi-plus-lg me-1"></i>Add Product
            </button>
        </div>
    </form>
</div>

<div class="glass-card overflow-hidden">
    <div class="d-flex justify-content-between align-items-center p-4 pb-0">
        <div class="fw-bold" style="color:#1e1b4b;font-size:0.95rem;">
            <i class="bi bi-table me-2 text-indigo"></i>Product Catalog
        </div>
        <div style="font-size:0.8rem;color:#9ca3af;">
            <?= $products->num_rows ?> product(s)
        </div>
    </div>
    <div class="table-responsive mt-3">
        <table class="table table-hover align-middle mb-0">
            <thead style="background:#f8fafc;">
                <tr style="font-size:0.78rem;text-transform:uppercase;letter-spacing:0.5px;color:#6b7280;font-weight:700;">
                    <th class="px-4 py-3">ID</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($products->num_rows === 0): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <div style="font-size:2.5rem;margin-bottom:10px;">📭</div>
                            No products found. Add your first product above.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($row = $products->fetch_assoc()): ?>
                        
                        <tr style="font-size:0.88rem;" id="prow-<?= $row['product_id'] ?>">
                            <td class="px-4 py-3 view-p-<?= $row['product_id'] ?>">
                                <span style="font-size:0.75rem;font-weight:700;color:#9ca3af;background:#f3f4f6;padding:3px 8px;border-radius:6px;">
                                    #<?= str_pad($row['product_id'], 4, '0', STR_PAD_LEFT) ?>
                                </span>
                            </td>
                            <td class="fw-semibold text-dark view-p-<?= $row['product_id'] ?>"><?= htmlspecialchars($row['name']) ?></td>
                            <td class="view-p-<?= $row['product_id'] ?>">
                                <span style="background:#ede9fe;color:#5b21b6;font-size:0.72rem;font-weight:700;padding:4px 10px;border-radius:20px;text-transform:uppercase;letter-spacing:0.3px;">
                                    <?= htmlspecialchars($row['category']) ?>
                                </span>
                            </td>
                            <td class="fw-semibold view-p-<?= $row['product_id'] ?>" style="color:#1e1b4b;">₱<?= number_format($row['price'], 2) ?></td>
                            <td class="fw-bold view-p-<?= $row['product_id'] ?> <?= ($row['stock'] <= 10) ? 'text-danger' : 'text-success' ?>">
                                <?= number_format($row['stock']) ?>
                            </td>
                            <td class="view-p-<?= $row['product_id'] ?>">
                                <?php if ($row['stock'] == 0): ?>
                                    <span class="status-badge" style="background:#fee2e2;color:#991b1b;">Out of Stock</span>
                                <?php elseif ($row['stock'] <= 10): ?>
                                    <span class="status-badge" style="background:#fef3c7;color:#92400e;">Low Stock</span>
                                <?php else: ?>
                                    <span class="status-badge" style="background:#dcfce7;color:#166534;">In Stock</span>
                                <?php endif; ?>
                            </td>
                            <td class="view-p-<?= $row['product_id'] ?>">
                                <div class="d-flex gap-2">
                                    <button onclick="showEditProduct(<?= $row['product_id'] ?>)"
                                        class="btn btn-sm fw-semibold px-3"
                                        style="background:#ede9fe;color:#5b21b6;border-radius:8px;border:none;font-size:.78rem;">
                                        <i class="bi bi-pencil me-1"></i>Edit
                                    </button>
                                    <button onclick="confirmDeleteProduct(<?= $row['product_id'] ?>, '<?= htmlspecialchars(addslashes($row['name']), ENT_QUOTES) ?>')"
                                        class="btn btn-sm fw-semibold px-3"
                                        style="background:#fee2e2;color:#991b1b;border-radius:8px;border:none;font-size:.78rem;">
                                        <i class="bi bi-trash me-1"></i>Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                        
                        <tr class="edit-p-<?= $row['product_id'] ?> d-none" style="background:#f8f9ff;">
                            <td colspan="7" class="p-3">
                                <form method="POST" class="d-flex flex-wrap gap-3 align-items-end">
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="product_id" value="<?= $row['product_id'] ?>">
                                    <div>
                                        <label class="d-block" style="font-size:.72rem;font-weight:700;text-transform:uppercase;color:#6b7280;letter-spacing:.5px;">Name</label>
                                        <input type="text" name="name" class="form-control form-control-sm"
                                            value="<?= htmlspecialchars($row['name']) ?>" required style="min-width:160px;">
                                    </div>
                                    <div>
                                        <label class="d-block" style="font-size:.72rem;font-weight:700;text-transform:uppercase;color:#6b7280;letter-spacing:.5px;">Category</label>
                                        <input type="text" name="category" class="form-control form-control-sm"
                                            value="<?= htmlspecialchars($row['category']) ?>" required style="min-width:120px;">
                                    </div>
                                    <div>
                                        <label class="d-block" style="font-size:.72rem;font-weight:700;text-transform:uppercase;color:#6b7280;letter-spacing:.5px;">Price (₱)</label>
                                        <input type="number" step="0.01" min="0.01" name="price" class="form-control form-control-sm"
                                            value="<?= $row['price'] ?>" required style="min-width:100px;">
                                    </div>
                                    <div>
                                        <label class="d-block" style="font-size:.72rem;font-weight:700;text-transform:uppercase;color:#6b7280;letter-spacing:.5px;">Stock Qty</label>
                                        <input type="number" min="0" name="stock" class="form-control form-control-sm"
                                            value="<?= $row['stock'] ?>" required style="min-width:90px;">
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-sm fw-bold px-3"
                                            style="background:#4338ca;color:#fff;border-radius:8px;border:none;font-size:.78rem;white-space:nowrap;">
                                            <i class="bi bi-check-lg me-1"></i>Save
                                        </button>
                                        <button type="button" onclick="hideEditProduct(<?= $row['product_id'] ?>)"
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
    .form-control, .form-select {
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        font-family: 'Poppins', sans-serif;
        font-size: 0.88rem;
        padding: 0.6rem 1rem;
        color: #1f2937;
        transition: border-color 0.25s, box-shadow 0.25s;
    }
    .form-control:focus, .form-select:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
        outline: none;
    }
    .table > :not(caption) > * > * { border-color: #f3f4f6; }
    .table tbody tr:hover { background: #fafbff; }
</style>

<div id="delProductModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:20px;padding:2rem;max-width:420px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,.25);">
        <div style="font-size:2.5rem;text-align:center;margin-bottom:1rem;">🗑️</div>
        <h5 style="text-align:center;font-weight:800;color:#1e1b4b;margin-bottom:.4rem;">Delete Product?</h5>
        <p style="text-align:center;color:#6b7280;font-size:.88rem;margin-bottom:1.5rem;">
            <strong id="delProductName"></strong> will be permanently removed along with its inventory record.
        </p>
        <form method="POST" id="delProductForm">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="product_id" id="delProductId">
            <div class="d-flex gap-3 justify-content-center">
                <button type="button" onclick="document.getElementById('delProductModal').style.display='none'"
                    style="padding:.65rem 1.6rem;border-radius:12px;border:1px solid #e5e7eb;background:#f9fafb;font-family:'Poppins',sans-serif;font-weight:600;font-size:.9rem;color:#374151;cursor:pointer;">
                    Cancel
                </button>
                <button type="submit"
                    style="padding:.65rem 1.6rem;border-radius:12px;border:none;background:linear-gradient(135deg,#dc2626,#ef4444);color:#fff;font-family:'Poppins',sans-serif;font-weight:700;font-size:.9rem;cursor:pointer;">
                    <i class="bi bi-trash me-1"></i>Yes, Delete
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function showEditProduct(id) {
        document.querySelectorAll('.view-p-' + id).forEach(el => el.classList.add('d-none'));
        document.querySelectorAll('.edit-p-' + id).forEach(el => el.classList.remove('d-none'));
    }
    function hideEditProduct(id) {
        document.querySelectorAll('.view-p-' + id).forEach(el => el.classList.remove('d-none'));
        document.querySelectorAll('.edit-p-' + id).forEach(el => el.classList.add('d-none'));
    }
    function confirmDeleteProduct(id, name) {
        document.getElementById('delProductId').value = id;
        document.getElementById('delProductName').textContent = name;
        document.getElementById('delProductModal').style.display = 'flex';
    }
    document.getElementById('delProductModal').addEventListener('click', function(e) {
        if (e.target === this) this.style.display = 'none';
    });
</script>

        </div>
    </div>
</div>
</body>
</html>

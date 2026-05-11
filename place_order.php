<?php
require 'db.php';
include 'sidebar.php';

if ($role != 'customer') {
    header("Location: index.php");
    exit();
}

$cust_id = $_SESSION['reference_id'];
$success = "";
$error   = "";

$pay_methods = $conn->query("SELECT payment_method_id, method_name FROM PAYMENT_METHOD ORDER BY payment_method_id");
$pm_list = [];
while ($pm = $pay_methods->fetch_assoc()) $pm_list[] = $pm;

$prod_res = $conn->query(
    "SELECT p.product_id, p.name, p.price, i.quantity AS stock
     FROM PRODUCT p
     JOIN INVENTORY i ON p.product_id = i.product_id
     WHERE i.quantity > 0
     ORDER BY p.name ASC"
);
$prod_list = [];
while ($p = $prod_res->fetch_assoc()) $prod_list[] = $p;
$prod_json = json_encode($prod_list); 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_ids = $_POST['product_id']   ?? [];
    $quantities  = $_POST['quantity']     ?? [];
    $address     = trim($_POST['delivery_address'] ?? '');
    $pm_id       = (int) ($_POST['payment_method_id'] ?? 0);
    $promo_code  = strtoupper(trim($_POST['promo_code'] ?? ''));
    $source      = 'Direct';

    
    if (empty($product_ids) || $pm_id <= 0 || empty($address)) {
        $error = "Please add at least one product, select a payment method, and enter a delivery address.";
    } else {
        
        $items = [];
        foreach ($product_ids as $i => $pid) {
            $pid = (int) $pid;
            $qty = (int) ($quantities[$i] ?? 0);
            if ($pid > 0 && $qty > 0) {
                $items[] = ['product_id' => $pid, 'qty' => $qty];
            }
        }
        if (empty($items)) {
            $error = "All items have invalid quantities. Please check your cart.";
        }
    }

    if (empty($error)) {
        
        $promo_discount = 0;
        $promo_id = null;
        if (!empty($promo_code)) {
            $stmt_p = $conn->prepare("SELECT promo_code_id, discount_amount FROM PROMOTION WHERE code_name = ? LIMIT 1");
            if ($stmt_p) {
                $stmt_p->bind_param("s", $promo_code);
                $stmt_p->execute();
                $prow = $stmt_p->get_result()->fetch_assoc();
                if ($prow) {
                    $promo_discount = (float) $prow['discount_amount'];
                    $promo_id       = (int)   $prow['promo_code_id'];
                } else {
                    $error = "Promo code \"$promo_code\" is invalid.";
                }
                $stmt_p->close();
            }
        }
    }

    if (empty($error)) {
        
        $stmt_addr = $conn->prepare("UPDATE CUSTOMER SET address = ? WHERE customer_id = ?");
        $stmt_addr->bind_param("si", $address, $cust_id);
        $stmt_addr->execute();
        $stmt_addr->close();

        
        $pm_name = 'Cash on Delivery';
        $pmr = $conn->query("SELECT method_name FROM PAYMENT_METHOD WHERE payment_method_id = $pm_id LIMIT 1");
        if ($pmr && $pmrow = $pmr->fetch_assoc()) $pm_name = $pmrow['method_name'];
        $pm_esc = $conn->real_escape_string($pm_name);

        
        $subtotal = 0;
        foreach ($items as &$item) {
            $pr = $conn->query("SELECT price FROM PRODUCT WHERE product_id = {$item['product_id']} LIMIT 1");
            $item['price'] = $pr ? (float)$pr->fetch_assoc()['price'] : 0;
            $subtotal += $item['price'] * $item['qty'];
        }
        unset($item);

        $total = $promo_discount > 0 ? $subtotal * (1 - $promo_discount / 100) : $subtotal;

        
        $conn->begin_transaction();
        try {
            
            $stmt_ord = $conn->prepare(
                "INSERT INTO `ORDER` (customer_id, source, payment_method_id, order_date, total_amount, status)
                 VALUES (?, ?, ?, NOW(), ?, 'Pending')"
            );
            $stmt_ord->bind_param("isid", $cust_id, $source, $pm_id, $total);
            $stmt_ord->execute();
            $new_order_id = (int) $conn->insert_id;
            $stmt_ord->close();

            
            $conn->query("INSERT INTO PAYMENT (order_id, amount, payment_method) VALUES ($new_order_id, $total, '$pm_esc')");

            
            $stmt_item = $conn->prepare(
                "INSERT INTO ORDER_ITEM (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)"
            );
            foreach ($items as $item) {
                $stmt_item->bind_param("iiid", $new_order_id, $item['product_id'], $item['qty'], $item['price']);
                $stmt_item->execute();
            }
            $stmt_item->close();

            
            $stmt_total = $conn->prepare("UPDATE `ORDER` SET total_amount = ?, promo_code_id = ? WHERE order_id = ?");
            $stmt_total->bind_param("dii", $total, $promo_id, $new_order_id);
            $stmt_total->execute();
            $stmt_total->close();

            
            $conn->query("UPDATE PAYMENT SET amount = $total WHERE order_id = $new_order_id");

            $conn->commit();

            $discount_note = $promo_discount > 0 ? " ({$promo_discount}% discount applied)" : "";
            $success = "Order #ORD-" . str_pad($new_order_id, 4, '0', STR_PAD_LEFT)
                . " placed! " . count($items) . " item(s) — Total: ₱" . number_format($total, 2) . $discount_note;

            
            $ord_label  = "#ORD-" . str_pad($new_order_id, 4, '0', STR_PAD_LEFT);
            $cname_res  = $conn->query("SELECT name FROM CUSTOMER WHERE customer_id = $cust_id LIMIT 1");
            $cname      = $cname_res ? ($cname_res->fetch_assoc()['name'] ?? 'A customer') : 'A customer';
            $notif_msg  = "🛒 New order $ord_label placed by $cname — ₱" . number_format($total, 2) . " (" . count($items) . " item(s)).";
            $msg_esc    = $conn->real_escape_string($notif_msg);
            $conn->query("INSERT INTO NOTIFICATION (product_id, message, recipient_type) VALUES (NULL, '$msg_esc', 'admin')");

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to place order: " . $e->getMessage();
        }
    }
}
?>

<div class="page-header d-flex justify-content-between align-items-start">
    <div>
        <h2><i class="bi bi-cart3 me-2 text-indigo"></i>Place an Order</h2>
        <p>Add multiple products to your cart and submit in one go.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert d-flex align-items-center gap-2 mb-4 fw-semibold"
        style="background:#dcfce7;border:1px solid #86efac;border-radius:14px;color:#166534;padding:14px 18px;">
        <i class="bi bi-check-circle-fill fs-5"></i>
        <span><?= htmlspecialchars($success) ?></span>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert d-flex align-items-center gap-2 mb-4"
        style="background:#fee2e2;border:1px solid #fca5a5;border-radius:14px;color:#991b1b;padding:14px 18px;">
        <i class="bi bi-exclamation-circle-fill fs-5"></i>
        <span><?= htmlspecialchars($error) ?></span>
    </div>
<?php endif; ?>

<?php if (empty($prod_list)): ?>
    <div class="glass-card text-center py-5">
        <div style="font-size:3rem;margin-bottom:1rem;">📭</div>
        <h5 class="fw-bold" style="color:#1e1b4b;">No products available</h5>
        <p class="text-muted">All products are currently out of stock.</p>
    </div>
<?php else: ?>

<form method="POST" id="orderForm">
    <div class="row g-4">

        
        <div class="col-lg-8">
            <div class="glass-card p-4">
                <div class="fw-bold mb-3" style="color:#1e1b4b;font-size:.95rem;">
                    <i class="bi bi-bag me-2 text-indigo"></i>Your Cart
                </div>

                
                <div id="cart-rows"></div>

                <button type="button" onclick="addRow()"
                    class="btn fw-semibold mt-3 px-4"
                    style="background:linear-gradient(135deg,#ede9fe,#ddd6fe);color:#5b21b6;border-radius:12px;border:none;font-size:.88rem;">
                    <i class="bi bi-plus-circle me-1"></i>Add Product
                </button>

                
                <div id="cart-summary" class="mt-4 p-3 rounded-3" style="background:#f8f9ff;display:none;">
                    <div class="d-flex justify-content-between fw-semibold" style="font-size:.9rem;color:#6b7280;">
                        <span>Subtotal</span><span id="subtotalDisplay">₱0.00</span>
                    </div>
                    <div class="d-flex justify-content-between fw-semibold mt-1" id="discountRow" style="font-size:.9rem;color:#22c55e;display:none!important;">
                        <span>Promo Discount</span><span id="discountDisplay">−₱0.00</span>
                    </div>
                    <hr style="border-color:#e5e7eb;margin:.8rem 0;">
                    <div class="d-flex justify-content-between fw-bold" style="font-size:1.05rem;color:#1e1b4b;">
                        <span>Total</span><span id="totalDisplay">₱0.00</span>
                    </div>
                </div>
            </div>
        </div>

        
        <div class="col-lg-4">
            <div class="glass-card p-4 d-flex flex-column gap-3">
                <div class="fw-bold" style="color:#1e1b4b;font-size:.95rem;">
                    <i class="bi bi-info-circle me-2 text-indigo"></i>Order Details
                </div>

                <div>
                    <label class="form-label-sm">Delivery Address</label>
                    <input type="text" name="delivery_address" class="form-control"
                        placeholder="Enter your full delivery address" required>
                </div>

                <div>
                    <label class="form-label-sm">Payment Method</label>
                    <select name="payment_method_id" class="form-control" required>
                        <option value="">— Select —</option>
                        <?php foreach ($pm_list as $pm): ?>
                            <option value="<?= $pm['payment_method_id'] ?>"><?= htmlspecialchars($pm['method_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label-sm">Promo Code <span style="color:#9ca3af;">(optional)</span></label>
                    <div class="d-flex gap-2">
                        <input type="text" name="promo_code" id="promoInput" class="form-control"
                            placeholder="e.g. SAVE10" style="text-transform:uppercase;">
                        <button type="button" onclick="applyPromo()"
                            class="btn fw-semibold px-3"
                            style="background:#ede9fe;color:#5b21b6;border-radius:10px;border:none;font-size:.85rem;white-space:nowrap;">
                            Apply
                        </button>
                    </div>
                    <div id="promoMsg" style="font-size:.78rem;margin-top:4px;"></div>
                </div>

                <button type="submit"
                    style="background:linear-gradient(135deg,#4338ca,#6366f1);color:#fff;border:none;border-radius:14px;
                        padding:14px;font-family:'Poppins',sans-serif;font-weight:700;font-size:.95rem;cursor:pointer;
                        box-shadow:0 4px 16px rgba(99,102,241,.35);transition:transform .2s,box-shadow .2s;"
                    onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 8px 24px rgba(99,102,241,.45)'"
                    onmouseout="this.style.transform='';this.style.boxShadow='0 4px 16px rgba(99,102,241,.35)'">
                    <i class="bi bi-send-fill me-2"></i>Place Order
                </button>
            </div>
        </div>

    </div>
</form>

<?php endif; ?>

<style>
    .form-label-sm {
        display: block;
        font-size: .72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .5px;
        color: #6b7280;
        margin-bottom: 5px;
    }
    .form-control, .form-select {
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        font-family: 'Poppins', sans-serif;
        font-size: .88rem;
        padding: .55rem .9rem;
        color: #1f2937;
        transition: border-color .25s, box-shadow .25s;
        width: 100%;
    }
    .form-control:focus, .form-select:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99,102,241,.15);
        outline: none;
    }
    .cart-row {
        display: flex;
        gap: 10px;
        align-items: center;
        padding: 10px 12px;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        margin-bottom: 10px;
        background: #fff;
        animation: fadeInRow .25s ease;
    }
    @keyframes fadeInRow { from{opacity:0;transform:translateY(6px)} to{opacity:1;transform:none} }
    .cart-row select { flex: 2; min-width: 0; }
    .cart-row input[type=number] { flex: 1; min-width: 70px; max-width: 90px; }
    .cart-row .row-price { flex-shrink:0; font-weight:700; color:#1e1b4b; font-size:.9rem; min-width:80px; text-align:right; }
    .remove-btn {
        background: #fee2e2; color: #991b1b; border: none; border-radius: 8px;
        width: 32px; height: 32px; display:flex;align-items:center;justify-content:center;
        cursor:pointer; flex-shrink:0; font-size:.9rem; transition:background .2s;
    }
    .remove-btn:hover { background:#fca5a5; }
    .stock-badge {
        font-size:.68rem;font-weight:700;padding:1px 8px;border-radius:20px;white-space:nowrap;
    }
</style>

<script>
const products = <?= $prod_json ?>;
const prodMap  = {};
products.forEach(p => prodMap[p.product_id] = p);

let promoDiscount = 0; // percent

function addRow() {
    const wrap = document.getElementById('cart-rows');
    const idx  = Date.now();

    const options = products.map(p => {
        const stockLabel = p.stock <= 10
            ? `<span class="stock-badge" style="background:#fef3c7;color:#92400e;">⚠ ${p.stock} left</span>`
            : `<span class="stock-badge" style="background:#dcfce7;color:#166534;">${p.stock} in stock</span>`;
        return `<option value="${p.product_id}" data-price="${p.price}" data-stock="${p.stock}">
                    ${p.name} — ₱${parseFloat(p.price).toLocaleString('en-PH',{minimumFractionDigits:2})}
                </option>`;
    }).join('');

    const row = document.createElement('div');
    row.className = 'cart-row';
    row.id = `row-${idx}`;
    row.innerHTML = `
        <select name="product_id[]" onchange="onProductChange(this, ${idx})" class="form-control" required>
            <option value="">— Select product —</option>
            ${options}
        </select>
        <input type="number" name="quantity[]" id="qty-${idx}" min="1" max="9999"
            value="1" class="form-control" onchange="recalc()" required>
        <div class="row-price" id="price-${idx}">₱0.00</div>
        <button type="button" class="remove-btn" onclick="removeRow('row-${idx}')">
            <i class="bi bi-x"></i>
        </button>
    `;
    wrap.appendChild(row);
    recalc();
}

function onProductChange(sel, idx) {
    const pid   = sel.value;
    const prod  = prodMap[pid];
    const qtyEl = document.getElementById(`qty-${idx}`);
    if (prod) {
        qtyEl.max = prod.stock;
        if (parseInt(qtyEl.value) > prod.stock) qtyEl.value = prod.stock;
    }
    recalc();
}

function removeRow(id) {
    const el = document.getElementById(id);
    if (el) { el.remove(); recalc(); }
    if (document.getElementById('cart-rows').children.length === 0) {
        document.getElementById('cart-summary').style.display = 'none';
    }
}

function recalc() {
    let subtotal = 0;
    document.querySelectorAll('.cart-row').forEach(row => {
        const sel = row.querySelector('select[name="product_id[]"]');
        const qty = row.querySelector('input[name="quantity[]"]');
        const priceEl = row.querySelector('.row-price');
        if (!sel || !qty) return;
        const prod = prodMap[sel.value];
        if (prod) {
            const lineTotal = parseFloat(prod.price) * parseInt(qty.value || 0);
            priceEl.textContent = '₱' + lineTotal.toLocaleString('en-PH',{minimumFractionDigits:2});
            subtotal += lineTotal;
        } else {
            priceEl.textContent = '₱0.00';
        }
    });

    const discount  = subtotal * (promoDiscount / 100);
    const total     = subtotal - discount;
    const fmt = n => '₱' + n.toLocaleString('en-PH',{minimumFractionDigits:2});

    document.getElementById('subtotalDisplay').textContent = fmt(subtotal);
    document.getElementById('discountDisplay').textContent = '−' + fmt(discount);
    document.getElementById('totalDisplay').textContent    = fmt(total);

    const discRow = document.getElementById('discountRow');
    discRow.style.display = promoDiscount > 0 ? 'flex' : 'none';

    const summary = document.getElementById('cart-summary');
    summary.style.display = document.getElementById('cart-rows').children.length > 0 ? 'block' : 'none';
}

function applyPromo() {
    const code = document.getElementById('promoInput').value.trim().toUpperCase();
    const msg  = document.getElementById('promoMsg');
    if (!code) { msg.textContent = ''; return; }

    fetch(`check_promo.php?code=${encodeURIComponent(code)}`)
        .then(r => r.json())
        .then(data => {
            if (data.valid) {
                promoDiscount = parseFloat(data.discount);
                msg.innerHTML = `<span style="color:#166534;font-weight:600;">✅ Promo applied — ${promoDiscount}% off!</span>`;
                recalc();
            } else {
                promoDiscount = 0;
                msg.innerHTML = `<span style="color:#991b1b;">❌ Invalid promo code.</span>`;
                recalc();
            }
        })
        .catch(() => {
            promoDiscount = 0;
            msg.innerHTML = `<span style="color:#991b1b;">Could not validate promo code.</span>`;
        });
}

// Start with one row
addRow();
</script>

        </div>
    </div>
</div>
</body>
</html>
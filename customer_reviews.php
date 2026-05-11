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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_item_id = (int) $_POST['order_item_id'];
    $product_id    = (int) $_POST['product_id'];
    $rating        = (int) $_POST['rating'];
    $comment       = trim($_POST['comment']);

    if ($order_item_id <= 0 || $product_id <= 0 || $rating < 1 || $rating > 5 || empty($comment)) {
        $error = "Please fill in all fields correctly.";
    } else {
        
        $chk = $conn->prepare("SELECT review_id FROM REVIEW WHERE order_item_id = ?");
        $chk->bind_param("i", $order_item_id);
        $chk->execute();
        $chk->store_result();

        if ($chk->num_rows > 0) {
            $error = "You have already reviewed this item.";
        } else {
            
            $stmt = $conn->prepare(
                "INSERT INTO REVIEW (customer_id, product_id, order_item_id, rating, comment) VALUES (?, ?, ?, ?, ?)"
            );
            if (!$stmt) {
                $error = "Database error: " . $conn->error;
            } elseif ($stmt->bind_param("iiiis", $cust_id, $product_id, $order_item_id, $rating, $comment) && $stmt->execute()) {
                $success = "Your review has been submitted. Thank you! 🎉";
                $stmt->close();
            } else {
                $error = "Failed to submit review: " . ($stmt ? $stmt->error : $conn->error);
            }
        }
        $chk->close();
    }
}

$products_ordered = $conn->query("
    SELECT oi.order_item_id, p.product_id, p.name, p.category
    FROM ORDER_ITEM oi
    JOIN `ORDER` o  ON oi.order_id  = o.order_id
    JOIN PRODUCT p  ON oi.product_id = p.product_id
    WHERE o.customer_id = $cust_id
      AND oi.order_item_id NOT IN (
          SELECT order_item_id FROM REVIEW WHERE order_item_id IS NOT NULL
      )
    ORDER BY p.name
");

$col_check = $conn->query("SHOW COLUMNS FROM REVIEW LIKE 'review_date'");
$has_date  = $col_check && $col_check->num_rows > 0;

$date_select = $has_date ? ", r.review_date" : ", NULL AS review_date";

$reviews = $conn->query("
    SELECT r.review_id, r.rating, r.comment $date_select,
           p.name AS product_name, p.category
    FROM REVIEW r
    JOIN PRODUCT p ON r.product_id = p.product_id
    WHERE r.customer_id = $cust_id
    ORDER BY r.review_id DESC
");
?>

<div class="page-header">
    <h2><i class="bi bi-star me-2 text-indigo"></i>My Reviews</h2>
    <p>Share your experience with products you've ordered.</p>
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

<div class="row g-4">
    
    <div class="col-lg-5">
        <div class="glass-card p-4" style="border-top:4px solid #f59e0b;">
            <div class="fw-bold mb-3" style="color:#1e1b4b;font-size:0.95rem;">
                <i class="bi bi-pencil-square me-2" style="color:#f59e0b;"></i>Write a Review
            </div>

            <?php $has_products = $products_ordered && $products_ordered->num_rows > 0; ?>

            <?php if (!$has_products): ?>
                <div class="text-center py-4 text-muted">
                    <div style="font-size:2.5rem;margin-bottom:10px;">📦</div>
                    <div class="fw-semibold mb-1" style="color:#1e1b4b;">No orders yet</div>
                    <div style="font-size:0.82rem;">Place an order first to leave a review.</div>
                    <a href="place_order.php" class="btn mt-3 fw-bold px-4"
                        style="background:#fef3c7;color:#92400e;border-radius:12px;border:none;font-size:0.85rem;">
                        <i class="bi bi-plus-circle me-1"></i>Place Order
                    </a>
                </div>
            <?php else: ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Product (Select Item to Review)</label>
                        <select name="product_id" id="productSelect" class="form-select" required onchange="syncOrderItem(this)">
                            <option value="" disabled selected>Choose a product...</option>
                            <?php while ($p = $products_ordered->fetch_assoc()): ?>
                                <option value="<?= $p['product_id'] ?>" data-oiid="<?= $p['order_item_id'] ?>">
                                    <?= htmlspecialchars($p['name']) ?> (<?= htmlspecialchars($p['category']) ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        
                        <input type="hidden" name="order_item_id" id="orderItemId" value="">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Your Rating</label>
                        <div class="d-flex gap-2" id="starRating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <label class="star-btn" data-val="<?= $i ?>">
                                    <input type="radio" name="rating" value="<?= $i ?>" style="display:none;" required>
                                    <i class="bi bi-star" style="font-size:2rem;color:#d1d5db;cursor:pointer;transition:color 0.15s;"></i>
                                </label>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Comment</label>
                        <textarea name="comment" class="form-control" rows="4"
                            placeholder="Share your experience with this product..." required></textarea>
                    </div>

                    <button type="submit" class="btn w-100 fw-bold py-2"
                        style="background:linear-gradient(135deg,#d97706,#f59e0b);color:#fff;border-radius:12px;border:none;">
                        <i class="bi bi-send me-2"></i>Submit Review
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    
    <div class="col-lg-7">
        <div class="fw-bold mb-3" style="color:#1e1b4b;font-size:0.95rem;">
            <i class="bi bi-chat-left-text me-2 text-indigo"></i>Your Past Reviews
        </div>

        <?php if (!$reviews || $reviews->num_rows === 0): ?>
            <div class="glass-card p-5 text-center text-muted">
                <div style="font-size:2.5rem;margin-bottom:10px;">⭐</div>
                <div class="fw-bold mb-1" style="color:#1e1b4b;">No reviews yet</div>
                <div style="font-size:0.85rem;">Your submitted reviews will appear here.</div>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php while ($r = $reviews->fetch_assoc()): ?>
                    <div class="glass-card p-4">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div>
                                <div class="fw-bold" style="color:#1e1b4b;"><?= htmlspecialchars($r['product_name']) ?></div>
                                <div style="font-size:0.75rem;color:#9ca3af;"><?= htmlspecialchars($r['category']) ?></div>
                            </div>
                            <?php if ($r['review_date']): ?>
                                <div style="font-size:0.78rem;color:#9ca3af;">
                                    <i class="bi bi-calendar3 me-1"></i><?= date('M d, Y', strtotime($r['review_date'])) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="my-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi <?= $i <= $r['rating'] ? 'bi-star-fill' : 'bi-star' ?>"
                                    style="color:<?= $i <= $r['rating'] ? '#f59e0b' : '#e5e7eb' ?>;font-size:1rem;"></i>
                            <?php endfor; ?>
                            <span style="font-size:0.78rem;color:#6b7280;margin-left:6px;"><?= $r['rating'] ?>/5</span>
                        </div>
                        <p style="font-size:0.87rem;color:#374151;margin:0;font-style:italic;">
                            "<?= htmlspecialchars($r['comment']) ?>"
                        </p>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .form-control, .form-select {
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        font-family: 'Poppins', sans-serif;
        font-size: 0.88rem;
        padding: 0.65rem 1rem;
        color: #1f2937;
        transition: border-color 0.25s, box-shadow 0.25s;
    }
    .form-control:focus, .form-select:focus {
        border-color: #f59e0b;
        box-shadow: 0 0 0 3px rgba(245,158,11,0.15);
        outline: none;
    }
</style>

<script>
    const stars = document.querySelectorAll('.star-btn');

    function renderStars(upTo) {
        stars.forEach((s, i) => {
            const icon = s.querySelector('i');
            if (i < upTo) {
                icon.className = 'bi bi-star-fill';
                icon.style.color = '#f59e0b';
            } else {
                icon.className = 'bi bi-star';
                icon.style.color = '#d1d5db';
            }
        });
    }

    let selectedRating = 0;

    stars.forEach((star, idx) => {
        star.addEventListener('mouseenter', () => renderStars(idx + 1));
        star.addEventListener('mouseleave', () => renderStars(selectedRating));
        star.addEventListener('click', () => {
            selectedRating = idx + 1;
            star.querySelector('input').checked = true;
            renderStars(selectedRating);
        });
    });

    // Sync the hidden order_item_id from the selected option's data-oiid attribute
    function syncOrderItem(select) {
        const opt = select.options[select.selectedIndex];
        document.getElementById('orderItemId').value = opt.getAttribute('data-oiid') || '';
    }

    // Auto-sync on page load if a value is pre-selected
    const ps = document.getElementById('productSelect');
    if (ps) syncOrderItem(ps);
</script>

        </div>
    </div>
</div>
</body>
</html>

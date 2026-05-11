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

$col_res      = $conn->query("SHOW COLUMNS FROM CUSTOMER");
$cust_cols    = [];
while ($col = $col_res->fetch_assoc()) {
    $cust_cols[] = $col['Field'];
}

$has_contact  = in_array('contact_no', $cust_cols);
$has_phone    = in_array('phone', $cust_cols) || $has_contact;
$phone_col    = in_array('contact_no', $cust_cols) ? 'contact_no' : 'phone';
$has_email    = in_array('email', $cust_cols);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name    = trim($_POST['name']);
    $address = trim($_POST['address']);

    if (empty($name)) {
        $error = "Name cannot be empty.";
    } else {
        
        $set_parts  = ["name = ?", "address = ?"];
        $bind_types = "ss";
        $bind_vals  = [$name, $address];

        if ($has_phone) {
            $set_parts[] = "$phone_col = ?";
            $bind_types .= "s";
            $bind_vals[] = trim($_POST['contact_no'] ?? '');
        }
        if ($has_email) {
            $set_parts[] = "email = ?";
            $bind_types .= "s";
            $bind_vals[] = trim($_POST['email'] ?? '');
        }

        
        $bind_types .= "i";
        $bind_vals[] = $cust_id;

        $set_sql = implode(", ", $set_parts);
        $stmt    = $conn->prepare("UPDATE CUSTOMER SET $set_sql WHERE customer_id = ?");
        $stmt->bind_param($bind_types, ...$bind_vals);

        if ($stmt->execute()) {
            $success = "Profile updated successfully!";
        } else {
            $error = "Failed to update profile: " . $stmt->error;
        }
    }

}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $cur_pw  = trim($_POST['current_password']);
    $new_pw  = trim($_POST['new_password']);
    $conf_pw = trim($_POST['confirm_password']);

    if (empty($cur_pw) || empty($new_pw) || empty($conf_pw)) {
        $error = "All password fields are required.";
    } elseif ($new_pw !== $conf_pw) {
        $error = "New passwords do not match.";
    } elseif (strlen($new_pw) < 6) {
        $error = "New password must be at least 6 characters.";
    } else {
        $uid = $_SESSION['user_id'];
        $chk = $conn->prepare("SELECT user_id FROM USER_ACCOUNT WHERE user_id = ? AND password = ?");
        $chk->bind_param("is", $uid, $cur_pw);
        $chk->execute();
        $chk->store_result();

        if ($chk->num_rows === 0) {
            $error = "Current password is incorrect.";
        } else {
            $upd = $conn->prepare("UPDATE USER_ACCOUNT SET password = ? WHERE user_id = ?");
            $upd->bind_param("si", $new_pw, $uid);
            if ($upd->execute()) {
                $success = "Password changed successfully!";
            } else {
                $error = "Failed to change password.";
            }
        }
    }
}

$select_cols = "name, address";
if ($has_phone) $select_cols .= ", $phone_col";
if ($has_email) $select_cols .= ", email";

$cust = $conn->query("SELECT $select_cols FROM CUSTOMER WHERE customer_id = $cust_id")->fetch_assoc();
?>

<div class="page-header">
    <h2><i class="bi bi-person-circle me-2 text-indigo"></i>My Profile</h2>
    <p>Manage your account information and change your password.</p>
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

    
    <div class="col-lg-7">
        <div class="glass-card p-4" style="border-top:4px solid #6366f1;">
            <div class="fw-bold mb-4" style="color:#1e1b4b;font-size:0.95rem;">
                <i class="bi bi-person me-2 text-indigo"></i>Personal Information
            </div>
            <form method="POST">
                <input type="hidden" name="update_profile" value="1">

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Full Name</label>
                    <input type="text" name="name" class="form-control"
                        value="<?= htmlspecialchars($cust['name'] ?? '') ?>" required>
                </div>

                <?php if ($has_phone): ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Contact Number</label>
                    <input type="text" name="contact_no" class="form-control"
                        value="<?= htmlspecialchars($cust[$phone_col] ?? '') ?>"
                        placeholder="e.g. 09171234567">
                </div>
                <?php endif; ?>

                <?php if ($has_email): ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Email Address</label>
                    <input type="email" name="email" class="form-control"
                        value="<?= htmlspecialchars($cust['email'] ?? '') ?>"
                        placeholder="e.g. you@email.com">
                </div>
                <?php endif; ?>

                <div class="mb-4">
                    <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Delivery Address</label>
                    <textarea name="address" class="form-control" rows="3"
                        placeholder="Enter your full delivery address..."><?= htmlspecialchars($cust['address'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn fw-bold px-4 py-2"
                    style="background:linear-gradient(135deg,#4338ca,#6366f1);color:#fff;border-radius:12px;border:none;">
                    <i class="bi bi-save me-2"></i>Save Changes
                </button>
            </form>
        </div>
    </div>

    
    <div class="col-lg-5 d-flex flex-column gap-4">

        
        <div class="glass-card p-4">
            <div class="fw-bold mb-3" style="color:#1e1b4b;font-size:0.95rem;">
                <i class="bi bi-person-badge me-2 text-indigo"></i>Account Details
            </div>
            <div class="d-flex align-items-center gap-3 mb-3">
                <div style="width:56px;height:56px;background:linear-gradient(135deg,#6366f1,#a78bfa);border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:800;color:#fff;flex-shrink:0;">
                    <?= strtoupper(substr($cust['name'] ?? $username, 0, 1)) ?>
                </div>
                <div>
                    <div class="fw-bold" style="color:#1e1b4b;"><?= htmlspecialchars($cust['name'] ?? $username) ?></div>
                    <div style="font-size:0.78rem;color:#9ca3af;">Customer Account</div>
                </div>
            </div>
            <div style="background:#f8fafc;border-radius:12px;padding:12px 14px;font-size:0.83rem;color:#6b7280;">
                <div class="d-flex justify-content-between mb-1">
                    <span>Username</span>
                    <span class="fw-semibold text-dark"><?= htmlspecialchars($username) ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Customer ID</span>
                    <span class="fw-semibold text-dark">#<?= str_pad($cust_id, 4, '0', STR_PAD_LEFT) ?></span>
                </div>
            </div>
        </div>

        
        <div class="glass-card p-4" style="border-top:4px solid #f59e0b;">
            <div class="fw-bold mb-3" style="color:#1e1b4b;font-size:0.95rem;">
                <i class="bi bi-lock me-2" style="color:#f59e0b;"></i>Change Password
            </div>
            <form method="POST">
                <input type="hidden" name="change_password" value="1">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Current Password</label>
                    <input type="password" name="current_password" class="form-control" placeholder="••••••••" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">New Password</label>
                    <input type="password" name="new_password" class="form-control" placeholder="••••••••" required>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-semibold text-muted" style="text-transform:uppercase;letter-spacing:0.5px;">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn fw-bold w-100 py-2"
                    style="background:linear-gradient(135deg,#d97706,#f59e0b);color:#fff;border-radius:12px;border:none;">
                    <i class="bi bi-lock me-2"></i>Update Password
                </button>
            </form>
        </div>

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
    .form-control:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
        outline: none;
    }
</style>

        </div>
    </div>
</div>
</body>
</html>

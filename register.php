<?php
session_start();
require 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role'] == 'admin' ? 'admin_dashboard.php' : 'customer_dashboard.php'));
    exit();
}

$success = "";
$error   = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name       = trim($_POST['name']);
    $username   = trim($_POST['username']);
    $password   = trim($_POST['password']);
    $confirm_pw = trim($_POST['confirm_password']);
    $contact_no = trim($_POST['contact_no'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $address    = trim($_POST['address'] ?? '');

    
    if (empty($name) || empty($username) || empty($password)) {
        $error = "Name, username, and password are required.";
    } elseif (strlen($username) < 4) {
        $error = "Username must be at least 4 characters.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm_pw) {
        $error = "Passwords do not match.";
    } else {
        
        $chk = $conn->prepare("SELECT user_id FROM USER_ACCOUNT WHERE username = ?");
        $chk->bind_param("s", $username);
        $chk->execute();
        $chk->store_result();

        if ($chk->num_rows > 0) {
            $error = "Username \"$username\" is already taken. Please choose another.";
        } else {
            $chk->close();

            
            $cust_col_res = $conn->query("SHOW COLUMNS FROM CUSTOMER");
            $cust_cols    = [];
            while ($c = $cust_col_res->fetch_assoc()) $cust_cols[] = $c['Field'];
            $has_contact = in_array('contact_no', $cust_cols);
            $has_email   = in_array('email', $cust_cols);

            
            $conn->begin_transaction();
            try {
                
                $cols_sql  = "name";
                $vals_sql  = "?";
                $types     = "s";
                $vals      = [$name];

                if ($has_contact) { $cols_sql .= ", contact_no"; $vals_sql .= ", ?"; $types .= "s"; $vals[] = $contact_no; }
                if ($has_email)   { $cols_sql .= ", email";      $vals_sql .= ", ?"; $types .= "s"; $vals[] = $email; }
                if (!empty($address)) { $cols_sql .= ", address"; $vals_sql .= ", ?"; $types .= "s"; $vals[] = $address; }

                $stmt_cust = $conn->prepare("INSERT INTO CUSTOMER ($cols_sql) VALUES ($vals_sql)");
                $stmt_cust->bind_param($types, ...$vals);
                $stmt_cust->execute();
                $customer_id = (int) $conn->insert_id;
                $stmt_cust->close();

                
                $stmt_user = $conn->prepare(
                    "INSERT INTO USER_ACCOUNT (username, password, role, reference_id) VALUES (?, ?, 'customer', ?)"
                );
                $stmt_user->bind_param("ssi", $username, $password, $customer_id);
                $stmt_user->execute();
                $stmt_user->close();

                $conn->commit();

                
                $user_id = (int) $conn->insert_id;
                
                $fetch = $conn->prepare("SELECT user_id FROM USER_ACCOUNT WHERE username = ? LIMIT 1");
                $fetch->bind_param("s", $username);
                $fetch->execute();
                $fetch_row = $fetch->get_result()->fetch_assoc();
                $fetch->close();

                $_SESSION['user_id']      = $fetch_row['user_id'];
                $_SESSION['role']         = 'customer';
                $_SESSION['reference_id'] = $customer_id;
                $_SESSION['username']     = $username;

                header("Location: customer_dashboard.php");
                exit();

            } catch (Exception $e) {
                $conn->rollback();
                $error = "Registration failed: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DJLN Hub &mdash; Create Account</title>
    <meta name="description" content="Register for a DJLN Marketing customer account to place and track wholesale orders.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0f0c29;
            overflow-x: hidden;
            padding: 40px 20px;
        }

        .bg-animation {
            position: fixed;
            inset: 0;
            background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
            z-index: 0;
        }
        .bg-animation::before {
            content: '';
            position: absolute;
            width: 600px; height: 600px;
            background: radial-gradient(circle, rgba(99,102,241,.25) 0%, transparent 70%);
            top: -150px; left: -150px;
            animation: float1 8s ease-in-out infinite;
        }
        .bg-animation::after {
            content: '';
            position: absolute;
            width: 500px; height: 500px;
            background: radial-gradient(circle, rgba(139,92,246,.2) 0%, transparent 70%);
            bottom: -100px; right: -100px;
            animation: float2 10s ease-in-out infinite;
        }
        .orb {
            position: fixed;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(236,72,153,.12) 0%, transparent 70%);
            bottom: 30%; left: 60%;
            animation: float3 12s ease-in-out infinite;
            z-index: 0;
        }
        @keyframes float1 { 0%,100% { transform: translate(0,0) scale(1); } 50% { transform: translate(60px,80px) scale(1.1); } }
        @keyframes float2 { 0%,100% { transform: translate(0,0) scale(1); } 50% { transform: translate(-40px,-60px) scale(1.05); } }
        @keyframes float3 { 0%,100% { transform: translate(0,0); } 50% { transform: translate(-50px,30px); } }

        .register-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 520px;
        }

        .register-card {
            background: rgba(255,255,255,.05);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 24px;
            padding: 2.5rem 2.5rem;
            box-shadow: 0 25px 50px rgba(0,0,0,.5), inset 0 1px 0 rgba(255,255,255,.1);
            animation: slideUp 0.6s cubic-bezier(0.16,1,0.3,1) forwards;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .brand-logo {
            width: 60px; height: 60px;
            background: linear-gradient(135deg,#6366f1,#8b5cf6);
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.6rem;
            margin: 0 auto 1.2rem;
            box-shadow: 0 8px 25px rgba(99,102,241,.4);
        }

        .card-title {
            font-size: 1.5rem; font-weight: 800; color: #fff;
            text-align: center; letter-spacing: -.5px;
        }
        .card-subtitle {
            color: rgba(255,255,255,.5); text-align: center;
            font-size: 0.85rem; margin-bottom: 1.8rem;
        }

        .section-label {
            font-size: 0.7rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 1px; color: rgba(255,255,255,.35);
            border-bottom: 1px solid rgba(255,255,255,.08);
            padding-bottom: 6px; margin: 1.2rem 0 1rem;
        }

        .form-label {
            color: rgba(255,255,255,.7); font-size: 0.78rem;
            font-weight: 600; text-transform: uppercase;
            letter-spacing: .5px; margin-bottom: .35rem;
        }

        .form-control {
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 12px; color: #fff;
            padding: .7rem 1rem;
            font-family: 'Poppins', sans-serif; font-size: .9rem;
            transition: all .3s ease;
        }
        .form-control:focus {
            background: rgba(255,255,255,.1);
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99,102,241,.25);
            color: #fff; outline: none;
        }
        .form-control::placeholder { color: rgba(255,255,255,.25); }

        .input-group .form-control {
            border-right: none;
            border-radius: 12px 0 0 12px;
        }
        .btn-toggle-pw {
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.12);
            border-left: none;
            border-radius: 0 12px 12px 0;
            color: rgba(255,255,255,.5);
            padding: 0 1rem;
            transition: all .3s;
            cursor: pointer;
        }
        .btn-toggle-pw:hover { background: rgba(255,255,255,.12); color: #fff; }
        .input-group:focus-within .btn-toggle-pw { border-color: #6366f1; }

        .strength-bar {
            height: 3px; border-radius: 2px;
            background: rgba(255,255,255,.1);
            margin-top: 6px; overflow: hidden;
        }
        .strength-fill {
            height: 100%; border-radius: 2px;
            transition: width .3s, background .3s;
        }
        .strength-label {
            font-size: 0.7rem; margin-top: 3px;
            color: rgba(255,255,255,.4);
        }

        .btn-register {
            background: linear-gradient(135deg,#6366f1,#8b5cf6);
            border: none; border-radius: 12px; color: #fff;
            font-weight: 700; font-family: 'Poppins', sans-serif;
            font-size: 1rem; padding: .85rem;
            width: 100%; margin-top: .5rem;
            transition: all .3s ease;
            box-shadow: 0 5px 20px rgba(99,102,241,.4);
            position: relative; overflow: hidden;
        }
        .btn-register::before {
            content: '';
            position: absolute; top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,.15), transparent);
            transition: .5s;
        }
        .btn-register:hover::before { left: 100%; }
        .btn-register:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(99,102,241,.5); }
        .btn-register:active { transform: translateY(0); }

        .alert-danger {
            background: rgba(239,68,68,.15);
            border: 1px solid rgba(239,68,68,.3);
            border-radius: 12px; color: #fca5a5;
            font-size: .875rem; padding: .75rem 1rem;
        }

        .divider { border-color: rgba(255,255,255,.1); margin: 1.4rem 0 1rem; }
        .login-link {
            text-align: center; color: rgba(255,255,255,.45);
            font-size: .82rem;
        }
        .login-link a {
            color: #a5b4fc; font-weight: 600; text-decoration: none;
            transition: color .2s;
        }
        .login-link a:hover { color: #fff; }

        .footer-text {
            text-align: center; color: rgba(255,255,255,.25);
            font-size: .75rem; margin-top: 1.2rem;
        }

        .optional-badge {
            font-size: .65rem; font-weight: 600; color: rgba(255,255,255,.35);
            border: 1px solid rgba(255,255,255,.15); border-radius: 6px;
            padding: 1px 6px; margin-left: 6px; vertical-align: middle;
        }
    </style>
</head>
<body>
    <div class="bg-animation"></div>
    <div class="orb"></div>

    <div class="register-wrapper">
        <div class="register-card">
            <div class="brand-logo">🍬</div>
            <h1 class="card-title">Create Account</h1>
            <p class="card-subtitle">Join DJLN Hub as a customer</p>

            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" id="regForm" autocomplete="off" novalidate>

                
                <div class="section-label"><i class="bi bi-person-lock me-1"></i>Account Credentials</div>

                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" id="nameInput" class="form-control"
                        placeholder="e.g. Juan dela Cruz"
                        value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" id="usernameInput" class="form-control"
                            placeholder="min. 4 characters"
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autocomplete="username">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <input type="password" name="password" id="passwordInput" class="form-control"
                                placeholder="min. 6 characters" required autocomplete="new-password"
                                oninput="checkStrength(this.value)">
                            <button type="button" class="btn-toggle-pw" onclick="togglePw('passwordInput','eyeIcon1')">
                                <i class="bi bi-eye" id="eyeIcon1"></i>
                            </button>
                        </div>
                        <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                        <div class="strength-label" id="strengthLabel"></div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Confirm Password</label>
                    <div class="input-group">
                        <input type="password" name="confirm_password" id="confirmInput" class="form-control"
                            placeholder="Re-enter your password" required autocomplete="new-password">
                        <button type="button" class="btn-toggle-pw" onclick="togglePw('confirmInput','eyeIcon2')">
                            <i class="bi bi-eye" id="eyeIcon2"></i>
                        </button>
                    </div>
                </div>

                
                <div class="section-label"><i class="bi bi-person me-1"></i>Personal Details <span class="optional-badge">Optional</span></div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Contact No. <span class="optional-badge">Optional</span></label>
                        <input type="text" name="contact_no" class="form-control"
                            placeholder="e.g. 09171234567"
                            value="<?= htmlspecialchars($_POST['contact_no'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email <span class="optional-badge">Optional</span></label>
                        <input type="email" name="email" class="form-control"
                            placeholder="you@email.com"
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Delivery Address <span class="optional-badge">Optional</span></label>
                    <textarea name="address" class="form-control" rows="2"
                        placeholder="Enter your delivery address..."><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn-register" id="regBtn">
                    <i class="bi bi-person-plus-fill me-2"></i>Create Account
                </button>
            </form>

            <hr class="divider">
            <p class="login-link">
                Already have an account? <a href="index.php">Sign in here</a>
            </p>
            <p class="footer-text">&copy; <?= date('Y') ?> DJLN Marketing &bull; All rights reserved</p>
        </div>
    </div>

    <script>
        function togglePw(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon  = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }

        function checkStrength(val) {
            const fill  = document.getElementById('strengthFill');
            const label = document.getElementById('strengthLabel');
            let score = 0;
            if (val.length >= 6)  score++;
            if (val.length >= 10) score++;
            if (/[A-Z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;

            const levels = [
                { pct: '0%',   bg: 'transparent', text: '' },
                { pct: '25%',  bg: '#ef4444',  text: 'Weak' },
                { pct: '50%',  bg: '#f97316',  text: 'Fair' },
                { pct: '75%',  bg: '#eab308',  text: 'Good' },
                { pct: '90%',  bg: '#22c55e',  text: 'Strong' },
                { pct: '100%', bg: '#10b981',  text: 'Very Strong' },
            ];
            const l = levels[Math.min(score, 5)];
            fill.style.width      = val.length ? l.pct : '0%';
            fill.style.background = l.bg;
            label.textContent     = val.length ? l.text : '';
            label.style.color     = l.bg;
        }

        // Client-side confirm match highlight
        document.getElementById('confirmInput').addEventListener('input', function () {
            const pw  = document.getElementById('passwordInput').value;
            const ok  = this.value === pw && this.value.length > 0;
            this.style.borderColor = this.value.length === 0
                ? 'rgba(255,255,255,.12)'
                : ok ? '#22c55e' : '#ef4444';
        });

        // Disable button on submit
        document.getElementById('regForm').addEventListener('submit', function () {
            const btn = document.getElementById('regBtn');
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating Account...';
            btn.disabled = true;
        });
    </script>
</body>
</html>

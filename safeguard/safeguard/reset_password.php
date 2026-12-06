<?php
require_once 'config.php';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error   = '';
$success = '';
$token   = isset($_GET['token']) ? trim($_GET['token']) : '';
$valid   = false;
$email   = '';

// Validate token
if (empty($token) || strlen($token) !== 64) {
    $error = "Invalid or expired reset link.";
} else {
    $stmt = $conn->prepare("
        SELECT email FROM password_resets
        WHERE token = ?
        AND used = 0
        AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $valid = true;
        $email = $result->fetch_assoc()['email'];
    } else {
        $error = "This reset link has expired or already been used. Please request a new one.";
    }
}

// Handle password reset form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $valid) {

    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid request. Please try again.";

    } else {
        $password = $_POST['password'];
        $confirm  = $_POST['confirm_password'];

        if (empty($password)) {
            $error = "Please enter a new password.";

        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters.";

        } elseif (!preg_match('/[A-Z]/', $password)) {
            $error = "Password must contain at least one uppercase letter.";

        } elseif (!preg_match('/[0-9]/', $password)) {
            $error = "Password must contain at least one number.";

        } elseif ($password !== $confirm) {
            $error = "Passwords do not match.";

        } else {
            // Update password
            $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $upd = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
            $upd->bind_param("ss", $hashed, $email);
            $upd->execute();

            // Mark token as used
            $mark = $conn->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
            $mark->bind_param("s", $token);
            $mark->execute();

            $success = "Your password has been reset successfully!";
            $valid   = false;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title>Reset Password — Safeguard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            background: #0f172a;
            color: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .card {
            background: #1e293b;
            padding: 40px;
            border-radius: 16px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.4);
        }

        h1 {
            text-align: center;
            margin-bottom: 8px;
            color: #38bdf8;
            font-size: 26px;
        }

        p.subtitle {
            text-align: center;
            color: #94a3b8;
            margin-bottom: 28px;
            font-size: 14px;
        }

        .form-group { margin-bottom: 18px; }

        label {
            display: block;
            margin-bottom: 6px;
            font-size: 14px;
            color: #cbd5e1;
        }

        .password-wrapper { position: relative; }

        .password-wrapper input {
            width: 100%;
            padding: 13px 48px 13px 15px;
            border-radius: 8px;
            border: 1px solid #334155;
            background: #0f172a;
            color: #f1f5f9;
            font-size: 15px;
            transition: border-color 0.2s;
            -webkit-appearance: none;
        }

        .password-wrapper input:focus {
            outline: none;
            border-color: #38bdf8;
            box-shadow: 0 0 0 3px rgba(56,189,248,0.15);
        }

        .eye-icon {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 18px;
            color: #94a3b8;
            user-select: none;
        }

        .eye-icon:hover { color: #38bdf8; }

        .password-hint {
            font-size: 12px;
            color: #64748b;
            margin-top: 6px;
        }

        button[type="submit"] {
            width: 100%;
            padding: 14px;
            background: #38bdf8;
            color: #0f172a;
            font-size: 16px;
            font-weight: bold;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 4px;
            transition: background 0.2s;
            -webkit-appearance: none;
        }

        button[type="submit"]:hover  { background: #0ea5e9; }
        button[type="submit"]:active { background: #0284c7; }

        .error {
            background: #7f1d1d;
            color: #fca5a5;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
            border-left: 4px solid #ef4444;
        }

        .success {
            background: #14532d;
            color: #86efac;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
            border-left: 4px solid #22c55e;
        }

        .back-link {
            text-align: center;
            margin-top: 22px;
            font-size: 14px;
            color: #94a3b8;
        }

        .back-link a { color: #38bdf8; text-decoration: none; }
        .back-link a:hover { text-decoration: underline; }

        @media (max-width: 480px) {
            body { align-items: flex-start; padding-top: 40px; }
            .card { padding: 28px 20px; }
            h1 { font-size: 22px; }
            .password-wrapper input { font-size: 16px; }
        }
    </style>
</head>
<body>
<div class="card">
    <h1>🛡️ Safeguard</h1>
    <p class="subtitle">Enter your new password below.</p>

    <?php if ($error): ?>
        <div class="error">⚠️ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success">✅ <?php echo htmlspecialchars($success); ?></div>
        <div class="back-link">
            <a href="login.php">Click here to log in →</a>
        </div>
    <?php endif; ?>

    <?php if ($valid): ?>
    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

        <div class="form-group">
            <label for="passwordField">New Password</label>
            <div class="password-wrapper">
                <input type="password" name="password" id="passwordField"
                       placeholder="Minimum 8 characters"
                       maxlength="100" required>
                <span class="eye-icon" onclick="togglePassword('passwordField', this)">👁️</span>
            </div>
            <div class="password-hint">Must have 8+ characters, one uppercase letter and one number</div>
        </div>

        <div class="form-group">
            <label for="confirmField">Confirm New Password</label>
            <div class="password-wrapper">
                <input type="password" name="confirm_password" id="confirmField"
                       placeholder="Repeat your new password"
                       maxlength="100" required>
                <span class="eye-icon" onclick="togglePassword('confirmField', this)">👁️</span>
            </div>
        </div>

        <button type="submit">Reset Password</button>
    </form>

    <?php elseif (!$success): ?>
        <div class="back-link">
            <a href="forgot_password.php">Request a new reset link</a>
        </div>
    <?php endif; ?>

    <?php if (!$success): ?>
    <div class="back-link">
        <a href="login.php">← Back to Login</a>
    </div>
    <?php endif; ?>
</div>

<script>
function togglePassword(fieldId, icon) {
    const field = document.getElementById(fieldId);
    if (field.type === 'password') {
        field.type = 'text';
        icon.textContent = '🙈';
    } else {
        field.type = 'password';
        icon.textContent = '👁️';
    }
}
</script>
</body>
</html> 
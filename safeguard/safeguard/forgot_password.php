<?php
require_once 'config.php';
require_once 'mailer.php';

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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid request. Please try again.";

    } elseif (!check_rate_limit('forgot_password', 3, 300)) {
        $error = "Too many attempts. Please wait 5 minutes.";

    } else {
        $email = trim($_POST['email']);

        if (empty($email)) {
            $error = "Please enter your email address.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";

        } else {
            // Check if email exists
            $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            // Always show success even if email not found (security)
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();

                // Delete old tokens for this email
                $del = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
                $del->bind_param("s", $email);
                $del->execute();

                // Generate secure token
                $token = bin2hex(random_bytes(32));

                // Save token to database
                $ins = $conn->prepare("INSERT INTO password_resets (email, token) VALUES (?, ?)");
                $ins->bind_param("ss", $email, $token);
                $ins->execute();

                // Send reset email
                $reset_link = "http://localhost/safeguard/reset_password.php?token=" . $token;

                sendPasswordReset($email, $user['username'], $reset_link);
            }

            $success = "If your email is registered, you will receive a password reset link shortly.";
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
    <title>Forgot Password — Safeguard</title>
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
            line-height: 1.5;
        }

        .form-group { margin-bottom: 18px; }

        label {
            display: block;
            margin-bottom: 6px;
            font-size: 14px;
            color: #cbd5e1;
        }

        input[type="email"] {
            width: 100%;
            padding: 13px 15px;
            border-radius: 8px;
            border: 1px solid #334155;
            background: #0f172a;
            color: #f1f5f9;
            font-size: 15px;
            transition: border-color 0.2s;
            -webkit-appearance: none;
        }

        input[type="email"]:focus {
            outline: none;
            border-color: #38bdf8;
            box-shadow: 0 0 0 3px rgba(56,189,248,0.15);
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
            line-height: 1.5;
        }

        .back-link {
            text-align: center;
            margin-top: 22px;
            font-size: 14px;
            color: #94a3b8;
        }

        .back-link a {
            color: #38bdf8;
            text-decoration: none;
        }

        .back-link a:hover { text-decoration: underline; }

        @media (max-width: 480px) {
            body { align-items: flex-start; padding-top: 40px; }
            .card { padding: 28px 20px; }
            h1 { font-size: 22px; }
            input[type="email"] { font-size: 16px; }
        }
    </style>
</head>
<body>
<div class="card">
    <h1>🛡️ Safeguard</h1>
    <p class="subtitle">Enter your email address and we will send you a link to reset your password.</p>

    <?php if ($error): ?>
        <div class="error">⚠️ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success">✅ <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if (empty($success)): ?>
    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" name="email" id="email"
                   placeholder="your@email.com"
                   maxlength="100"
                   required autocomplete="email">
        </div>

        <button type="submit">Send Reset Link</button>
    </form>
    <?php endif; ?>

    <div class="back-link">
        <a href="login.php">← Back to Login</a>
    </div>
</div>
</body>
</html>
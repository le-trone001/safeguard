<?php
require_once 'config.php';

// If already logged in, go to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$registered = isset($_GET['registered']) ? true : false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid request. Please try again.";
    } else {

        $email    = trim($_POST['email']);
        $password = $_POST['password'];

        if (empty($email) || empty($password)) {
            $error = "Please fill in all fields.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format.";
        } elseif (!check_rate_limit('login', 5, 300)) {
            $error = "Too many login attempts. Please wait 5 minutes and try again.";
        } else {

            $stmt = $conn->prepare("SELECT id, username, password, role, is_banned FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();

                if ($user['is_banned'] == 1) {
                    $error = "Your account has been suspended. Contact support.";

                } elseif (password_verify($password, $user['password'])) {

                    session_regenerate_id(true);

                    $_SESSION['user_id']  = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role']     = $user['role'];

                    header("Location: dashboard.php");
                    exit();

                } else {
                    $error = "Incorrect email or password.";
                }
            } else {
                $error = "Incorrect email or password.";
            }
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
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Login — Safeguard</title>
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
            -webkit-user-select: none;
        }

        .eye-icon:hover { color: #38bdf8; }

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
        }

        .register-link {
            text-align: center;
            margin-top: 22px;
            font-size: 14px;
            color: #94a3b8;
        }

        .register-link a { color: #38bdf8; text-decoration: none; }
        .register-link a:hover { text-decoration: underline; }

        .forgot {
            text-align: right;
            margin-top: 8px;
            margin-bottom: 18px;
        }

        .forgot a {
            font-size: 13px;
            color: #94a3b8;
            text-decoration: none;
        }

        .forgot a:hover { color: #38bdf8; }

        @media (max-width: 480px) {
            body { align-items: flex-start; padding-top: 40px; }
            .card { padding: 28px 20px; border-radius: 12px; }
            h1 { font-size: 22px; }
            input[type="email"] { font-size: 16px; }
            .password-wrapper input { font-size: 16px; }
            button[type="submit"] { font-size: 15px; padding: 13px; }
        }
    </style>
</head>
<body>
<div class="card">
    <h1>🛡️ Safeguard</h1>
    <p class="subtitle">Log in to protect your community</p>

    <?php if ($registered): ?>
        <div class="success">✅ Account created successfully! Please log in.</div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">⚠️ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="" autocomplete="off">

        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" name="email" id="email"
                   placeholder="your@email.com"
                   maxlength="100"
                   required autocomplete="email">
        </div>

        <div class="form-group">
            <label for="passwordField">Password</label>
            <div class="password-wrapper">
                <input type="password" name="password" id="passwordField"
                       placeholder="Your password"
                       maxlength="100"
                       required autocomplete="current-password">
                <span class="eye-icon" onclick="togglePassword()">👁️</span>
            </div>
        </div>

        <div class="forgot">
          <a href="http://localhost/safeguard/forgot_password.php">Forgot password?</a>
        </div>

        <button type="submit">Log In</button>

    </form>

    <div class="register-link">
        Don't have an account? <a href="register.php">Register here</a>
    </div>
</div>

<script>
function togglePassword() {
    const field = document.getElementById('passwordField');
    const icon  = document.querySelector('.eye-icon');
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
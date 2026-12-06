<?php
require_once 'config.php';
require_once 'mailer.php';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid request. Please try again.";
    } elseif (!check_rate_limit('register', 3, 300)) {
        $error = "Too many attempts. Please wait 5 minutes.";
    } else {

        $username = trim($_POST['username']);
        $email    = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm  = $_POST['confirm_password'];
        $country  = $_POST['country'];

        // Validation
        if (empty($username) || empty($email) || empty($password) || empty($country)) {
            $error = "Please fill in all fields.";

        } elseif (strlen($username) < 3 || strlen($username) > 30) {
            $error = "Username must be between 3 and 30 characters.";

        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = "Username can only contain letters, numbers and underscores.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";

        } elseif (strlen($email) > 100) {
            $error = "Email address is too long.";

        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters.";

        } elseif (strlen($password) > 100) {
            $error = "Password is too long.";

        } elseif (!preg_match('/[A-Z]/', $password)) {
            $error = "Password must contain at least one uppercase letter.";

        } elseif (!preg_match('/[0-9]/', $password)) {
            $error = "Password must contain at least one number.";

        } elseif ($password !== $confirm) {
            $error = "Passwords do not match.";

        } elseif (!in_array($country, ['Mali', 'Ghana', 'Senegal', 'Ivory Coast', 'Nigeria', 'Burkina Faso', 'Other'])) {
            $error = "Please select a valid country.";

        } else {
            $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $check->bind_param("ss", $username, $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $error = "Username or email already taken. Please choose another.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

                // Generate verification token
                $verify_token = bin2hex(random_bytes(32));

                $stmt = $conn->prepare("INSERT INTO users (username, email, password, country, verified, verify_token) VALUES (?, ?, ?, ?, 0, ?)");
                $stmt->bind_param("sssss", $username, $email, $hashed_password, $country, $verify_token);

                if ($stmt->execute()) {

                    // Send verification email
                    $verify_link = "http://localhost/safeguard/verify_email.php?token=" . $verify_token;
                    sendVerificationEmail($email, $username, $verify_link);

                    header("Location: login.php?registered=1");
                    exit();
                } else {
                    $error = "Something went wrong. Please try again.";
                }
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
    <title>Register — Safeguard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            background: #0f172a;
            color: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
            padding: 30px 20px;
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

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-size: 14px;
            color: #cbd5e1;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        select {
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

        input:focus, select:focus {
            outline: none;
            border-color: #38bdf8;
            box-shadow: 0 0 0 3px rgba(56,189,248,0.15);
        }

        select option { background: #1e293b; }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 48px;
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

        .login-link {
            text-align: center;
            margin-top: 22px;
            font-size: 14px;
            color: #94a3b8;
        }

        .login-link a { color: #38bdf8; text-decoration: none; }
        .login-link a:hover { text-decoration: underline; }

        /* Responsive */
        @media (max-width: 480px) {
            body { padding: 20px 16px; }
            .card { padding: 28px 20px; border-radius: 12px; }
            h1 { font-size: 22px; }
            input[type="text"],
            input[type="email"],
            input[type="password"],
            select { font-size: 16px; padding: 12px; }
            button[type="submit"] { font-size: 15px; padding: 13px; }
        }

        @media (max-width: 360px) {
            .card { padding: 24px 16px; }
        }
    </style>
</head>
<body>
<div class="card">
    <h1>🛡️ Safeguard</h1>
    <p class="subtitle">Create your account to start protecting your community</p>

    <?php if ($error): ?>
        <div class="error">⚠️ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success">✅ <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="POST" action="" autocomplete="off">

        <!-- CSRF Protection -->
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" name="username" id="username"
                   placeholder="Choose a username"
                   maxlength="30"
                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                   required autocomplete="username">
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" name="email" id="email"
                   placeholder="your@email.com"
                   maxlength="100"
                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                   required autocomplete="email">
        </div>

        <div class="form-group">
            <label for="country">Country</label>
            <select name="country" id="country" required>
                <option value="">-- Select your country --</option>
                <option value="Mali"         <?php if(isset($_POST['country']) && $_POST['country']=='Mali') echo 'selected'; ?>>Mali</option>
                <option value="Ghana"        <?php if(isset($_POST['country']) && $_POST['country']=='Ghana') echo 'selected'; ?>>Ghana</option>
                <option value="Senegal"      <?php if(isset($_POST['country']) && $_POST['country']=='Senegal') echo 'selected'; ?>>Senegal</option>
                <option value="Ivory Coast"  <?php if(isset($_POST['country']) && $_POST['country']=='Ivory Coast') echo 'selected'; ?>>Ivory Coast</option>
                <option value="Nigeria"      <?php if(isset($_POST['country']) && $_POST['country']=='Nigeria') echo 'selected'; ?>>Nigeria</option>
                <option value="Burkina Faso" <?php if(isset($_POST['country']) && $_POST['country']=='Burkina Faso') echo 'selected'; ?>>Burkina Faso</option>
                <option value="Other"        <?php if(isset($_POST['country']) && $_POST['country']=='Other') echo 'selected'; ?>>Other</option>
            </select>
        </div>

        <div class="form-group">
            <label for="passwordField">Password</label>
            <div class="password-wrapper">
                <input type="password" name="password" id="passwordField"
                       placeholder="Minimum 8 characters"
                       maxlength="100"
                       required autocomplete="new-password">
                <span class="eye-icon" onclick="togglePassword('passwordField', 'eye1')">👁️</span>
            </div>
            <div class="password-hint">Must have 8+ characters, one uppercase letter and one number</div>
        </div>

        <div class="form-group">
            <label for="confirmField">Confirm Password</label>
            <div class="password-wrapper">
                <input type="password" name="confirm_password" id="confirmField"
                       placeholder="Repeat your password"
                       maxlength="100"
                       required autocomplete="new-password">
                <span class="eye-icon" onclick="togglePassword('confirmField', 'eye2')">👁️</span>
            </div>
        </div>

        <button type="submit">Create Account</button>

    </form>

    <div class="login-link">
        Already have an account? <a href="login.php">Log in here</a>
    </div>
</div>

<script>
function togglePassword(fieldId, iconId) {
    const field = document.getElementById(fieldId);
    const icon  = document.getElementById(iconId);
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
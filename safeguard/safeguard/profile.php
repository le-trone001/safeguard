<?php
require_once 'config.php';

// If not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];
$success = '';
$error   = '';

// Get user info
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Verify CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid request. Please try again.";

    } elseif (isset($_POST['update_profile'])) {

        $username = trim($_POST['username']);
        $country  = $_POST['country'];

        if (empty($username)) {
            $error = "Username cannot be empty.";
        } elseif (strlen($username) < 3 || strlen($username) > 30) {
            $error = "Username must be between 3 and 30 characters.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = "Username can only contain letters, numbers and underscores.";
        } else {
            // Check if username taken by someone else
            $check = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $check->bind_param("si", $username, $user_id);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $error = "This username is already taken.";
            } else {
                $upd = $conn->prepare("UPDATE users SET username = ?, country = ? WHERE id = ?");
                $upd->bind_param("ssi", $username, $country, $user_id);
                $upd->execute();

                $_SESSION['username'] = $username;
                $user['username']     = $username;
                $user['country']      = $country;
                $success = "Profile updated successfully!";
            }
        }

    } elseif (isset($_POST['change_password'])) {

        $current  = $_POST['current_password'];
        $new      = $_POST['new_password'];
        $confirm  = $_POST['confirm_password'];

        if (empty($current) || empty($new) || empty($confirm)) {
            $error = "Please fill in all password fields.";
        } elseif (!password_verify($current, $user['password'])) {
            $error = "Current password is incorrect.";
        } elseif (strlen($new) < 8) {
            $error = "New password must be at least 8 characters.";
        } elseif (!preg_match('/[A-Z]/', $new)) {
            $error = "New password must contain at least one uppercase letter.";
        } elseif (!preg_match('/[0-9]/', $new)) {
            $error = "New password must contain at least one number.";
        } elseif ($new !== $confirm) {
            $error = "New passwords do not match.";
        } else {
            $hashed = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
            $upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $upd->bind_param("si", $hashed, $user_id);
            $upd->execute();
            $success = "Password changed successfully!";
        }
    }
}

// Get user stats
$stmt2 = $conn->prepare("SELECT COUNT(*) as total FROM reports WHERE reporter_id = ?");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$report_count = $stmt2->get_result()->fetch_assoc()['total'];

$stmt3 = $conn->prepare("SELECT COUNT(*) as total FROM votes WHERE user_id = ?");
$stmt3->bind_param("i", $user_id);
$stmt3->execute();
$vote_count = $stmt3->get_result()->fetch_assoc()['total'];

// Get user's recent reports
$stmt4 = $conn->prepare("
    SELECT id, tiktok_username, category, status, created_at
    FROM reports
    WHERE reporter_id = ?
    ORDER BY created_at DESC
    LIMIT 5
");
$stmt4->bind_param("i", $user_id);
$stmt4->execute();
$my_reports = $stmt4->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title>My Profile — Safeguard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            background: #0f172a;
            color: #f1f5f9;
            min-height: 100vh;
        }

        nav {
            background: #1e293b;
            padding: 14px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        nav .logo {
            font-size: 20px;
            font-weight: bold;
            color: #38bdf8;
        }

        nav .nav-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        nav .nav-right a {
            color: #94a3b8;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.2s;
        }

        nav .nav-right a:hover { color: #38bdf8; }

        nav .nav-right .logout {
            color: #f87171;
            padding: 7px 14px;
            border: 1px solid #f87171;
            border-radius: 6px;
            transition: all 0.2s;
        }

        nav .nav-right .logout:hover {
            background: #f87171;
            color: #0f172a;
        }

        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-title {
            margin-bottom: 24px;
        }

        .page-title h2 {
            font-size: 22px;
            color: #f1f5f9;
        }

        .page-title p {
            color: #94a3b8;
            margin-top: 6px;
            font-size: 14px;
        }

        .alert-success {
            background: #14532d;
            color: #86efac;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #22c55e;
        }

        .alert-error {
            background: #7f1d1d;
            color: #fca5a5;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #ef4444;
        }

        /* PROFILE HEADER */
        .profile-header {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .avatar {
            width: 70px;
            height: 70px;
            background: #38bdf8;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: bold;
            color: #0f172a;
            flex-shrink: 0;
        }

        .profile-info h3 {
            font-size: 20px;
            color: #f1f5f9;
        }

        .profile-info p {
            color: #64748b;
            font-size: 13px;
            margin-top: 4px;
        }

        .role-badge {
            display: inline-block;
            background: #7c3aed;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            margin-top: 6px;
        }

        /* STATS */
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 18px;
            text-align: center;
        }

        .stat-card .number {
            font-size: 30px;
            font-weight: bold;
            color: #38bdf8;
        }

        .stat-card .label {
            font-size: 12px;
            color: #64748b;
            margin-top: 4px;
        }

        /* CARDS */
        .card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
        }

        .card h3 {
            font-size: 16px;
            color: #f1f5f9;
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 1px solid #334155;
        }

        .form-group { margin-bottom: 16px; }

        label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            color: #cbd5e1;
        }

        input[type="text"],
        input[type="password"],
        select {
            width: 100%;
            padding: 11px 14px;
            border-radius: 8px;
            border: 1px solid #334155;
            background: #0f172a;
            color: #f1f5f9;
            font-size: 14px;
            transition: border-color 0.2s;
            -webkit-appearance: none;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #38bdf8;
            box-shadow: 0 0 0 3px rgba(56,189,248,0.15);
        }

        .password-wrapper { position: relative; }

        .password-wrapper input {
            padding-right: 46px;
        }

        .eye-icon {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 16px;
            color: #94a3b8;
            user-select: none;
        }

        .eye-icon:hover { color: #38bdf8; }

        button[type="submit"] {
            padding: 11px 24px;
            background: #38bdf8;
            color: #0f172a;
            font-size: 14px;
            font-weight: bold;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.2s;
            -webkit-appearance: none;
        }

        button[type="submit"]:hover  { background: #0ea5e9; }
        button[type="submit"]:active { background: #0284c7; }

        .hint {
            font-size: 12px;
            color: #64748b;
            margin-top: 5px;
        }

        /* RECENT REPORTS */
        .report-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #334155;
            gap: 10px;
            flex-wrap: wrap;
        }

        .report-row:last-child { border-bottom: none; }

        .report-username {
            font-size: 14px;
            color: #38bdf8;
            font-weight: bold;
        }

        .report-date {
            font-size: 12px;
            color: #64748b;
            margin-top: 3px;
        }

        .status-badge {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .status-pending   { background: #78350f; color: #fcd34d; }
        .status-confirmed { background: #14532d; color: #86efac; }
        .status-rejected  { background: #7f1d1d; color: #fca5a5; }
        .status-escalated { background: #4a1d96; color: #c4b5fd; }

        .no-reports {
            text-align: center;
            padding: 20px;
            color: #64748b;
            font-size: 14px;
        }

        /* RESPONSIVE */
        @media (max-width: 480px) {
            nav { padding: 12px 16px; }
            nav .logo { font-size: 17px; }
            .container { margin: 20px auto; padding: 0 14px; }
            .stats { grid-template-columns: repeat(3, 1fr); gap: 10px; }
            .stat-card { padding: 14px 8px; }
            .stat-card .number { font-size: 22px; }
            .card { padding: 18px 14px; }
            .profile-header { padding: 18px 14px; }
            .avatar { width: 56px; height: 56px; font-size: 22px; }
            input[type="text"],
            input[type="password"],
            select { font-size: 16px; }
        }
    </style>
</head>
<body>

<nav>
    <div class="logo">🛡️ Safeguard</div>
    <div class="nav-right">
        <a href="dashboard.php">← Dashboard</a>
        <a href="logout.php" class="logout">Log Out</a>
    </div>
</nav>

<div class="container">

    <div class="page-title">
        <h2>👤 My Profile</h2>
        <p>Manage your account information and password.</p>
    </div>

    <?php if ($success): ?>
        <div class="alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- PROFILE HEADER -->
    <div class="profile-header">
        <div class="avatar">
            <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
        </div>
        <div class="profile-info">
            <h3><?php echo htmlspecialchars($user['username']); ?></h3>
            <p><?php echo htmlspecialchars($user['email']); ?></p>
            <p><?php echo htmlspecialchars($user['country']); ?> — Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></p>
            <?php if ($user['role'] !== 'user'): ?>
                <span class="role-badge"><?php echo ucfirst($user['role']); ?></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- STATS -->
    <div class="stats">
        <div class="stat-card">
            <div class="number"><?php echo $report_count; ?></div>
            <div class="label">Reports</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo $vote_count; ?></div>
            <div class="label">Votes</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo ucfirst($user['role']); ?></div>
            <div class="label">Role</div>
        </div>
    </div>

    <!-- UPDATE PROFILE -->
    <div class="card">
        <h3>✏️ Edit Profile</h3>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="update_profile" value="1">

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" name="username" id="username"
                       value="<?php echo htmlspecialchars($user['username']); ?>"
                       maxlength="30" required>
            </div>

            <div class="form-group">
                <label for="country">Country</label>
                <select name="country" id="country">
                    <option value="Mali"         <?php if($user['country']==='Mali') echo 'selected'; ?>>Mali</option>
                    <option value="Ghana"        <?php if($user['country']==='Ghana') echo 'selected'; ?>>Ghana</option>
                    <option value="Senegal"      <?php if($user['country']==='Senegal') echo 'selected'; ?>>Senegal</option>
                    <option value="Ivory Coast"  <?php if($user['country']==='Ivory Coast') echo 'selected'; ?>>Ivory Coast</option>
                    <option value="Nigeria"      <?php if($user['country']==='Nigeria') echo 'selected'; ?>>Nigeria</option>
                    <option value="Burkina Faso" <?php if($user['country']==='Burkina Faso') echo 'selected'; ?>>Burkina Faso</option>
                    <option value="Other"        <?php if($user['country']==='Other') echo 'selected'; ?>>Other</option>
                </select>
            </div>

            <button type="submit">Save Changes</button>
        </form>
    </div>

    <!-- CHANGE PASSWORD -->
    <div class="card">
        <h3>🔒 Change Password</h3>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="change_password" value="1">

            <div class="form-group">
                <label>Current Password</label>
                <div class="password-wrapper">
                    <input type="password" name="current_password"
                           placeholder="Your current password"
                           maxlength="100" required>
                    <span class="eye-icon" onclick="togglePassword(this)">👁️</span>
                </div>
            </div>

            <div class="form-group">
                <label>New Password</label>
                <div class="password-wrapper">
                    <input type="password" name="new_password"
                           placeholder="Minimum 8 characters"
                           maxlength="100" required>
                    <span class="eye-icon" onclick="togglePassword(this)">👁️</span>
                </div>
                <div class="hint">Must have 8+ characters, one uppercase letter and one number</div>
            </div>

            <div class="form-group">
                <label>Confirm New Password</label>
                <div class="password-wrapper">
                    <input type="password" name="confirm_password"
                           placeholder="Repeat new password"
                           maxlength="100" required>
                    <span class="eye-icon" onclick="togglePassword(this)">👁️</span>
                </div>
            </div>

            <button type="submit">Change Password</button>
        </form>
    </div>

    <!-- RECENT REPORTS -->
    <div class="card">
        <h3>📋 My Recent Reports</h3>
        <?php if ($my_reports->num_rows === 0): ?>
            <div class="no-reports">You have not submitted any reports yet.</div>
        <?php else: ?>
            <?php while ($r = $my_reports->fetch_assoc()): ?>
            <div class="report-row">
                <div>
                    <div class="report-username">@<?php echo htmlspecialchars($r['tiktok_username']); ?></div>
                    <div class="report-date"><?php echo date('M d, Y', strtotime($r['created_at'])); ?></div>
                </div>
                <span class="status-badge status-<?php echo $r['status']; ?>">
                    <?php echo $r['status']; ?>
                </span>
            </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

</div>

<script>
function togglePassword(icon) {
    const input = icon.previousElementSibling;
    if (input.type === 'password') {
        input.type = 'text';
        icon.textContent = '🙈';
    } else {
        input.type = 'password';
        icon.textContent = '👁️';
    }
}
</script>

</body>
</html>
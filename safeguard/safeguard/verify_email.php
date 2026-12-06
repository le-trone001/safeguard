<?php
require_once 'config.php';

$success = false;
$error   = '';

$token = isset($_GET['token']) ? trim($_GET['token']) : '';

if (empty($token) || strlen($token) !== 64) {
    $error = "Invalid verification link.";
} else {
    $stmt = $conn->prepare("SELECT id, username, verified FROM users WHERE verify_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if ($user['verified'] == 1) {
            $success = true;
            $error   = "already_verified";
        } else {
            $upd = $conn->prepare("UPDATE users SET verified = 1, verify_token = NULL WHERE id = ?");
            $upd->bind_param("i", $user['id']);
            $upd->execute();
            $success = true;
        }
    } else {
        $error = "Invalid or expired verification link.";
    }
}

if ($success) {
    header("Location: login.php?verified=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title>Verify Email — Safeguard</title>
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
            text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.4);
        }

        .icon { font-size: 48px; margin-bottom: 16px; }

        h1 {
            color: #38bdf8;
            font-size: 24px;
            margin-bottom: 12px;
        }

        p {
            color: #94a3b8;
            font-size: 14px;
            margin-bottom: 24px;
            line-height: 1.6;
        }

        a.btn {
            display: inline-block;
            padding: 13px 28px;
            background: #38bdf8;
            color: #0f172a;
            text-decoration: none;
            font-weight: bold;
            border-radius: 8px;
            font-size: 15px;
        }

        a.btn:hover { background: #0ea5e9; }

        @media (max-width: 480px) {
            .card { padding: 28px 20px; }
        }
    </style>
</head>
<body>
<div class="card">
    <div class="icon">❌</div>
    <h1>Verification Failed</h1>
    <p><?php echo htmlspecialchars($error); ?></p>
    <a href="register.php" class="btn">Register Again</a>
</div>
</body>
</html>
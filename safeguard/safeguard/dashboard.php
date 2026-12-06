<?php
require_once 'config.php';

// If not logged in, send to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get user info
$user_id  = $_SESSION['user_id'];
$username = $_SESSION['username'];
$role     = $_SESSION['role'];

// Count reports this user submitted
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM reports WHERE reporter_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$report_count = $stmt->get_result()->fetch_assoc()['total'];

// Count votes this user made
$stmt2 = $conn->prepare("SELECT COUNT(*) as total FROM votes WHERE user_id = ?");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$vote_count = $stmt2->get_result()->fetch_assoc()['total'];

// Count escalated reports
$escalated_count = $conn->query("SELECT COUNT(*) as total FROM reports WHERE status = 'escalated'")->fetch_assoc()['total'];

// Check URL flags
$reported = isset($_GET['reported']) ? true : false;
$is_live  = isset($_GET['live'])     ? true : false;

// Get active live reports
$live_reports = $conn->query("
    SELECT tiktok_username, MAX(created_at) as created_at
    FROM reports
    WHERE is_live = 1
    AND status != 'rejected'
    GROUP BY tiktok_username
    ORDER BY created_at DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Dashboard — Safeguard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            background: #0f172a;
            color: #f1f5f9;
            min-height: 100vh;
        }

        /* NAVIGATION */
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
            gap: 10px;
        }

        nav .nav-right span {
            color: #94a3b8;
            font-size: 14px;
        }

        nav .nav-right .profile-btn {
            color: #94a3b8;
            text-decoration: none;
            font-size: 14px;
            padding: 7px 14px;
            border: 1px solid #334155;
            border-radius: 6px;
            transition: all 0.2s;
            white-space: nowrap;
        }

        nav .nav-right .profile-btn:hover {
            color: #38bdf8;
            border-color: #38bdf8;
        }

        nav .nav-right .logout-btn {
            color: #f87171;
            text-decoration: none;
            font-size: 14px;
            padding: 7px 14px;
            border: 1px solid #f87171;
            border-radius: 6px;
            transition: all 0.2s;
            white-space: nowrap;
        }

        nav .nav-right .logout-btn:hover {
            background: #f87171;
            color: #0f172a;
        }

        .badge {
            background: #7c3aed;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            margin-left: 6px;
        }

        /* CONTAINER */
        .container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 20px;
        }

        /* LIVE ALERT */
        .live-alert-box {
            background: #450a0a;
            border: 2px solid #dc2626;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%   { border-color: #dc2626; }
            50%  { border-color: #fca5a5; }
            100% { border-color: #dc2626; }
        }

        .live-alert-title {
            color: #fca5a5;
            font-size: 17px;
            font-weight: bold;
            margin-bottom: 14px;
        }

        .live-account {
            background: #7f1d1d;
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 10px;
        }

        .live-account-name {
            color: white;
            font-size: 15px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .live-report-btn {
            display: inline-block;
            background: #dc2626;
            color: white;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            transition: background 0.2s;
        }

        .live-report-btn:hover  { background: #b91c1c; }
        .live-report-btn:active { background: #991b1b; }

        .live-time {
            color: #94a3b8;
            font-size: 12px;
            margin-top: 8px;
        }

        .live-instructions {
            color: #fca5a5;
            font-size: 13px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #7f1d1d;
            line-height: 1.5;
        }

        /* ALERTS */
        .alert-success {
            background: #14532d;
            color: #86efac;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 24px;
            font-size: 14px;
            border-left: 4px solid #22c55e;
        }

        .alert-live {
            background: #450a0a;
            color: #fca5a5;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 24px;
            font-size: 14px;
            border-left: 4px solid #dc2626;
        }

        /* WELCOME */
        .welcome { margin-bottom: 28px; }

        .welcome h2 {
            font-size: 22px;
            color: #f1f5f9;
        }

        .welcome p {
            color: #94a3b8;
            margin-top: 6px;
            font-size: 14px;
        }

        /* STATS */
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #1e293b;
            padding: 20px 16px;
            border-radius: 12px;
            text-align: center;
            border: 1px solid #334155;
        }

        .stat-card .number {
            font-size: 36px;
            font-weight: bold;
            color: #38bdf8;
        }

        .stat-card .label {
            color: #94a3b8;
            margin-top: 6px;
            font-size: 12px;
            line-height: 1.4;
        }

        /* ACTIONS */
        .actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 40px;
        }

        .action-card {
            background: #1e293b;
            padding: 24px 20px;
            border-radius: 12px;
            text-align: center;
            border: 1px solid #334155;
            text-decoration: none;
            color: #f1f5f9;
            transition: border-color 0.2s, transform 0.2s;
            display: block;
        }

        .action-card:hover {
            border-color: #38bdf8;
            transform: translateY(-2px);
        }

        .action-card:active { transform: translateY(0); }

        .action-card .icon {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .action-card h3 {
            font-size: 15px;
            margin-bottom: 6px;
            color: #f1f5f9;
        }

        .action-card p {
            font-size: 12px;
            color: #94a3b8;
            line-height: 1.4;
        }

        /* RESPONSIVE */
        @media (max-width: 600px) {
            nav { padding: 12px 16px; }
            nav .logo { font-size: 17px; }
            nav .nav-right span { display: none; }
            nav .nav-right .profile-btn { padding: 6px 10px; font-size: 12px; }
            nav .nav-right .logout-btn { padding: 6px 10px; font-size: 12px; }

            .container { margin: 20px auto; padding: 0 14px; }

            .stats { grid-template-columns: repeat(3, 1fr); gap: 10px; }
            .stat-card { padding: 14px 8px; }
            .stat-card .number { font-size: 26px; }
            .stat-card .label { font-size: 11px; }

            .actions { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .action-card { padding: 18px 12px; }
            .action-card .icon { font-size: 26px; }
            .action-card h3 { font-size: 13px; }
            .action-card p { font-size: 11px; }

            .live-alert-title { font-size: 15px; }
            .live-report-btn { font-size: 13px; padding: 9px 14px; }
            .welcome h2 { font-size: 19px; }
        }

        @media (max-width: 360px) {
            .stats { grid-template-columns: repeat(3, 1fr); gap: 8px; }
            .actions { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>

<nav>
    <div class="logo">🛡️ Safeguard</div>
    <div class="nav-right">
        <span>
            Hello, <strong><?php echo htmlspecialchars($username); ?></strong>
            <?php if ($role === 'admin' || $role === 'moderator'): ?>
                <span class="badge"><?php echo ucfirst($role); ?></span>
            <?php endif; ?>
        </span>
        <a href="profile.php" class="profile-btn">👤 Profile</a>
        <a href="logout.php" class="logout-btn">Log Out</a>
    </div>
</nav>

<div class="container">

    <!-- LIVE ALERTS -->
    <?php if ($live_reports && $live_reports->num_rows > 0): ?>
    <div class="live-alert-box">
        <div class="live-alert-title">
            🔴 URGENT — Someone is LIVE right now doing harassment!
        </div>
        <?php while($live = $live_reports->fetch_assoc()):
            $username_clean = ltrim($live['tiktok_username'], '@');
            $profile_link   = 'https://www.tiktok.com/@' . urlencode($username_clean);
        ?>
        <div class="live-account">
            <div class="live-account-name">
                🔴 @<?php echo htmlspecialchars($username_clean); ?> is LIVE NOW
            </div>
            <a href="<?php echo htmlspecialchars($profile_link); ?>"
               target="_blank" rel="noopener noreferrer"
               class="live-report-btn">
                ⚡ Go To Their TikTok & Report RIGHT NOW →
            </a>
            <div class="live-time">
                Reported at <?php echo date('H:i', strtotime($live['created_at'])); ?>
            </div>
        </div>
        <?php endwhile; ?>
        <div class="live-instructions">
            ⚡ Click the button → their TikTok page opens → find their live → click Report → Harassment → submit. Takes 10 seconds!
        </div>
    </div>
    <?php endif; ?>

    <!-- WELCOME -->
    <div class="welcome">
        <?php if ($is_live): ?>
            <div class="alert-live">
                🔴 LIVE ALERT sent! Everyone on the platform can now see this alert and will go report them on TikTok immediately!
            </div>
        <?php elseif ($reported): ?>
            <div class="alert-success">
                ✅ Your report has been submitted! The community will now review it. Thank you for protecting your community! 🛡️
            </div>
        <?php endif; ?>

        <h2>Welcome back, <?php echo htmlspecialchars($username); ?>! 👋</h2>
        <p>Thank you for helping protect your community in Mali and Ghana.</p>
    </div>

    <!-- STATS -->
    <div class="stats">
        <div class="stat-card">
            <div class="number"><?php echo $report_count; ?></div>
            <div class="label">Reports Submitted</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo $vote_count; ?></div>
            <div class="label">Reports Voted On</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo $escalated_count; ?></div>
            <div class="label">Accounts Escalated</div>
        </div>
    </div>

    <!-- ACTIONS -->
    <div class="actions">
        <a href="report.php" class="action-card">
            <div class="icon">🚨</div>
            <h3>Submit a Report</h3>
            <p>Report a TikTok account for harassment or harmful content</p>
        </a>
        <a href="vote.php" class="action-card">
            <div class="icon">🗳️</div>
            <h3>Vote on Reports</h3>
            <p>Help confirm or reject pending reports</p>
        </a>
        <a href="reports.php" class="action-card">
            <div class="icon">📋</div>
            <h3>View Reports</h3>
            <p>See all accounts confirmed as harmful</p>
        </a>
        <a href="profile.php" class="action-card">
            <div class="icon">👤</div>
            <h3>My Profile</h3>
            <p>View and edit your account information</p>
        </a>
        <?php if ($role === 'admin' || $role === 'moderator'): ?>
        <a href="admin/index.php" class="action-card">
            <div class="icon">⚙️</div>
            <h3>Moderator Panel</h3>
            <p>Review and escalate confirmed reports</p>
        </a>
        <?php endif; ?>
    </div>

</div>

</body>
</html>
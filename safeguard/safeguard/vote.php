<?php
require_once 'config.php';
require_once 'mailer.php';

// If not logged in, send to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];
$message = '';
$msg_type = 'success';

// Handle vote submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message  = "Invalid request. Please try again.";
        $msg_type = 'error';

    } elseif (!check_rate_limit('vote', 20, 60)) {
        $message  = "You are voting too fast. Please slow down.";
        $msg_type = 'error';

    } else {
        $report_id = intval($_POST['report_id']);
        $vote      = $_POST['vote'];

        if (!in_array($vote, ['confirm', 'reject'])) {
            $message  = "Invalid vote.";
            $msg_type = 'error';

        } else {
            // Check if user already voted
            $check = $conn->prepare("SELECT id FROM votes WHERE report_id = ? AND user_id = ?");
            $check->bind_param("ii", $report_id, $user_id);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $message  = "You have already voted on this report.";
                $msg_type = 'error';

            } else {
                // Check user is not voting on their own report
                $own = $conn->prepare("SELECT id FROM reports WHERE id = ? AND reporter_id = ?");
                $own->bind_param("ii", $report_id, $user_id);
                $own->execute();
                $own->store_result();

                if ($own->num_rows > 0) {
                    $message  = "You cannot vote on your own report.";
                    $msg_type = 'error';

                } else {
                    // Save the vote
                    $stmt = $conn->prepare("INSERT INTO votes (report_id, user_id, vote) VALUES (?, ?, ?)");
                    $stmt->bind_param("iis", $report_id, $user_id, $vote);
                    $stmt->execute();

                    // Count confirm votes
                    $count = $conn->prepare("SELECT COUNT(*) as total FROM votes WHERE report_id = ? AND vote = 'confirm'");
                    $count->bind_param("i", $report_id);
                    $count->execute();
                    $total = $count->get_result()->fetch_assoc()['total'];

                    // If 10+ confirms, mark confirmed and send email
                    if ($total >= 10) {
                        $update = $conn->prepare("UPDATE reports SET status = 'confirmed' WHERE id = ?");
                        $update->bind_param("i", $report_id);
                        $update->execute();

                        // Get full report data for email
                        $rpt = $conn->prepare("
                            SELECT r.*, u.username as reporter_name, u.country
                            FROM reports r
                            JOIN users u ON r.reporter_id = u.id
                            WHERE r.id = ?
                        ");
                        $rpt->bind_param("i", $report_id);
                        $rpt->execute();
                        $report_data = $rpt->get_result()->fetch_assoc();

                        if ($report_data) {
                            sendTikTokReport($report_data);
                        }

                        $message = "✅ Vote recorded! This report has reached 10 confirmations and has been automatically reported to TikTok!";
                    } else {
                        $message = "✅ Your vote has been recorded. Thank you for protecting your community!";
                    }
                    $msg_type = 'success';
                }
            }
        }
    }
}

// Get pending reports user hasn't voted on
$reports_query = $conn->prepare("
    SELECT r.id, r.tiktok_username, r.tiktok_link, r.category, r.description,
           r.screenshot, r.created_at, u.username as reporter_name,
           (SELECT COUNT(*) FROM votes WHERE report_id = r.id AND vote = 'confirm') as confirm_count,
           (SELECT COUNT(*) FROM votes WHERE report_id = r.id AND vote = 'reject')  as reject_count
    FROM reports r
    JOIN users u ON r.reporter_id = u.id
    WHERE r.status = 'pending'
    AND r.reporter_id != ?
    AND r.id NOT IN (
        SELECT report_id FROM votes WHERE user_id = ?
    )
    ORDER BY r.created_at DESC
");
$reports_query->bind_param("ii", $user_id, $user_id);
$reports_query->execute();
$reports = $reports_query->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Vote on Reports — Safeguard</title>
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
            line-height: 1.5;
        }

        .message-success {
            background: #14532d;
            color: #86efac;
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            font-size: 14px;
            border-left: 4px solid #22c55e;
        }

        .message-error {
            background: #7f1d1d;
            color: #fca5a5;
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            font-size: 14px;
            border-left: 4px solid #ef4444;
        }

        .report-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 14px;
            gap: 10px;
            flex-wrap: wrap;
        }

        .tiktok-username {
            font-size: 19px;
            font-weight: bold;
            color: #38bdf8;
        }

        .category-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .cat-insult            { background: #7f1d1d; color: #fca5a5; }
        .cat-sexual_content    { background: #4a1d96; color: #c4b5fd; }
        .cat-terrorism         { background: #78350f; color: #fcd34d; }
        .cat-privacy_violation { background: #164e63; color: #67e8f9; }
        .cat-other             { background: #1e3a5f; color: #93c5fd; }

        .report-meta {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 12px;
        }

        .report-description {
            color: #cbd5e1;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 14px;
        }

        .report-link a {
            color: #38bdf8;
            font-size: 13px;
            text-decoration: none;
        }

        .report-link a:hover { text-decoration: underline; }

        .screenshot-preview {
            margin: 14px 0;
        }

        .screenshot-preview img {
            max-width: 100%;
            max-height: 220px;
            border-radius: 8px;
            border: 1px solid #334155;
        }

        .vote-counts {
            display: flex;
            gap: 20px;
            margin: 14px 0;
            font-size: 14px;
        }

        .vote-counts .confirms { color: #86efac; }
        .vote-counts .rejects  { color: #fca5a5; }

        .vote-buttons {
            display: flex;
            gap: 10px;
            margin-top: 14px;
        }

        .btn-confirm {
            flex: 1;
            padding: 12px;
            background: #14532d;
            color: #86efac;
            border: 1px solid #16a34a;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.2s;
            -webkit-appearance: none;
        }

        .btn-confirm:hover  { background: #16a34a; color: white; }
        .btn-confirm:active { background: #15803d; }

        .btn-reject {
            flex: 1;
            padding: 12px;
            background: #7f1d1d;
            color: #fca5a5;
            border: 1px solid #dc2626;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.2s;
            -webkit-appearance: none;
        }

        .btn-reject:hover  { background: #dc2626; color: white; }
        .btn-reject:active { background: #b91c1c; }

        .no-reports {
            text-align: center;
            padding: 50px 20px;
            color: #64748b;
        }

        .no-reports .icon { font-size: 44px; margin-bottom: 14px; }

        .no-reports h3 {
            font-size: 18px;
            margin-bottom: 8px;
            color: #94a3b8;
        }

        .no-reports p { font-size: 14px; }

        /* RESPONSIVE */
        @media (max-width: 480px) {
            nav { padding: 12px 16px; }
            nav .logo { font-size: 17px; }
            .container { margin: 20px auto; padding: 0 14px; }
            .report-card { padding: 18px 14px; }
            .tiktok-username { font-size: 16px; }
            .vote-buttons { flex-direction: column; gap: 8px; }
            .btn-confirm, .btn-reject { padding: 13px; font-size: 15px; }
            .vote-counts { font-size: 13px; gap: 14px; }
        }

        @media (max-width: 360px) {
            .report-card { padding: 14px 12px; }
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
        <h2>🗳️ Vote on Reports</h2>
        <p>Review reports submitted by the community. Confirm if the content is truly harmful, or reject if it seems false.</p>
    </div>

    <?php if ($message): ?>
        <div class="message-<?php echo $msg_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($reports->num_rows === 0): ?>
        <div class="no-reports">
            <div class="icon">✅</div>
            <h3>No pending reports</h3>
            <p>There are no reports waiting for your vote right now. Check back later.</p>
        </div>
    <?php else: ?>

        <?php while ($report = $reports->fetch_assoc()): ?>
        <div class="report-card">

            <div class="report-header">
                <div class="tiktok-username">@<?php echo htmlspecialchars($report['tiktok_username']); ?></div>
                <span class="category-badge cat-<?php echo $report['category']; ?>">
                    <?php echo str_replace('_', ' ', $report['category']); ?>
                </span>
            </div>

            <div class="report-meta">
                Reported by <strong><?php echo htmlspecialchars($report['reporter_name']); ?></strong>
                on <?php echo date('M d, Y', strtotime($report['created_at'])); ?>
            </div>

            <div class="report-description">
                <?php echo nl2br(htmlspecialchars($report['description'])); ?>
            </div>

            <?php if ($report['tiktok_link']): ?>
            <div class="report-link">
                🔗 <a href="<?php echo htmlspecialchars($report['tiktok_link']); ?>"
                      target="_blank" rel="noopener noreferrer">View TikTok Content</a>
            </div>
            <?php endif; ?>

            <?php if ($report['screenshot']): ?>
            <div class="screenshot-preview">
               <img src="view_evidence.php?report_id=<?php echo $report['id']; ?>"
     alt="Evidence screenshot" loading="lazy">
            </div>
            <?php endif; ?>

            <div class="vote-counts">
                <span class="confirms">✅ <?php echo $report['confirm_count']; ?> Confirmations</span>
                <span class="rejects">❌ <?php echo $report['reject_count']; ?> Rejections</span>
            </div>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                <div class="vote-buttons">
                    <button type="submit" name="vote" value="confirm" class="btn-confirm">
                        ✅ Confirm — This is harmful
                    </button>
                    <button type="submit" name="vote" value="reject" class="btn-reject">
                        ❌ Reject — This seems false
                    </button>
                </div>
            </form>

        </div>
        <?php endwhile; ?>

    <?php endif; ?>

</div>

</body>
</html>
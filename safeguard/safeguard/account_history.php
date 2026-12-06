<?php
require_once 'config.php';

$username = isset($_GET['username']) ? trim($_GET['username']) : '';
$username = ltrim($username, '@');

if (empty($username)) {
    header("Location: reports.php");
    exit();
}

// Get all reports for this username
$stmt = $conn->prepare("
    SELECT r.id, r.category, r.language, r.description, r.status, r.created_at, r.tiktok_link,
           u.username as reporter_name, u.country,
           (SELECT COUNT(*) FROM votes WHERE report_id = r.id AND vote = 'confirm') as confirm_count
    FROM reports r
    JOIN users u ON r.reporter_id = u.id
    WHERE r.tiktok_username = ?
    ORDER BY r.created_at DESC
");
$stmt->bind_param("s", $username);
$stmt->execute();
$history = $stmt->get_result();

if ($history->num_rows === 0) {
    $not_found = true;
} else {
    $not_found = false;
}

// Build stats from the results
$reports_data    = [];
$total_reports   = 0;
$confirmed_count = 0;
$categories_seen = [];

while ($row = $history->fetch_assoc()) {
    $reports_data[] = $row;
    $total_reports++;
    if (in_array($row['status'], ['confirmed', 'escalated'])) {
        $confirmed_count++;
    }
    if (!in_array($row['category'], $categories_seen)) {
        $categories_seen[] = $row['category'];
    }
}

$first_report_date = $total_reports > 0 ? $reports_data[$total_reports - 1]['created_at'] : null;
$last_report_date  = $total_reports > 0 ? $reports_data[0]['created_at'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title>@<?php echo htmlspecialchars($username); ?> — Account History — Safeguard</title>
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

        nav .nav-right a {
            text-decoration: none;
            font-size: 14px;
            color: #94a3b8;
        }

        nav .nav-right a:hover { color: #38bdf8; }

        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .account-header {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 28px;
            margin-bottom: 24px;
            text-align: center;
        }

        .account-header .username {
            font-size: 26px;
            font-weight: bold;
            color: #f1f5f9;
            margin-bottom: 8px;
        }

        .risk-badge {
            display: inline-block;
            padding: 6px 18px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 8px;
        }

        .risk-clean    { background: #14532d; color: #86efac; }
        .risk-watch    { background: #78350f; color: #fcd34d; }
        .risk-repeat   { background: #7f1d1d; color: #fca5a5; }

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
            padding: 20px 16px;
            text-align: center;
        }

        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #38bdf8;
        }

        .stat-card .label {
            color: #94a3b8;
            margin-top: 6px;
            font-size: 12px;
        }

        /* CATEGORIES */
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
            margin-bottom: 16px;
        }

        .category-tags {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .category-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .cat-insult            { background: #7f1d1d; color: #fca5a5; }
        .cat-sexual_content    { background: #4a1d96; color: #c4b5fd; }
        .cat-terrorism         { background: #78350f; color: #fcd34d; }
        .cat-privacy_violation { background: #164e63; color: #67e8f9; }
        .cat-other             { background: #1e3a5f; color: #93c5fd; }

        /* TIMELINE */
        .timeline-item {
            display: flex;
            gap: 14px;
            padding: 14px 0;
            border-bottom: 1px solid #334155;
        }

        .timeline-item:last-child { border-bottom: none; }

        .timeline-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-top: 6px;
            flex-shrink: 0;
        }

        .dot-confirmed  { background: #22c55e; }
        .dot-escalated  { background: #a78bfa; }
        .dot-pending    { background: #fbbf24; }
        .dot-rejected   { background: #ef4444; }

        .timeline-content { flex: 1; }

        .timeline-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 6px;
        }

        .timeline-date {
            font-size: 12px;
            color: #64748b;
        }

        .timeline-desc {
            font-size: 13px;
            color: #94a3b8;
            line-height: 1.5;
            margin-bottom: 6px;
        }

        .timeline-meta {
            font-size: 12px;
            color: #64748b;
        }

        .status-badge {
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .status-pending   { background: #78350f; color: #fcd34d; }
        .status-confirmed { background: #14532d; color: #86efac; }
        .status-rejected  { background: #7f1d1d; color: #fca5a5; }
        .status-escalated { background: #4a1d96; color: #c4b5fd; }

        .not-found {
            text-align: center;
            padding: 60px 20px;
            color: #64748b;
        }

        .not-found .icon { font-size: 48px; margin-bottom: 16px; }

        .back-link {
            display: inline-block;
            margin-top: 16px;
            color: #38bdf8;
            text-decoration: none;
            font-size: 14px;
        }

        .back-link:hover { text-decoration: underline; }

        @media (max-width: 480px) {
            .container { padding: 0 14px; }
            .stats { grid-template-columns: repeat(3, 1fr); gap: 10px; }
            .stat-card { padding: 14px 8px; }
            .stat-card .number { font-size: 24px; }
            .account-header .username { font-size: 20px; }
            .card { padding: 18px 14px; }
        }
    </style>
</head>
<body>

<nav>
    <div class="logo">🛡️ Safeguard</div>
    <div class="nav-right">
        <a href="reports.php">← All Reports</a>
    </div>
</nav>

<div class="container">

    <?php if ($not_found): ?>
        <div class="not-found">
            <div class="icon">🔍</div>
            <h3>No history found for @<?php echo htmlspecialchars($username); ?></h3>
            <p>This account has not been reported yet.</p>
            <a href="reports.php" class="back-link">← Back to all reports</a>
        </div>
    <?php else: ?>

        <?php
        // Determine risk level (display only — no logic stored, just calculated on the fly)
        if ($confirmed_count >= 5) {
            $risk_class = 'risk-repeat';
            $risk_label = '🔴 Repeat Offender';
        } elseif ($confirmed_count >= 2) {
            $risk_class = 'risk-watch';
            $risk_label = '🟡 Under Watch';
        } else {
            $risk_class = 'risk-clean';
            $risk_label = '🟢 Limited History';
        }
        ?>

        <div class="account-header">
            <div class="username">@<?php echo htmlspecialchars($username); ?></div>
            <div class="risk-badge <?php echo $risk_class; ?>"><?php echo $risk_label; ?></div>
        </div>

        <!-- STATS -->
        <div class="stats">
            <div class="stat-card">
                <div class="number"><?php echo $total_reports; ?></div>
                <div class="label">Total Reports</div>
            </div>
            <div class="stat-card">
                <div class="number"><?php echo $confirmed_count; ?></div>
                <div class="label">Confirmed Reports</div>
            </div>
            <div class="stat-card">
                <div class="number"><?php echo count($categories_seen); ?></div>
                <div class="label">Violation Types</div>
            </div>
        </div>

        <!-- CATEGORIES -->
        <div class="card">
            <h3>📂 Categories Reported Under</h3>
            <div class="category-tags">
                <?php foreach ($categories_seen as $cat): ?>
                    <span class="category-badge cat-<?php echo $cat; ?>">
                        <?php echo str_replace('_', ' ', $cat); ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- TIMELINE -->
        <div class="card">
            <h3>📅 Report Timeline (<?php echo date('M Y', strtotime($first_report_date)); ?> — <?php echo date('M Y', strtotime($last_report_date)); ?>)</h3>

            <?php foreach ($reports_data as $r): ?>
            <div class="timeline-item">
                <div class="timeline-dot dot-<?php echo $r['status']; ?>"></div>
                <div class="timeline-content">
                    <div class="timeline-top">
                        <span class="status-badge status-<?php echo $r['status']; ?>"><?php echo $r['status']; ?></span>
                        <span class="timeline-date"><?php echo date('M d, Y', strtotime($r['created_at'])); ?></span>
                    </div>
                    <div class="timeline-desc">
                        <?php echo htmlspecialchars(substr($r['description'], 0, 150)); ?>
                        <?php if (strlen($r['description']) > 150): ?>...<?php endif; ?>
                    </div>
                    <div class="timeline-meta">
                        <?php echo str_replace('_', ' ', $r['category']); ?>
                        · Language: <?php echo htmlspecialchars($r['language'] ?? 'N/A'); ?>
                        · ✅ <?php echo $r['confirm_count']; ?> confirmations
                        · Reported by <?php echo htmlspecialchars($r['reporter_name']); ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
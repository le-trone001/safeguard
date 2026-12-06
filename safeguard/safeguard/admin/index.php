<?php
require_once '../config.php';

// Only admins and moderators can access
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'moderator') {
    header("Location: ../dashboard.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success_msg = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {

    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $success_msg = "error:Invalid request. Please try again.";
    } else {
        $report_id  = intval($_POST['report_id']);
        $new_status = $_POST['new_status'];

        if (in_array($new_status, ['pending', 'confirmed', 'rejected', 'escalated'])) {
            $stmt = $conn->prepare("UPDATE reports SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $new_status, $report_id);
            $stmt->execute();
            $success_msg = "success:Status updated successfully!";
        }
    }
}

// Optional status filter for moderator panel
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$allowed_status = ['all', 'pending', 'confirmed', 'rejected', 'escalated'];
if (!in_array($status_filter, $allowed_status)) $status_filter = 'all';

// Pagination setup
$per_page = 20;
$page     = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;

// Build WHERE clause
$where = '';
if ($status_filter !== 'all') {
    $where = "WHERE r.status = '" . $conn->real_escape_string($status_filter) . "'";
}

// Count total rows
$total_rows = $conn->query("
    SELECT COUNT(*) as c FROM reports r $where
")->fetch_assoc()['c'];

$total_pages = max(1, ceil($total_rows / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

// Get paginated reports
$reports = $conn->query("
    SELECT r.id, r.tiktok_username, r.tiktok_link, r.category, r.language,
           r.description, r.screenshot, r.status, r.created_at,
           u.username as reporter_name, u.country,
           (SELECT COUNT(*) FROM votes WHERE report_id = r.id AND vote = 'confirm') as confirm_count,
           (SELECT COUNT(*) FROM votes WHERE report_id = r.id AND vote = 'reject')  as reject_count
    FROM reports r
    JOIN users u ON r.reporter_id = u.id
    $where
    ORDER BY r.created_at DESC
    LIMIT $per_page OFFSET $offset
");

// Stats (overall, not affected by filter)
$total_reports = $conn->query("SELECT COUNT(*) as c FROM reports")->fetch_assoc()['c'];
$confirmed     = $conn->query("SELECT COUNT(*) as c FROM reports WHERE status = 'confirmed'")->fetch_assoc()['c'];
$escalated     = $conn->query("SELECT COUNT(*) as c FROM reports WHERE status = 'escalated'")->fetch_assoc()['c'];
$total_users   = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];

// Helper to build pagination/filter links
function build_admin_url($page_num, $status_filter) {
    $params = ['page' => $page_num];
    if ($status_filter !== 'all') $params['status'] = $status_filter;
    return 'index.php?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Moderator Panel — Safeguard</title>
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
            font-size: 18px;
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
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-title { margin-bottom: 24px; }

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

        /* STATS */
        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: #1e293b;
            padding: 20px 16px;
            border-radius: 12px;
            text-align: center;
            border: 1px solid #334155;
        }

        .stat-card .number {
            font-size: 34px;
            font-weight: bold;
            color: #38bdf8;
        }

        .stat-card .label {
            color: #94a3b8;
            margin-top: 6px;
            font-size: 12px;
        }

        /* STATUS FILTER */
        .status-filters {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .status-filter-btn {
            text-decoration: none;
            padding: 7px 16px;
            border-radius: 20px;
            font-size: 13px;
            border: 1px solid #334155;
            color: #94a3b8;
            transition: all 0.2s;
            white-space: nowrap;
        }

        .status-filter-btn:hover {
            border-color: #38bdf8;
            color: #38bdf8;
        }

        .status-filter-btn.active {
            background: #38bdf8;
            color: #0f172a;
            border-color: #38bdf8;
            font-weight: bold;
        }

        /* TABLE */
        .table-wrapper { overflow-x: auto; -webkit-overflow-scrolling: touch; }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            min-width: 900px;
        }

        th {
            background: #1e293b;
            padding: 12px 14px;
            text-align: left;
            color: #94a3b8;
            font-weight: normal;
            border-bottom: 1px solid #334155;
            white-space: nowrap;
        }

        td {
            padding: 12px 14px;
            border-bottom: 1px solid #1e293b;
            vertical-align: top;
        }

        tr:hover td { background: #1e293b; }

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

        .category-badge {
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 11px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .cat-insult            { background: #7f1d1d; color: #fca5a5; }
        .cat-sexual_content    { background: #4a1d96; color: #c4b5fd; }
        .cat-terrorism         { background: #78350f; color: #fcd34d; }
        .cat-privacy_violation { background: #164e63; color: #67e8f9; }
        .cat-other             { background: #1e3a5f; color: #93c5fd; }

        .language-badge {
            background: #1e293b;
            color: #94a3b8;
            border: 1px solid #334155;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 11px;
            white-space: nowrap;
        }

        .vote-counts .c { color: #86efac; }
        .vote-counts .r { color: #fca5a5; }

        select.status-select {
            background: #0f172a;
            color: #f1f5f9;
            border: 1px solid #334155;
            border-radius: 6px;
            padding: 6px 10px;
            font-size: 12px;
            cursor: pointer;
            width: 100%;
        }

        .btn-update {
            background: #38bdf8;
            color: #0f172a;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 6px;
            width: 100%;
            transition: background 0.2s;
        }

        .btn-update:hover { background: #0ea5e9; }

        .btn-export {
            display: block;
            margin-top: 6px;
            text-align: center;
            text-decoration: none;
            background: #14532d;
            color: #86efac;
            border: 1px solid #16a34a;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            transition: all 0.2s;
        }

        .btn-export:hover { background: #16a34a; color: white; }

        .description-cell {
            max-width: 200px;
            color: #94a3b8;
            font-size: 12px;
        }

        .tiktok-link a {
            color: #38bdf8;
            text-decoration: none;
            font-size: 11px;
        }

        .tiktok-link a:hover { text-decoration: underline; }

        .screenshot-thumb img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #334155;
        }

        /* PAGINATION */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 26px;
            flex-wrap: wrap;
        }

        .page-link {
            text-decoration: none;
            padding: 9px 14px;
            border-radius: 8px;
            font-size: 14px;
            border: 1px solid #334155;
            color: #94a3b8;
            transition: all 0.2s;
            min-width: 38px;
            text-align: center;
        }

        .page-link:hover {
            border-color: #38bdf8;
            color: #38bdf8;
        }

        .page-link.active {
            background: #38bdf8;
            color: #0f172a;
            border-color: #38bdf8;
            font-weight: bold;
        }

        .page-link.disabled {
            opacity: 0.4;
            cursor: not-allowed;
            pointer-events: none;
        }

        .page-info {
            text-align: center;
            color: #64748b;
            font-size: 13px;
            margin-top: 12px;
        }

        /* MOBILE CARDS VIEW */
        .mobile-cards { display: none; }

        .report-mobile-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 16px;
        }

        .mobile-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
            gap: 8px;
            flex-wrap: wrap;
        }

        .mobile-username {
            font-size: 16px;
            font-weight: bold;
            color: #38bdf8;
        }

        .mobile-meta {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 8px;
        }

        .mobile-desc {
            font-size: 13px;
            color: #94a3b8;
            margin-bottom: 10px;
            line-height: 1.4;
        }

        .mobile-votes {
            display: flex;
            gap: 16px;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .mobile-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .mobile-actions select {
            flex: 1;
            background: #0f172a;
            color: #f1f5f9;
            border: 1px solid #334155;
            border-radius: 6px;
            padding: 8px 10px;
            font-size: 13px;
        }

        .mobile-actions .btn-update {
            width: auto;
            padding: 8px 14px;
            margin-top: 0;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .table-wrapper { display: none; }
            .mobile-cards  { display: block; }
            .stats { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .stat-card .number { font-size: 26px; }
            nav .logo { font-size: 15px; }
        }

        @media (max-width: 480px) {
            nav { padding: 12px 14px; }
            .container { padding: 0 14px; margin: 20px auto; }
            .stats { grid-template-columns: repeat(2, 1fr); gap: 10px; }
            .stat-card { padding: 14px 10px; }
            .page-link { padding: 8px 11px; font-size: 13px; }
        }
    </style>
</head>
<body>

<nav>
    <div class="logo">🛡️ Safeguard — Moderator</div>
    <div class="nav-right">
        <a href="users.php">👥 Manage Users</a>
        <a href="../dashboard.php">← Dashboard</a>
        <a href="../logout.php" class="logout">Log Out</a>
    </div>
</nav>

<div class="container">

    <div class="page-title">
        <h2>⚙️ Moderator Panel</h2>
        <p>Review all reports, update their status, and escalate confirmed cases.</p>
    </div>

    <?php if ($success_msg): ?>
        <?php list($type, $text) = explode(':', $success_msg, 2); ?>
        <div class="alert-<?php echo $type; ?>">
            <?php echo htmlspecialchars($text); ?>
        </div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="stats">
        <div class="stat-card">
            <div class="number"><?php echo $total_reports; ?></div>
            <div class="label">Total Reports</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo $confirmed; ?></div>
            <div class="label">Confirmed</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo $escalated; ?></div>
            <div class="label">Escalated</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo $total_users; ?></div>
            <div class="label">Users</div>
        </div>
    </div>

    <!-- STATUS FILTER -->
    <div class="status-filters">
        <a href="index.php" class="status-filter-btn <?php echo $status_filter==='all' ? 'active' : ''; ?>">All</a>
        <a href="index.php?status=pending" class="status-filter-btn <?php echo $status_filter==='pending' ? 'active' : ''; ?>">Pending</a>
        <a href="index.php?status=confirmed" class="status-filter-btn <?php echo $status_filter==='confirmed' ? 'active' : ''; ?>">Confirmed</a>
        <a href="index.php?status=escalated" class="status-filter-btn <?php echo $status_filter==='escalated' ? 'active' : ''; ?>">Escalated</a>
        <a href="index.php?status=rejected" class="status-filter-btn <?php echo $status_filter==='rejected' ? 'active' : ''; ?>">Rejected</a>
    </div>

    <!-- DESKTOP TABLE -->
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>TikTok Account</th>
                    <th>Category</th>
                    <th>Language</th>
                    <th>Description</th>
                    <th>Reporter</th>
                    <th>Votes</th>
                    <th>Screenshot</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $reports_data = [];
                while ($report = $reports->fetch_assoc()) {
                    $reports_data[] = $report;
                }
                foreach ($reports_data as $report):
                ?>
                <tr>
                    <td><?php echo $report['id']; ?></td>
                    <td>
                        <strong>@<?php echo htmlspecialchars($report['tiktok_username']); ?></strong>
                        <?php if ($report['tiktok_link']): ?>
                        <div class="tiktok-link">
                            <a href="<?php echo htmlspecialchars($report['tiktok_link']); ?>"
                               target="_blank" rel="noopener noreferrer">View ↗️</a>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="category-badge cat-<?php echo $report['category']; ?>">
                            <?php echo str_replace('_', ' ', $report['category']); ?>
                        </span>
                    </td>
                    <td>
                        <span class="language-badge">
                            <?php echo htmlspecialchars($report['language'] ?? 'N/A'); ?>
                        </span>
                    </td>
                    <td class="description-cell">
                        <?php echo nl2br(htmlspecialchars(substr($report['description'], 0, 100))); ?>
                        <?php if (strlen($report['description']) > 100): ?>...<?php endif; ?>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($report['reporter_name']); ?><br>
                        <small style="color:#64748b"><?php echo htmlspecialchars($report['country']); ?></small>
                    </td>
                    <td class="vote-counts">
                        <span class="c">✅ <?php echo $report['confirm_count']; ?></span><br>
                        <span class="r">❌ <?php echo $report['reject_count']; ?></span>
                    </td>
                    <td class="screenshot-thumb">
                        <?php if ($report['screenshot']): ?>
                            <a href="../view_evidence.php?report_id=<?php echo $report['id']; ?>" target="_blank">
                                <img src="../view_evidence.php?report_id=<?php echo $report['id']; ?>"
                                     alt="Screenshot" loading="lazy">
                            </a>
                        <?php else: ?>
                            <span style="color:#64748b;font-size:11px">None</span>
                        <?php endif; ?>
                    </td>
                    <td style="color:#64748b;font-size:12px;white-space:nowrap">
                        <?php echo date('M d, Y', strtotime($report['created_at'])); ?>
                    </td>
                    <td>
                        <span class="status-badge status-<?php echo $report['status']; ?>">
                            <?php echo $report['status']; ?>
                        </span>
                    </td>
                    <td style="min-width:130px">
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                            <select name="new_status" class="status-select">
                                <option value="pending"   <?php if($report['status']=='pending')   echo 'selected'; ?>>Pending</option>
                                <option value="confirmed" <?php if($report['status']=='confirmed') echo 'selected'; ?>>Confirmed</option>
                                <option value="rejected"  <?php if($report['status']=='rejected')  echo 'selected'; ?>>Rejected</option>
                                <option value="escalated" <?php if($report['status']=='escalated') echo 'selected'; ?>>Escalated</option>
                            </select>
                            <button type="submit" name="update_status" class="btn-update">Update</button>
                        </form>
                        <a href="export.php?id=<?php echo $report['id']; ?>" class="btn-export">
                            📄 Export PDF
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- MOBILE CARDS -->
    <div class="mobile-cards">
        <?php foreach ($reports_data as $report): ?>
        <div class="report-mobile-card">
            <div class="mobile-card-header">
                <div class="mobile-username">@<?php echo htmlspecialchars($report['tiktok_username']); ?></div>
                <span class="status-badge status-<?php echo $report['status']; ?>">
                    <?php echo $report['status']; ?>
                </span>
            </div>
            <div class="mobile-meta">
                <span class="category-badge cat-<?php echo $report['category']; ?>">
                    <?php echo str_replace('_', ' ', $report['category']); ?>
                </span>
                <span class="language-badge"><?php echo htmlspecialchars($report['language'] ?? 'N/A'); ?></span>
                <br>By <?php echo htmlspecialchars($report['reporter_name']); ?>
                · <?php echo date('M d, Y', strtotime($report['created_at'])); ?>
            </div>
            <div class="mobile-desc">
                <?php echo htmlspecialchars(substr($report['description'], 0, 120)); ?>
                <?php if (strlen($report['description']) > 120): ?>...<?php endif; ?>
            </div>
            <div class="mobile-votes">
                <span style="color:#86efac">✅ <?php echo $report['confirm_count']; ?> Confirms</span>
                <span style="color:#fca5a5">❌ <?php echo $report['reject_count']; ?> Rejects</span>
            </div>
            <?php if ($report['tiktok_link']): ?>
            <div style="margin-bottom:10px">
                <a href="<?php echo htmlspecialchars($report['tiktok_link']); ?>"
                   target="_blank" rel="noopener noreferrer"
                   style="color:#38bdf8;font-size:13px;text-decoration:none">
                    🔗 View TikTok Content ↗️
                </a>
            </div>
            <?php endif; ?>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                <div class="mobile-actions">
                    <select name="new_status">
                        <option value="pending"   <?php if($report['status']=='pending')   echo 'selected'; ?>>Pending</option>
                        <option value="confirmed" <?php if($report['status']=='confirmed') echo 'selected'; ?>>Confirmed</option>
                        <option value="rejected"  <?php if($report['status']=='rejected')  echo 'selected'; ?>>Rejected</option>
                        <option value="escalated" <?php if($report['status']=='escalated') echo 'selected'; ?>>Escalated</option>
                    </select>
                    <button type="submit" name="update_status" class="btn-update">Update</button>
                </div>
            </form>
            <a href="export.php?id=<?php echo $report['id']; ?>" class="btn-export" style="margin-top:8px">
                📄 Export PDF
            </a>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- PAGINATION -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <a href="<?php echo $page > 1 ? build_admin_url($page - 1, $status_filter) : '#'; ?>"
           class="page-link <?php echo $page <= 1 ? 'disabled' : ''; ?>">← Prev</a>

        <?php
        $start = max(1, $page - 2);
        $end   = min($total_pages, $page + 2);

        if ($start > 1) {
            echo '<a href="' . build_admin_url(1, $status_filter) . '" class="page-link">1</a>';
            if ($start > 2) echo '<span class="page-link disabled">...</span>';
        }

        for ($p = $start; $p <= $end; $p++):
        ?>
            <a href="<?php echo build_admin_url($p, $status_filter); ?>"
               class="page-link <?php echo $p === $page ? 'active' : ''; ?>">
                <?php echo $p; ?>
            </a>
        <?php endfor; ?>

        <?php
        if ($end < $total_pages) {
            if ($end < $total_pages - 1) echo '<span class="page-link disabled">...</span>';
            echo '<a href="' . build_admin_url($total_pages, $status_filter) . '" class="page-link">' . $total_pages . '</a>';
        }
        ?>

        <a href="<?php echo $page < $total_pages ? build_admin_url($page + 1, $status_filter) : '#'; ?>"
           class="page-link <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">Next →</a>
    </div>
    <div class="page-info">
        Page <?php echo $page; ?> of <?php echo $total_pages; ?> — <?php echo $total_rows; ?> total reports
    </div>
    <?php endif; ?>

</div>

</body>
</html>
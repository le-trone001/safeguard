<?php
require_once 'config.php';

// Validate filter
$filter = isset($_GET['category']) ? $_GET['category'] : 'all';
$allowed_filters = ['all', 'insult', 'sexual_content', 'terrorism', 'privacy_violation', 'other'];
if (!in_array($filter, $allowed_filters)) $filter = 'all';

// Search query
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search = htmlspecialchars(strip_tags($search));

// Pagination setup
$per_page    = 10;
$page        = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset      = ($page - 1) * $per_page;

// Build WHERE clause and params for both count and main query
$where  = "WHERE r.status IN ('confirmed', 'escalated')";
$params = [];
$types  = '';

if ($filter !== 'all') {
    $where   .= " AND r.category = ?";
    $params[] = $filter;
    $types   .= 's';
}

if (!empty($search)) {
    $where   .= " AND r.tiktok_username LIKE ?";
    $params[] = '%' . $search . '%';
    $types   .= 's';
}

// Count total matching rows (for pagination)
$count_sql = "
    SELECT COUNT(*) as total
    FROM reports r
    JOIN users u ON r.reporter_id = u.id
    $where
";
if (!empty($params)) {
    $count_stmt = $conn->prepare($count_sql);
    $count_stmt->bind_param($types, ...$params);
    $count_stmt->execute();
    $total_rows = $count_stmt->get_result()->fetch_assoc()['total'];
} else {
    $total_rows = $conn->query($count_sql)->fetch_assoc()['total'];
}

$total_pages = max(1, ceil($total_rows / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

// Main paginated query
$main_sql = "
    SELECT r.id, r.tiktok_username, r.tiktok_link, r.category,
           r.description, r.screenshot, r.status, r.created_at,
           u.username as reporter_name, u.country,
           (SELECT COUNT(*) FROM votes WHERE report_id = r.id AND vote = 'confirm') as confirm_count
    FROM reports r
    JOIN users u ON r.reporter_id = u.id
    $where
    ORDER BY r.created_at DESC
    LIMIT ? OFFSET ?
";

$main_params = $params;
$main_types  = $types . 'ii';
$main_params[] = $per_page;
$main_params[] = $offset;

$stmt = $conn->prepare($main_sql);
$stmt->bind_param($main_types, ...$main_params);
$stmt->execute();
$reports = $stmt->get_result();

// Get counts per category
$counts = [];
$cat_query = $conn->query("
    SELECT category, COUNT(*) as total
    FROM reports
    WHERE status IN ('confirmed','escalated')
    GROUP BY category
");
while ($row = $cat_query->fetch_assoc()) {
    $counts[$row['category']] = $row['total'];
}

$total_confirmed = $conn->query("
    SELECT COUNT(*) as c FROM reports WHERE status IN ('confirmed','escalated')
")->fetch_assoc()['c'];

// Helper to build pagination links keeping filters/search
function build_page_url($page_num, $filter, $search) {
    $params = ['page' => $page_num];
    if ($filter !== 'all') $params['category'] = $filter;
    if (!empty($search))   $params['search']   = $search;
    return 'reports.php?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Confirmed Reports — Safeguard</title>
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
            flex-wrap: wrap;
        }

        nav .nav-right a {
            text-decoration: none;
            font-size: 14px;
            color: #94a3b8;
            transition: color 0.2s;
        }

        nav .nav-right a:hover { color: #38bdf8; }

        nav .nav-right .btn {
            background: #38bdf8;
            color: #0f172a;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: bold;
            transition: background 0.2s;
            white-space: nowrap;
        }

        nav .nav-right .btn:hover { background: #0ea5e9; color: #0f172a; }

        .container {
            max-width: 900px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-title { margin-bottom: 24px; }

        .page-title h2 {
            font-size: 24px;
            color: #f1f5f9;
        }

        .page-title p {
            color: #94a3b8;
            margin-top: 6px;
            font-size: 14px;
            line-height: 1.5;
        }

        /* SEARCH BOX */
        .search-box {
            margin-bottom: 20px;
        }

        .search-form {
            display: flex;
            gap: 10px;
        }

        .search-input {
            flex: 1;
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid #334155;
            background: #1e293b;
            color: #f1f5f9;
            font-size: 15px;
            transition: border-color 0.2s;
            -webkit-appearance: none;
        }

        .search-input:focus {
            outline: none;
            border-color: #38bdf8;
            box-shadow: 0 0 0 3px rgba(56,189,248,0.15);
        }

        .search-input::placeholder { color: #64748b; }

        .search-btn {
            padding: 12px 20px;
            background: #38bdf8;
            color: #0f172a;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
            white-space: nowrap;
            -webkit-appearance: none;
        }

        .search-btn:hover  { background: #0ea5e9; }
        .search-btn:active { background: #0284c7; }

        .clear-search {
            padding: 12px 16px;
            background: transparent;
            color: #94a3b8;
            border: 1px solid #334155;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
        }

        .clear-search:hover {
            color: #f1f5f9;
            border-color: #94a3b8;
        }

        .search-result-info {
            font-size: 13px;
            color: #64748b;
            margin-top: 8px;
        }

        .search-result-info strong { color: #38bdf8; }

        /* STATS BAR */
        .stats-bar {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 18px 20px;
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            margin-bottom: 24px;
        }

        .stat-item { text-align: center; }

        .stat-item .number {
            font-size: 24px;
            font-weight: bold;
            color: #38bdf8;
        }

        .stat-item .label {
            font-size: 11px;
            color: #64748b;
            margin-top: 3px;
            line-height: 1.3;
        }

        /* FILTERS */
        .filters {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .filter-btn {
            text-decoration: none;
            padding: 7px 16px;
            border-radius: 20px;
            font-size: 13px;
            border: 1px solid #334155;
            color: #94a3b8;
            transition: all 0.2s;
            white-space: nowrap;
        }

        .filter-btn:hover {
            border-color: #38bdf8;
            color: #38bdf8;
        }

        .filter-btn.active {
            background: #38bdf8;
            color: #0f172a;
            border-color: #38bdf8;
            font-weight: bold;
        }

        /* REPORT CARDS */
        .report-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 22px;
            margin-bottom: 18px;
            transition: border-color 0.2s;
        }

        .report-card:hover { border-color: #475569; }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
            flex-wrap: wrap;
            gap: 8px;
        }

        .tiktok-username {
            font-size: 18px;
            font-weight: bold;
            color: #f1f5f9;
            text-decoration: none;
            transition: color 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .tiktok-username:hover {
            color: #38bdf8;
        }

        .tiktok-username .history-icon {
            font-size: 13px;
            opacity: 0.6;
        }

        .badges {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .category-badge {
            padding: 3px 10px;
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

        .status-badge {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .status-confirmed { background: #14532d; color: #86efac; }
        .status-escalated { background: #4a1d96; color: #c4b5fd; }

        .report-meta {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 10px;
        }

        .report-description {
            color: #cbd5e1;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 12px;
        }

        .screenshot-preview { margin: 12px 0; }

        .screenshot-preview img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
            border: 1px solid #334155;
            object-fit: cover;
        }

        .report-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            padding-top: 10px;
            border-top: 1px solid #334155;
        }

        .confirm-count {
            font-size: 13px;
            color: #86efac;
        }

        .tiktok-link a {
            color: #38bdf8;
            text-decoration: none;
            font-size: 13px;
        }

        .tiktok-link a:hover { text-decoration: underline; }

        /* NO REPORTS */
        .no-reports {
            text-align: center;
            padding: 50px 20px;
            color: #64748b;
        }

        .no-reports .icon { font-size: 44px; margin-bottom: 14px; }

        .no-reports h3 {
            font-size: 18px;
            color: #94a3b8;
            margin-bottom: 8px;
        }

        .no-reports p { font-size: 14px; }

        /* PAGINATION */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 30px;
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

        /* CTA */
        .report-cta {
            background: #1e293b;
            border: 1px dashed #334155;
            border-radius: 12px;
            padding: 28px 20px;
            text-align: center;
            margin-top: 28px;
        }

        .report-cta p {
            color: #94a3b8;
            margin-bottom: 14px;
            font-size: 14px;
        }

        .report-cta a {
            text-decoration: none;
            padding: 12px 26px;
            background: #38bdf8;
            color: #0f172a;
            font-weight: bold;
            border-radius: 8px;
            font-size: 15px;
            transition: background 0.2s;
            display: inline-block;
        }

        .report-cta a:hover { background: #0ea5e9; }

        /* RESPONSIVE */
        @media (max-width: 600px) {
            nav { padding: 12px 16px; }
            nav .logo { font-size: 17px; }
            .container { margin: 20px auto; padding: 0 14px; }

            .stats-bar {
                grid-template-columns: repeat(3, 1fr);
                gap: 8px;
                padding: 14px;
            }

            .stat-item .number { font-size: 20px; }
            .stat-item .label  { font-size: 10px; }

            .filters { gap: 6px; }
            .filter-btn { padding: 6px 12px; font-size: 12px; }

            .report-card { padding: 16px 14px; }
            .tiktok-username { font-size: 16px; }
            .report-description { font-size: 13px; }

            .search-input { font-size: 16px; }
            .search-btn { padding: 12px 14px; font-size: 13px; }

            .page-link { padding: 8px 11px; font-size: 13px; }
        }

        @media (max-width: 400px) {
            .stats-bar { grid-template-columns: repeat(2, 1fr); }
            nav .nav-right .btn { padding: 7px 12px; font-size: 13px; }
            .search-form { flex-wrap: wrap; }
            .search-input { width: 100%; }
        }
    </style>
</head>
<body>

<nav>
    <div class="logo">🛡️ Safeguard</div>
    <div class="nav-right">
        <a href="index.php">Home</a>
        <?php if (is_logged_in()): ?>
            <a href="dashboard.php">Dashboard</a>
            <a href="report.php" class="btn">🚨 Report</a>
        <?php else: ?>
            <a href="login.php">Log In</a>
            <a href="register.php" class="btn">Join Free</a>
        <?php endif; ?>
    </div>
</nav>

<div class="container">

    <div class="page-title">
        <h2>📋 Confirmed Reports</h2>
        <p>These TikTok accounts have been confirmed by the community as harmful. Evidence has been preserved for authorities.</p>
    </div>

    <!-- STATS -->
    <div class="stats-bar">
        <div class="stat-item">
            <div class="number"><?php echo $total_confirmed; ?></div>
            <div class="label">Total Confirmed</div>
        </div>
        <div class="stat-item">
            <div class="number"><?php echo isset($counts['insult']) ? $counts['insult'] : 0; ?></div>
            <div class="label">Insults</div>
        </div>
        <div class="stat-item">
            <div class="number"><?php echo isset($counts['sexual_content']) ? $counts['sexual_content'] : 0; ?></div>
            <div class="label">Sexual Content</div>
        </div>
        <div class="stat-item">
            <div class="number"><?php echo isset($counts['terrorism']) ? $counts['terrorism'] : 0; ?></div>
            <div class="label">Terrorism</div>
        </div>
        <div class="stat-item">
            <div class="number"><?php echo isset($counts['privacy_violation']) ? $counts['privacy_violation'] : 0; ?></div>
            <div class="label">Privacy</div>
        </div>
    </div>

    <!-- SEARCH BOX -->
    <div class="search-box">
        <form method="GET" action="" class="search-form">
            <?php if ($filter !== 'all'): ?>
                <input type="hidden" name="category" value="<?php echo htmlspecialchars($filter); ?>">
            <?php endif; ?>
            <input type="text"
                   name="search"
                   class="search-input"
                   placeholder="🔍 Search by TikTok username..."
                   value="<?php echo htmlspecialchars($search); ?>"
                   maxlength="100"
                   autocomplete="off">
            <button type="submit" class="search-btn">Search</button>
            <?php if (!empty($search)): ?>
                <a href="reports.php<?php echo $filter !== 'all' ? '?category=' . $filter : ''; ?>"
                   class="clear-search">✕ Clear</a>
            <?php endif; ?>
        </form>
        <?php if (!empty($search)): ?>
            <div class="search-result-info">
                Showing results for: <strong>"<?php echo htmlspecialchars($search); ?>"</strong>
                — <?php echo $total_rows; ?> result(s) found
            </div>
        <?php endif; ?>
    </div>

    <!-- FILTERS -->
    <div class="filters">
        <a href="reports.php<?php echo !empty($search) ? '?search=' . urlencode($search) : ''; ?>"
           class="filter-btn <?php if($filter==='all') echo 'active'; ?>">All</a>
        <a href="reports.php?category=insult<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
           class="filter-btn <?php if($filter==='insult') echo 'active'; ?>">😡 Insults</a>
        <a href="reports.php?category=sexual_content<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
           class="filter-btn <?php if($filter==='sexual_content') echo 'active'; ?>">🔞 Sexual</a>
        <a href="reports.php?category=terrorism<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
           class="filter-btn <?php if($filter==='terrorism') echo 'active'; ?>">⚠️ Terrorism</a>
        <a href="reports.php?category=privacy_violation<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
           class="filter-btn <?php if($filter==='privacy_violation') echo 'active'; ?>">🔓 Privacy</a>
        <a href="reports.php?category=other<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
           class="filter-btn <?php if($filter==='other') echo 'active'; ?>">Other</a>
    </div>

    <!-- REPORTS -->
    <?php if ($reports->num_rows === 0): ?>
        <div class="no-reports">
            <div class="icon">🔍</div>
            <?php if (!empty($search)): ?>
                <h3>No results found for "<?php echo htmlspecialchars($search); ?>"</h3>
                <p>Try searching with a different username.</p>
            <?php else: ?>
                <h3>No confirmed reports yet</h3>
                <p>Be the first to report harmful content in this category.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php while ($report = $reports->fetch_assoc()): ?>
        <div class="report-card">
            <div class="report-header">
                <a href="account_history.php?username=<?php echo urlencode($report['tiktok_username']); ?>"
                   class="tiktok-username">
                    @<?php echo htmlspecialchars($report['tiktok_username']); ?>
                    <span class="history-icon">📊 view history</span>
                </a>
                <div class="badges">
                    <span class="category-badge cat-<?php echo $report['category']; ?>">
                        <?php echo str_replace('_', ' ', $report['category']); ?>
                    </span>
                    <span class="status-badge status-<?php echo $report['status']; ?>">
                        <?php echo $report['status']; ?>
                    </span>
                </div>
            </div>

            <div class="report-meta">
                Reported by <strong><?php echo htmlspecialchars($report['reporter_name']); ?></strong>
                from <?php echo htmlspecialchars($report['country']); ?>
                — <?php echo date('M d, Y', strtotime($report['created_at'])); ?>
            </div>

            <div class="report-description">
                <?php echo nl2br(htmlspecialchars($report['description'])); ?>
            </div>

            <?php if ($report['screenshot'] && is_logged_in()): ?>
            <div class="screenshot-preview">
                <img src="view_evidence.php?report_id=<?php echo $report['id']; ?>"
                     alt="Evidence" loading="lazy">
            </div>
            <?php elseif ($report['screenshot']): ?>
            <div class="screenshot-preview" style="padding:16px;text-align:center;color:#64748b;font-size:13px;border:1px dashed #334155;border-radius:8px;">
                🔒 Screenshot available — <a href="login.php" style="color:#38bdf8;">log in</a> to view evidence
            </div>
            <?php endif; ?>

            <div class="report-footer">
                <div class="confirm-count">
                    ✅ <?php echo $report['confirm_count']; ?> community confirmations
                </div>
                <?php if ($report['tiktok_link']): ?>
                <div class="tiktok-link">
                    <a href="<?php echo htmlspecialchars($report['tiktok_link']); ?>"
                       target="_blank" rel="noopener noreferrer">
                        🔗 View TikTok Content ↗️
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>

        <!-- PAGINATION -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <a href="<?php echo $page > 1 ? build_page_url($page - 1, $filter, $search) : '#'; ?>"
               class="page-link <?php echo $page <= 1 ? 'disabled' : ''; ?>">← Prev</a>

            <?php
            $start = max(1, $page - 2);
            $end   = min($total_pages, $page + 2);

            if ($start > 1) {
                echo '<a href="' . build_page_url(1, $filter, $search) . '" class="page-link">1</a>';
                if ($start > 2) echo '<span class="page-link disabled">...</span>';
            }

            for ($p = $start; $p <= $end; $p++):
            ?>
                <a href="<?php echo build_page_url($p, $filter, $search); ?>"
                   class="page-link <?php echo $p === $page ? 'active' : ''; ?>">
                    <?php echo $p; ?>
                </a>
            <?php endfor; ?>

            <?php
            if ($end < $total_pages) {
                if ($end < $total_pages - 1) echo '<span class="page-link disabled">...</span>';
                echo '<a href="' . build_page_url($total_pages, $filter, $search) . '" class="page-link">' . $total_pages . '</a>';
            }
            ?>

            <a href="<?php echo $page < $total_pages ? build_page_url($page + 1, $filter, $search) : '#'; ?>"
               class="page-link <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">Next →</a>
        </div>
        <div class="page-info">
            Page <?php echo $page; ?> of <?php echo $total_pages; ?> — <?php echo $total_rows; ?> total reports
        </div>
        <?php endif; ?>

    <?php endif; ?>

    <!-- CTA -->
    <div class="report-cta">
        <p>Did you see something harmful on TikTok? Help protect your community.</p>
        <a href="<?php echo is_logged_in() ? 'report.php' : 'register.php'; ?>">
            🚨 Submit a Report
        </a>
    </div>

</div>

</body>
</html>
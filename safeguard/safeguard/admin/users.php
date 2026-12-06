<?php
require_once '../config.php';

// Only admins can access
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../dashboard.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success = '';
$error   = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Verify CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid request. Please try again.";

    } elseif (isset($_POST['ban_user'])) {
        $target_id = intval($_POST['user_id']);

        // Cannot ban yourself
        if ($target_id === $_SESSION['user_id']) {
            $error = "You cannot ban yourself!";
        } else {
            $stmt = $conn->prepare("UPDATE users SET is_banned = 1 WHERE id = ?");
            $stmt->bind_param("i", $target_id);
            $stmt->execute();
            $success = "User has been banned successfully!";
        }

    } elseif (isset($_POST['unban_user'])) {
        $target_id = intval($_POST['user_id']);
        $stmt = $conn->prepare("UPDATE users SET is_banned = 0 WHERE id = ?");
        $stmt->bind_param("i", $target_id);
        $stmt->execute();
        $success = "User has been unbanned successfully!";

    } elseif (isset($_POST['change_role'])) {
        $target_id = intval($_POST['user_id']);
        $new_role  = $_POST['new_role'];

        if ($target_id === $_SESSION['user_id']) {
            $error = "You cannot change your own role!";
        } elseif (in_array($new_role, ['user', 'moderator', 'admin'])) {
            $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->bind_param("si", $new_role, $target_id);
            $stmt->execute();
            $success = "User role updated successfully!";
        }
    }
}

// Get all users
$users = $conn->query("
    SELECT u.id, u.username, u.email, u.role, u.country,
           u.is_banned, u.created_at,
           (SELECT COUNT(*) FROM reports WHERE reporter_id = u.id) as report_count,
           (SELECT COUNT(*) FROM votes WHERE user_id = u.id) as vote_count
    FROM users u
    ORDER BY u.created_at DESC
");

$total_users    = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$banned_users   = $conn->query("SELECT COUNT(*) as c FROM users WHERE is_banned = 1")->fetch_assoc()['c'];
$admin_users    = $conn->query("SELECT COUNT(*) as c FROM users WHERE role = 'admin'")->fetch_assoc()['c'];
$mod_users      = $conn->query("SELECT COUNT(*) as c FROM users WHERE role = 'moderator'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title>Manage Users — Safeguard</title>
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
            font-size: 32px;
            font-weight: bold;
            color: #38bdf8;
        }

        .stat-card .label {
            color: #94a3b8;
            margin-top: 6px;
            font-size: 12px;
        }

        /* TABLE */
        .table-wrapper { overflow-x: auto; -webkit-overflow-scrolling: touch; }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            min-width: 700px;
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
            vertical-align: middle;
        }

        tr:hover td { background: #1e293b; }

        .role-badge {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .role-admin     { background: #4a1d96; color: #c4b5fd; }
        .role-moderator { background: #1e3a5f; color: #93c5fd; }
        .role-user      { background: #1e293b; color: #94a3b8; border: 1px solid #334155; }

        .banned-badge {
            background: #7f1d1d;
            color: #fca5a5;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .active-badge {
            background: #14532d;
            color: #86efac;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .action-btns {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .btn-ban {
            background: #7f1d1d;
            color: #fca5a5;
            border: 1px solid #dc2626;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-ban:hover { background: #dc2626; color: white; }

        .btn-unban {
            background: #14532d;
            color: #86efac;
            border: 1px solid #16a34a;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-unban:hover { background: #16a34a; color: white; }

        select.role-select {
            background: #0f172a;
            color: #f1f5f9;
            border: 1px solid #334155;
            border-radius: 6px;
            padding: 5px 8px;
            font-size: 12px;
            cursor: pointer;
        }

        .btn-role {
            background: #38bdf8;
            color: #0f172a;
            border: none;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-role:hover { background: #0ea5e9; }

        .you-badge {
            background: #38bdf8;
            color: #0f172a;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
            margin-left: 6px;
        }

        /* MOBILE CARDS */
        .mobile-cards { display: none; }

        .user-mobile-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 14px;
        }

        .mobile-user-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
            gap: 8px;
            flex-wrap: wrap;
        }

        .mobile-username {
            font-size: 15px;
            font-weight: bold;
            color: #f1f5f9;
        }

        .mobile-email {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 8px;
        }

        .mobile-stats {
            font-size: 12px;
            color: #94a3b8;
            margin-bottom: 10px;
        }

        .mobile-action-row {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 10px;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .table-wrapper { display: none; }
            .mobile-cards  { display: block; }
            .stats { grid-template-columns: repeat(2, 1fr); gap: 12px; }
        }

        @media (max-width: 480px) {
            nav { padding: 12px 14px; }
            nav .logo { font-size: 15px; }
            .container { padding: 0 14px; margin: 20px auto; }
            .stats { grid-template-columns: repeat(2, 1fr); gap: 10px; }
        }
    </style>
</head>
<body>

<nav>
    <div class="logo">🛡️ Safeguard — Users</div>
    <div class="nav-right">
        <a href="index.php">← Reports</a>
        <a href="../dashboard.php">Dashboard</a>
        <a href="../logout.php" class="logout">Log Out</a>
    </div>
</nav>

<div class="container">

    <div class="page-title">
        <h2>👥 Manage Users</h2>
        <p>Ban, unban and manage roles of all registered users.</p>
    </div>

    <?php if ($success): ?>
        <div class="alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="stats">
        <div class="stat-card">
            <div class="number"><?php echo $total_users; ?></div>
            <div class="label">Total Users</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo $banned_users; ?></div>
            <div class="label">Banned</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo $mod_users; ?></div>
            <div class="label">Moderators</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo $admin_users; ?></div>
            <div class="label">Admins</div>
        </div>
    </div>

    <?php
    $users_data = [];
    while ($u = $users->fetch_assoc()) {
        $users_data[] = $u;
    }
    ?>

    <!-- DESKTOP TABLE -->
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Country</th>
                    <th>Reports</th>
                    <th>Votes</th>
                    <th>Joined</th>
                    <th>Status</th>
                    <th>Role</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users_data as $u): ?>
                <tr>
                    <td style="color:#64748b"><?php echo $u['id']; ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($u['username']); ?></strong>
                        <?php if ($u['id'] == $_SESSION['user_id']): ?>
                            <span class="you-badge">YOU</span>
                        <?php endif; ?>
                    </td>
                    <td style="color:#64748b;font-size:12px"><?php echo htmlspecialchars($u['email']); ?></td>
                    <td style="color:#94a3b8"><?php echo htmlspecialchars($u['country']); ?></td>
                    <td style="color:#38bdf8;text-align:center"><?php echo $u['report_count']; ?></td>
                    <td style="color:#38bdf8;text-align:center"><?php echo $u['vote_count']; ?></td>
                    <td style="color:#64748b;font-size:12px;white-space:nowrap">
                        <?php echo date('M d, Y', strtotime($u['created_at'])); ?>
                    </td>
                    <td>
                        <?php if ($u['is_banned']): ?>
                            <span class="banned-badge">Banned</span>
                        <?php else: ?>
                            <span class="active-badge">Active</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="role-badge role-<?php echo $u['role']; ?>">
                            <?php echo $u['role']; ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <div class="action-btns">
                            <!-- Ban / Unban -->
                            <form method="POST" action="" style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <?php if ($u['is_banned']): ?>
                                    <button type="submit" name="unban_user" class="btn-unban">Unban</button>
                                <?php else: ?>
                                    <button type="submit" name="ban_user" class="btn-ban">Ban</button>
                                <?php endif; ?>
                            </form>

                            <!-- Change Role -->
                            <form method="POST" action="" style="display:inline;display:flex;gap:4px;align-items:center">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <select name="new_role" class="role-select">
                                    <option value="user"      <?php if($u['role']==='user')      echo 'selected'; ?>>User</option>
                                    <option value="moderator" <?php if($u['role']==='moderator') echo 'selected'; ?>>Moderator</option>
                                    <option value="admin"     <?php if($u['role']==='admin')     echo 'selected'; ?>>Admin</option>
                                </select>
                                <button type="submit" name="change_role" class="btn-role">Set</button>
                            </form>
                        </div>
                        <?php else: ?>
                            <span style="color:#64748b;font-size:12px">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- MOBILE CARDS -->
    <div class="mobile-cards">
        <?php foreach ($users_data as $u): ?>
        <div class="user-mobile-card">
            <div class="mobile-user-header">
                <div>
                    <div class="mobile-username">
                        <?php echo htmlspecialchars($u['username']); ?>
                        <?php if ($u['id'] == $_SESSION['user_id']): ?>
                            <span class="you-badge">YOU</span>
                        <?php endif; ?>
                    </div>
                    <div class="mobile-email"><?php echo htmlspecialchars($u['email']); ?></div>
                </div>
                <div style="display:flex;gap:6px;flex-wrap:wrap">
                    <span class="role-badge role-<?php echo $u['role']; ?>"><?php echo $u['role']; ?></span>
                    <?php if ($u['is_banned']): ?>
                        <span class="banned-badge">Banned</span>
                    <?php else: ?>
                        <span class="active-badge">Active</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="mobile-stats">
                📍 <?php echo htmlspecialchars($u['country']); ?> &nbsp;·&nbsp;
                🚨 <?php echo $u['report_count']; ?> reports &nbsp;·&nbsp;
                🗳️ <?php echo $u['vote_count']; ?> votes &nbsp;·&nbsp;
                📅 <?php echo date('M Y', strtotime($u['created_at'])); ?>
            </div>

            <?php if ($u['id'] != $_SESSION['user_id']): ?>
            <div class="mobile-action-row">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                    <?php if ($u['is_banned']): ?>
                        <button type="submit" name="unban_user" class="btn-unban">✅ Unban</button>
                    <?php else: ?>
                        <button type="submit" name="ban_user" class="btn-ban">🚫 Ban</button>
                    <?php endif; ?>
                </form>

                <form method="POST" action="" style="display:flex;gap:6px;align-items:center">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                    <select name="new_role" class="role-select">
                        <option value="user"      <?php if($u['role']==='user')      echo 'selected'; ?>>User</option>
                        <option value="moderator" <?php if($u['role']==='moderator') echo 'selected'; ?>>Moderator</option>
                        <option value="admin"     <?php if($u['role']==='admin')     echo 'selected'; ?>>Admin</option>
                    </select>
                    <button type="submit" name="change_role" class="btn-role">Set</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

</div>

</body>
</html>
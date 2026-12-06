<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <meta name="description" content="Safeguard — Community-driven platform to report and stop TikTok harassment in Mali and Ghana.">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Safeguard — Protect Your Community</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            background: #0f172a;
            color: #f1f5f9;
        }

        /* NAV */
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

        nav .nav-links {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        nav .nav-links a {
            text-decoration: none;
            font-size: 14px;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.2s;
            white-space: nowrap;
        }

        nav .nav-links .btn-login {
            color: #94a3b8;
            border: 1px solid #334155;
        }

        nav .nav-links .btn-login:hover {
            color: #f1f5f9;
            border-color: #94a3b8;
        }

        nav .nav-links .btn-register {
            background: #38bdf8;
            color: #0f172a;
            font-weight: bold;
        }

        nav .nav-links .btn-register:hover { background: #0ea5e9; }

        /* HERO */
        .hero {
            text-align: center;
            padding: 80px 20px 70px;
        }

        .hero .tag {
            display: inline-block;
            background: #1e3a5f;
            color: #38bdf8;
            padding: 6px 18px;
            border-radius: 20px;
            font-size: 13px;
            margin-bottom: 22px;
        }

        .hero h1 {
            font-size: 46px;
            line-height: 1.2;
            margin-bottom: 18px;
            color: #f1f5f9;
        }

        .hero h1 span { color: #38bdf8; }

        .hero p {
            font-size: 17px;
            color: #94a3b8;
            max-width: 580px;
            margin: 0 auto 32px;
            line-height: 1.7;
        }

        .hero-buttons {
            display: flex;
            gap: 14px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .hero-buttons a {
            text-decoration: none;
            padding: 13px 28px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            transition: all 0.2s;
            display: inline-block;
        }

        .btn-primary {
            background: #38bdf8;
            color: #0f172a;
        }

        .btn-primary:hover  { background: #0ea5e9; }
        .btn-primary:active { background: #0284c7; }

        .btn-secondary {
            background: transparent;
            color: #94a3b8;
            border: 1px solid #334155;
        }

        .btn-secondary:hover {
            color: #f1f5f9;
            border-color: #94a3b8;
        }

        /* STATS */
        .stats-row {
            display: flex;
            justify-content: center;
            gap: 40px;
            padding: 40px 20px;
            background: #1e293b;
            border-top: 1px solid #334155;
            border-bottom: 1px solid #334155;
            flex-wrap: wrap;
        }

        .stat-item { text-align: center; }

        .stat-item .number {
            font-size: 32px;
            font-weight: bold;
            color: #38bdf8;
        }

        .stat-item .label {
            font-size: 13px;
            color: #64748b;
            margin-top: 4px;
        }

        /* SECTIONS */
        .section {
            padding: 70px 20px;
            max-width: 1000px;
            margin: 0 auto;
        }

        .section-title {
            text-align: center;
            margin-bottom: 44px;
        }

        .section-title h2 {
            font-size: 28px;
            color: #f1f5f9;
            margin-bottom: 8px;
        }

        .section-title p {
            color: #94a3b8;
            font-size: 15px;
        }

        /* STEPS */
        .steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .step-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 26px 20px;
            text-align: center;
            transition: border-color 0.2s;
        }

        .step-card:hover { border-color: #38bdf8; }

        .step-card .step-icon {
            font-size: 36px;
            margin-bottom: 14px;
        }

        .step-card h3 {
            font-size: 16px;
            margin-bottom: 8px;
            color: #f1f5f9;
        }

        .step-card p {
            font-size: 13px;
            color: #94a3b8;
            line-height: 1.6;
        }

        /* CATEGORIES */
        .categories {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
        }

        .cat-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 22px;
            text-align: center;
            transition: border-color 0.2s;
        }

        .cat-card:hover { border-color: #475569; }

        .cat-card .icon { font-size: 30px; margin-bottom: 10px; }

        .cat-card h3 {
            font-size: 14px;
            color: #f1f5f9;
            margin-bottom: 6px;
        }

        .cat-card p {
            font-size: 12px;
            color: #94a3b8;
            line-height: 1.5;
        }

        /* CTA */
        .cta {
            background: #1e293b;
            border-top: 1px solid #334155;
            text-align: center;
            padding: 70px 20px;
        }

        .cta h2 {
            font-size: 28px;
            margin-bottom: 14px;
            color: #f1f5f9;
        }

        .cta p {
            color: #94a3b8;
            margin-bottom: 28px;
            font-size: 15px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.6;
        }

        .cta a {
            text-decoration: none;
            padding: 14px 36px;
            background: #38bdf8;
            color: #0f172a;
            font-size: 16px;
            font-weight: bold;
            border-radius: 8px;
            display: inline-block;
            transition: background 0.2s;
        }

        .cta a:hover  { background: #0ea5e9; }
        .cta a:active { background: #0284c7; }

        /* FOOTER */
        footer {
            background: #0f172a;
            border-top: 1px solid #1e293b;
            text-align: center;
            padding: 24px 20px;
            color: #475569;
            font-size: 13px;
            line-height: 1.6;
        }

        footer a {
            color: #64748b;
            text-decoration: none;
        }

        footer a:hover { color: #38bdf8; }

        /* RESPONSIVE */
        @media (max-width: 600px) {
            nav { padding: 12px 16px; }
            nav .logo { font-size: 17px; }

            .hero { padding: 50px 16px 50px; }
            .hero h1 { font-size: 28px; }
            .hero p { font-size: 15px; }
            .hero-buttons a { padding: 12px 20px; font-size: 14px; }

            .stats-row { gap: 24px; padding: 28px 16px; }
            .stat-item .number { font-size: 26px; }

            .section { padding: 50px 16px; }
            .section-title h2 { font-size: 22px; }

            .steps { grid-template-columns: 1fr 1fr; gap: 12px; }
            .step-card { padding: 18px 14px; }
            .step-card .step-icon { font-size: 28px; }
            .step-card h3 { font-size: 14px; }

            .categories { grid-template-columns: 1fr 1fr; gap: 12px; }
            .cat-card { padding: 16px 12px; }

            .cta { padding: 50px 16px; }
            .cta h2 { font-size: 22px; }
            .cta a { padding: 13px 28px; font-size: 15px; }
        }

        @media (max-width: 360px) {
            .hero h1 { font-size: 24px; }
            .steps { grid-template-columns: 1fr; }
            .categories { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>

<!-- NAV -->
<nav>
    <div class="logo">🛡️ Safeguard</div>
    <div class="nav-links">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="dashboard.php" class="btn-register">Go to Dashboard</a>
        <?php else: ?>
            <a href="login.php" class="btn-login">Log In</a>
            <a href="register.php" class="btn-register">Join Free</a>
        <?php endif; ?>
    </div>
</nav>

<!-- HERO -->
<div class="hero">
    <div class="tag">🌍 Built for Mali & Ghana</div>
    <h1>Protect Your Community<br>from <span>Online Harassment</span></h1>
    <p>Safeguard is a community-driven platform where citizens report harmful TikTok content — insults, sexual content, terrorism, and privacy violations — so we can take action together.</p>
    <div class="hero-buttons">
        <a href="register.php" class="btn-primary">🛡️ Join Safeguard — Free</a>
        <a href="reports.php" class="btn-secondary">View Reports</a>
    </div>
</div>

<!-- STATS -->
<?php
$total_reports  = $conn->query("SELECT COUNT(*) as c FROM reports")->fetch_assoc()['c'];
$total_confirmed = $conn->query("SELECT COUNT(*) as c FROM reports WHERE status IN ('confirmed','escalated')")->fetch_assoc()['c'];
$total_users    = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
?>
<div class="stats-row">
    <div class="stat-item">
        <div class="number"><?php echo $total_users; ?>+</div>
        <div class="label">Community Members</div>
    </div>
    <div class="stat-item">
        <div class="number"><?php echo $total_reports; ?>+</div>
        <div class="label">Reports Submitted</div>
    </div>
    <div class="stat-item">
        <div class="number"><?php echo $total_confirmed; ?>+</div>
        <div class="label">Accounts Confirmed</div>
    </div>
    <div class="stat-item">
        <div class="number">2</div>
        <div class="label">Countries Protected</div>
    </div>
</div>

<!-- HOW IT WORKS -->
<div class="section">
    <div class="section-title">
        <h2>How It Works</h2>
        <p>Four simple steps to stop online harassment</p>
    </div>
    <div class="steps">
        <div class="step-card">
            <div class="step-icon">👁️</div>
            <h3>1. You See It</h3>
            <p>You spot harmful content on TikTok — an insult, sexual content, or a privacy violation.</p>
        </div>
        <div class="step-card">
            <div class="step-icon">🚨</div>
            <h3>2. You Report It</h3>
            <p>Submit a report with the TikTok link, category, description and screenshot as evidence.</p>
        </div>
        <div class="step-card">
            <div class="step-icon">🗳️</div>
            <h3>3. Community Votes</h3>
            <p>Other members confirm or reject the report. When enough confirm, it gets escalated.</p>
        </div>
        <div class="step-card">
            <div class="step-icon">⚖️</div>
            <h3>4. Action Is Taken</h3>
            <p>Confirmed reports are sent to TikTok and authorities with full evidence packages.</p>
        </div>
    </div>
</div>

<!-- CATEGORIES -->
<div class="section" style="padding-top:0">
    <div class="section-title">
        <h2>What We Fight Against</h2>
        <p>Safeguard protects your community from these types of harmful content</p>
    </div>
    <div class="categories">
        <div class="cat-card">
            <div class="icon">😡</div>
            <h3>Insults & Harassment</h3>
            <p>Insulting people's mothers, fathers, and families publicly</p>
        </div>
        <div class="cat-card">
            <div class="icon">🔞</div>
            <h3>Sexual Content</h3>
            <p>Indecent exposure that corrupts the youth and future generation</p>
        </div>
        <div class="cat-card">
            <div class="icon">⚠️</div>
            <h3>Terrorism & Illegal</h3>
            <p>Terrorists using TikTok live to spread fear and illegal content</p>
        </div>
        <div class="cat-card">
            <div class="icon">🔓</div>
            <h3>Privacy Violations</h3>
            <p>Exposing people's private information and secrets publicly</p>
        </div>
    </div>
</div>

<!-- CTA -->
<div class="cta">
    <h2>Ready to Protect Your Community?</h2>
    <p>Join citizens in Mali and Ghana fighting online harassment together.</p>
    <a href="register.php">🛡️ Create Your Free Account</a>
</div>

<!-- FOOTER -->
<footer>
    <p>🛡️ Safeguard — Built for Mali & Ghana — Fighting online harassment together</p>
    <p style="margin-top:8px">
        <a href="login.php">Log In</a> &nbsp;·&nbsp;
        <a href="register.php">Register</a> &nbsp;·&nbsp;
        <a href="reports.php">View Reports</a>
    </p>
</footer>

</body>
</html>
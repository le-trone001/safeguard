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

$error   = '';
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid request. Please try again.";

    } elseif (!check_rate_limit('report', 5, 300)) {
        $error = "Too many reports. Please wait 5 minutes.";

    } else {

        $tiktok_username = trim($_POST['tiktok_username']);
        $tiktok_link     = trim($_POST['tiktok_link']);
        $category        = $_POST['category'];
        $language        = $_POST['language'];
        $description     = trim($_POST['description']);
        $is_live         = isset($_POST['is_live']) ? 1 : 0;

        // Validation
        if (empty($tiktok_username) || empty($category)) {
            $error = "Please fill in the TikTok username and category.";

        } elseif (strlen($tiktok_username) > 100) {
            $error = "TikTok username is too long.";

        } elseif (empty($tiktok_link)) {
            $error = "Please provide the TikTok video link as evidence.";

        } elseif (!filter_var($tiktok_link, FILTER_VALIDATE_URL)) {
            $error = "Please enter a valid TikTok URL.";

        } elseif (!in_array($category, ['insult', 'sexual_content', 'terrorism', 'privacy_violation', 'other'])) {
            $error = "Please select a valid category.";

        } elseif (!in_array($language, ['French', 'English', 'Bambara', 'Dioula', 'Twi', 'Hausa', 'Other'])) {
            $error = "Please select a valid language.";

        } elseif (strlen($description) > 1000) {
            $error = "Description is too long. Maximum 1000 characters.";

        } else {

            // Auto description if empty
            if (empty($description)) {
                $auto_descriptions = [
                    'insult'            => 'This account was reported for insulting and harassing people.',
                    'sexual_content'    => 'This account was reported for posting sexual or indecent content.',
                    'terrorism'         => 'This account was reported for posting terrorist or illegal content.',
                    'privacy_violation' => 'This account was reported for exposing someone\'s private information.',
                    'other'             => 'This account was reported for harmful content on TikTok.',
                ];
                $description = $auto_descriptions[$category];
            }

            // Handle screenshot upload — SECURE PRIVATE STORAGE
            $screenshot = '';
            if (isset($_FILES['screenshot']) && $_FILES['screenshot']['error'] === UPLOAD_ERR_OK) {

                // Only allow PNG, JPG, JPEG (per security requirement)
                $allowed_types = ['image/jpeg', 'image/png'];
                $max_size      = 5 * 1024 * 1024; // 5MB

                $file_type = mime_content_type($_FILES['screenshot']['tmp_name']);
                $file_size = $_FILES['screenshot']['size'];
                $file_ext  = strtolower(pathinfo($_FILES['screenshot']['name'], PATHINFO_EXTENSION));
                $allowed_exts = ['jpg', 'jpeg', 'png'];

                if (!in_array($file_type, $allowed_types)) {
                    $error = "Screenshot must be a JPG or PNG image.";
                } elseif ($file_size > $max_size) {
                    $error = "Screenshot must be smaller than 5MB.";
                } elseif (!in_array($file_ext, $allowed_exts)) {
                    $error = "Invalid file extension. Only JPG, JPEG and PNG allowed.";
                } else {
                    // Store OUTSIDE the public web root
                    $upload_dir = __DIR__ . '/../safeguard_private_uploads/';
                    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

                    // Fully randomized filename — never store original name
                    $screenshot = 'evidence_' . bin2hex(random_bytes(8)) . '.' . $file_ext;
                    move_uploaded_file($_FILES['screenshot']['tmp_name'], $upload_dir . $screenshot);
                }
            }

            if (empty($error)) {
                $stmt = $conn->prepare("INSERT INTO reports (reporter_id, tiktok_username, tiktok_link, category, language, description, screenshot, is_live) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issssssi", $user_id, $tiktok_username, $tiktok_link, $category, $language, $description, $screenshot, $is_live);

                if ($stmt->execute()) {
                    if ($is_live) {
                        header("Location: dashboard.php?reported=1&live=1");
                    } else {
                        header("Location: dashboard.php?reported=1");
                    }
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
    <title>Report — Safeguard</title>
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
        }

        nav .nav-right .logout:hover {
            background: #f87171;
            color: #0f172a;
        }

        .container {
            max-width: 600px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-title {
            margin-bottom: 24px;
            text-align: center;
        }

        .page-title h2 {
            font-size: 26px;
            color: #f1f5f9;
            margin-bottom: 6px;
        }

        .page-title p {
            color: #94a3b8;
            font-size: 14px;
        }

        .card {
            background: #1e293b;
            padding: 30px;
            border-radius: 12px;
            border: 1px solid #334155;
        }

        .form-group { margin-bottom: 22px; }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            color: #cbd5e1;
            font-weight: bold;
        }

        label .required { color: #f87171; margin-left: 3px; }

        label .optional {
            color: #64748b;
            font-size: 12px;
            font-weight: normal;
            margin-left: 6px;
        }

        input[type="text"],
        input[type="url"],
        input[type="file"],
        select,
        textarea {
            width: 100%;
            padding: 13px 14px;
            border-radius: 8px;
            border: 1px solid #334155;
            background: #0f172a;
            color: #f1f5f9;
            font-size: 15px;
            font-family: Arial, sans-serif;
            transition: border-color 0.2s;
            -webkit-appearance: none;
        }

        input[type="file"] {
            padding: 10px;
            cursor: pointer;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #38bdf8;
            box-shadow: 0 0 0 3px rgba(56,189,248,0.15);
        }

        select option { background: #1e293b; }

        textarea { resize: vertical; min-height: 100px; }

        .hint {
            font-size: 12px;
            color: #64748b;
            margin-top: 6px;
            line-height: 1.4;
        }

        /* CATEGORY GRID */
        .category-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .category-item { display: none; }

        .category-label {
            display: block;
            background: #0f172a;
            border: 2px solid #334155;
            border-radius: 10px;
            padding: 14px 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
        }

        .category-label .cat-icon { font-size: 26px; margin-bottom: 6px; }
        .category-label .cat-name { font-size: 12px; color: #94a3b8; }

        .category-item:checked + .category-label {
            border-color: #38bdf8;
            background: #1e3a5f;
        }

        .category-item:checked + .category-label .cat-name {
            color: #38bdf8;
            font-weight: bold;
        }

        /* LIVE BOX */
        .live-box {
            background: #450a0a;
            border: 2px solid #dc2626;
            border-radius: 10px;
            padding: 16px;
            display: flex;
            align-items: center;
            gap: 14px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .live-box:hover { background: #5a0e0e; }

        .live-box input[type="checkbox"] {
            width: 22px;
            height: 22px;
            cursor: pointer;
            flex-shrink: 0;
            accent-color: #dc2626;
        }

        .live-box .live-text {
            color: #fca5a5;
            font-size: 15px;
            font-weight: bold;
        }

        .live-box .live-sub {
            color: #94a3b8;
            font-size: 12px;
            margin-top: 4px;
        }

        button[type="submit"] {
            width: 100%;
            padding: 15px;
            background: #ef4444;
            color: white;
            font-size: 17px;
            font-weight: bold;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            margin-top: 6px;
            transition: background 0.2s;
            -webkit-appearance: none;
        }

        button[type="submit"]:hover  { background: #dc2626; }
        button[type="submit"]:active { background: #b91c1c; }

        .error {
            background: #7f1d1d;
            color: #fca5a5;
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #ef4444;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 18px;
            color: #94a3b8;
            text-decoration: none;
            font-size: 14px;
        }

        .back-link:hover { color: #38bdf8; }

        /* RESPONSIVE */
        @media (max-width: 480px) {
            nav { padding: 12px 16px; }
            nav .logo { font-size: 17px; }
            .container { margin: 20px auto; padding: 0 14px; }
            .card { padding: 22px 16px; }
            .page-title h2 { font-size: 22px; }
            .category-grid { grid-template-columns: 1fr 1fr; gap: 8px; }
            .category-label { padding: 12px 8px; }
            .category-label .cat-icon { font-size: 22px; }
            .category-label .cat-name { font-size: 11px; }
            input[type="text"],
            input[type="url"],
            select,
            textarea { font-size: 16px; }
            button[type="submit"] { font-size: 16px; padding: 14px; }
        }

        @media (max-width: 360px) {
            .card { padding: 18px 12px; }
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
        <h2>🚨 Report an Account</h2>
        <p>It only takes 30 seconds. Help protect your community.</p>
    </div>

    <div class="card">

        <?php if ($error): ?>
            <div class="error">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">

            <!-- CSRF Protection -->
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

            <div class="form-group">
                <label for="tiktok_username">TikTok Username <span class="required">*</span></label>
                <input type="text" name="tiktok_username" id="tiktok_username"
                       placeholder="e.g. @badaccount"
                       maxlength="100"
                       value="<?php echo isset($_POST['tiktok_username']) ? htmlspecialchars($_POST['tiktok_username']) : ''; ?>"
                       required>
            </div>

            <div class="form-group">
                <label for="tiktok_link">TikTok Video Link <span class="required">*</span></label>
                <input type="url" name="tiktok_link" id="tiktok_link"
                       placeholder="https://www.tiktok.com/@username/video/..."
                       maxlength="500"
                       value="<?php echo isset($_POST['tiktok_link']) ? htmlspecialchars($_POST['tiktok_link']) : ''; ?>">
                <div class="hint">📎 On TikTok, click Share → Copy Link and paste it here</div>
            </div>

            <div class="form-group">
                <label>What did they do? <span class="required">*</span></label>
                <div class="category-grid">
                    <div>
                        <input class="category-item" type="radio" name="category" id="cat1" value="insult" required>
                        <label class="category-label" for="cat1">
                            <div class="cat-icon">😡</div>
                            <div class="cat-name">Insult / Harassment</div>
                        </label>
                    </div>
                    <div>
                        <input class="category-item" type="radio" name="category" id="cat2" value="sexual_content">
                        <label class="category-label" for="cat2">
                            <div class="cat-icon">🔞</div>
                            <div class="cat-name">Sexual Content</div>
                        </label>
                    </div>
                    <div>
                        <input class="category-item" type="radio" name="category" id="cat3" value="terrorism">
                        <label class="category-label" for="cat3">
                            <div class="cat-icon">⚠️</div>
                            <div class="cat-name">Terrorism / Illegal</div>
                        </label>
                    </div>
                    <div>
                        <input class="category-item" type="radio" name="category" id="cat4" value="privacy_violation">
                        <label class="category-label" for="cat4">
                            <div class="cat-icon">🔓</div>
                            <div class="cat-name">Privacy Violation</div>
                        </label>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="language">What language was used? <span class="required">*</span></label>
                <select name="language" id="language" required>
                    <option value="">-- Select language --</option>
                    <option value="French"  <?php if(isset($_POST['language']) && $_POST['language']=='French')  echo 'selected'; ?>>French</option>
                    <option value="English" <?php if(isset($_POST['language']) && $_POST['language']=='English') echo 'selected'; ?>>English</option>
                    <option value="Bambara" <?php if(isset($_POST['language']) && $_POST['language']=='Bambara') echo 'selected'; ?>>Bambara</option>
                    <option value="Dioula"  <?php if(isset($_POST['language']) && $_POST['language']=='Dioula')  echo 'selected'; ?>>Dioula</option>
                    <option value="Twi"     <?php if(isset($_POST['language']) && $_POST['language']=='Twi')     echo 'selected'; ?>>Twi</option>
                    <option value="Hausa"   <?php if(isset($_POST['language']) && $_POST['language']=='Hausa')   echo 'selected'; ?>>Hausa</option>
                    <option value="Other"   <?php if(isset($_POST['language']) && $_POST['language']=='Other')   echo 'selected'; ?>>Other</option>
                </select>
                <div class="hint">🌍 This helps moderators understand content TikTok's system may miss</div>
            </div>

            <div class="form-group">
                <label class="live-box">
                    <input type="checkbox" name="is_live" value="1">
                    <div>
                        <div class="live-text">🔴 This person is LIVE right now!</div>
                        <div class="live-sub">Check this to send an urgent alert to the whole community</div>
                    </div>
                </label>
            </div>

            <div class="form-group">
                <label for="screenshot">
                    Screenshot
                    <span class="optional">(optional)</span>
                </label>
                <input type="file" name="screenshot" id="screenshot"
                       accept="image/jpeg,image/png">
                <div class="hint">📷 JPG or PNG only — max 5MB</div>
            </div>

            <div class="form-group">
                <label for="description">
                    More Details
                    <span class="optional">(optional)</span>
                </label>
                <textarea name="description" id="description"
                          placeholder="Describe what happened... (not required)"
                          maxlength="1000"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                <div class="hint">Maximum 1000 characters</div>
            </div>

            <button type="submit">🚨 Submit Report Now</button>

        </form>

        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>

    </div>
</div>

</body>
</html>
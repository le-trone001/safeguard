<?php
require_once 'config.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    die("403 Forbidden — You must be logged in to view this file.");
}

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];

// Get the report ID being requested
$report_id = isset($_GET['report_id']) ? intval($_GET['report_id']) : 0;

if (!$report_id) {
    http_response_code(403);
    die("403 Forbidden — Invalid request.");
}

// Get the report and its screenshot
$stmt = $conn->prepare("SELECT screenshot, reporter_id FROM reports WHERE id = ?");
$stmt->bind_param("i", $report_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(403);
    die("403 Forbidden — File not found.");
}

$report = $result->fetch_assoc();

if (empty($report['screenshot'])) {
    http_response_code(403);
    die("403 Forbidden — No evidence file attached to this report.");
}

// Authorization check: must be admin, moderator, or the original reporter
$is_owner      = ($report['reporter_id'] == $user_id);
$is_moderator  = ($role === 'admin' || $role === 'moderator');

if (!$is_owner && !$is_moderator) {
    http_response_code(403);
    die("403 Forbidden — You do not have permission to view this file.");
}

// Build the secure file path (outside public web root)
$file_path = __DIR__ . '/../safeguard_private_uploads/' . $report['screenshot'];

// Verify file actually exists on disk
if (!file_exists($file_path)) {
    http_response_code(403);
    die("403 Forbidden — File does not exist.");
}

// Verify it's actually an image (server-side MIME check, never trust extension)
$mime_type = mime_content_type($file_path);
$allowed_mimes = ['image/jpeg', 'image/png'];

if (!in_array($mime_type, $allowed_mimes)) {
    http_response_code(403);
    die("403 Forbidden — Invalid file type.");
}

// Serve the file securely
header('Content-Type: ' . $mime_type);
header('Content-Length: ' . filesize($file_path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-cache, no-store, must-revalidate');
readfile($file_path);
exit();
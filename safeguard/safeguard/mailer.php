<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/libs/src/PHPMailer.php';
require_once __DIR__ . '/libs/src/SMTP.php';
require_once __DIR__ . '/libs/src/Exception.php';

// Send report email to TikTok
function sendTikTokReport($report) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'safeguardmalighana@gmail.com';
        $mail->Password   = 'qjigayiqjwafzodx';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('safeguardmalighana@gmail.com', 'Safeguard Platform');
        $mail->addAddress('legal@tiktok.com', 'TikTok Legal Team');
        $mail->addCC('safeguardmalighana@gmail.com', 'Safeguard Records');

        $mail->Subject = 'Community Report: Harmful TikTok Account @' . $report['tiktok_username'];
        $mail->isHTML(true);
        $mail->Body = "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;background:#0f172a;padding:30px;border-radius:12px;'>
            <h2 style='color:#38bdf8;text-align:center;'>🛡️ SAFEGUARD PLATFORM</h2>
            <h3 style='color:#f1f5f9;text-align:center;'>Community Harassment Report</h3>
            <hr style='border-color:#334155;margin:20px 0;'>
            <h4 style='color:#fca5a5;'>REPORTED ACCOUNT</h4>
            <p style='color:#f1f5f9;'>TikTok Username: <strong>@{$report['tiktok_username']}</strong></p>
            <p style='color:#f1f5f9;'>Violation Type: <strong>" . strtoupper(str_replace('_', ' ', $report['category'])) . "</strong></p>
            <p style='color:#f1f5f9;'>Content Link: <a href='{$report['tiktok_link']}' style='color:#38bdf8;'>{$report['tiktok_link']}</a></p>
            <hr style='border-color:#334155;margin:20px 0;'>
            <h4 style='color:#fca5a5;'>DESCRIPTION</h4>
            <p style='color:#94a3b8;'>{$report['description']}</p>
            <hr style='border-color:#334155;margin:20px 0;'>
            <h4 style='color:#fca5a5;'>COMMUNITY VERDICT</h4>
            <p style='color:#86efac;'>✅ 10 community members confirmed this report</p>
            <hr style='border-color:#334155;margin:20px 0;'>
            <h4 style='color:#fca5a5;'>REPORTED BY</h4>
            <p style='color:#94a3b8;'>Username: {$report['reporter_name']}</p>
            <p style='color:#94a3b8;'>Country: {$report['country']}</p>
            <p style='color:#94a3b8;'>Date: " . date('F d, Y H:i:s', strtotime($report['created_at'])) . "</p>
            <hr style='border-color:#334155;margin:20px 0;'>
            <p style='color:#64748b;font-size:12px;'>
                This report was generated automatically by the Safeguard community platform.
                Evidence has been preserved with timestamps in the Safeguard database.
                This report may also be submitted to cybercrime authorities in Mali and Ghana.
            </p>
            <p style='color:#64748b;font-size:12px;text-align:center;'>
                Safeguard Platform — Protecting Communities in Mali & Ghana
            </p>
        </div>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Send password reset email
function sendPasswordReset($email, $username, $reset_link) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'safeguardmalighana@gmail.com';
        $mail->Password   = 'qjigayiqjwafzodx';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('safeguardmalighana@gmail.com', 'Safeguard Platform');
        $mail->addAddress($email, $username);

        $mail->Subject = 'Reset Your Safeguard Password';
        $mail->isHTML(true);
        $mail->Body = "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;background:#0f172a;padding:30px;border-radius:12px;'>
            <h2 style='color:#38bdf8;text-align:center;'>🛡️ Safeguard</h2>
            <h3 style='color:#f1f5f9;text-align:center;'>Password Reset Request</h3>
            <hr style='border-color:#334155;margin:20px 0;'>
            <p style='color:#94a3b8;'>Hello <strong style='color:#f1f5f9;'>{$username}</strong>,</p>
            <p style='color:#94a3b8;'>We received a request to reset your password. Click the button below:</p>
            <div style='text-align:center;margin:30px 0;'>
                <a href='{$reset_link}'
                   style='background:#38bdf8;color:#0f172a;padding:14px 30px;border-radius:8px;text-decoration:none;font-weight:bold;font-size:16px;'>
                    Reset My Password
                </a>
            </div>
            <p style='color:#64748b;font-size:13px;'>This link expires in 1 hour. If you did not request this, ignore this email.</p>
            <hr style='border-color:#334155;margin:20px 0;'>
            <p style='color:#64748b;font-size:12px;text-align:center;'>
                Safeguard Platform — Protecting Communities in Mali & Ghana
            </p>
        </div>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Send email verification
function sendVerificationEmail($email, $username, $verify_link) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'safeguardmalighana@gmail.com';
        $mail->Password   = 'qjigayiqjwafzodx';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('safeguardmalighana@gmail.com', 'Safeguard Platform');
        $mail->addAddress($email, $username);

        $mail->Subject = 'Verify Your Safeguard Account';
        $mail->isHTML(true);
        $mail->Body = "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;background:#0f172a;padding:30px;border-radius:12px;'>
            <h2 style='color:#38bdf8;text-align:center;'>🛡️ Safeguard</h2>
            <h3 style='color:#f1f5f9;text-align:center;'>Verify Your Email</h3>
            <hr style='border-color:#334155;margin:20px 0;'>
            <p style='color:#94a3b8;'>Hello <strong style='color:#f1f5f9;'>{$username}</strong>,</p>
            <p style='color:#94a3b8;'>Thank you for joining Safeguard! Please click the button below to verify your email and activate your account:</p>
            <div style='text-align:center;margin:30px 0;'>
                <a href='{$verify_link}'
                   style='background:#38bdf8;color:#0f172a;padding:14px 30px;border-radius:8px;text-decoration:none;font-weight:bold;font-size:16px;'>
                    Verify My Email
                </a>
            </div>
            <p style='color:#64748b;font-size:13px;'>If you did not create this account, you can ignore this email.</p>
            <hr style='border-color:#334155;margin:20px 0;'>
            <p style='color:#64748b;font-size:12px;text-align:center;'>
                Safeguard Platform — Protecting Communities in Mali & Ghana
            </p>
        </div>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>
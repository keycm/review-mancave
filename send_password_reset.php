<?php
session_start();
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(403);
    exit("Forbidden");
}

$email = $_POST["email"] ?? '';

// Check if email is empty
if (empty($email)) {
    $_SESSION['error_message'] = "Email is required.";
    // Redirects back to index.php and triggers the forgot modal to open
    header("Location: index.php?forgot=1");
    exit();
}

// Generate a secure random token
$token = bin2hex(random_bytes(16));
$token_hash = hash("sha256", $token);
$expiry = date("Y-m-d H:i:s", time() + 60 * 30); // Expires in 30 minutes

// Update user in the database
$sql = "UPDATE users SET reset_token_hash = ?, reset_token_expires_at = ? WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $token_hash, $expiry, $email);
$stmt->execute();

// Check if a user with that email was actually found and updated
if ($stmt->affected_rows > 0) {
    // Bring in the PHPMailer setup
    $mail = require __DIR__ . "/reset_mailer.php";
    
    // Updated to match your shop's branding
    $mail->setFrom("gallerymancave@gmail.com", "ManCave Gallery Support");
    $mail->addAddress($email);
    $mail->Subject = "Password Reset Request - ManCave Gallery";

    // IMPORTANT: Make sure this URL matches your actual project directory path
    $resetUrl = "http://localhost/Capstone_AF/reset_password.php?token=$token";

    // Styled HTML Email Body
    $mail->isHTML(true);
    $mail->Body = <<<HTML
        <div style="font-family: Arial, sans-serif; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
            <h2 style="color: #374151;">Password Reset Request</h2>
            <p>Hello,</p>
            <p>We received a request to reset your password for your <strong>ManCave Gallery</strong> account.</p>
            <p>Click the link below to set a new password:</p>
            <p style="margin: 25px 0;">
                <a href="$resetUrl" style="background-color: #374151; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: bold;">Reset Password</a>
            </p>
            <p>If you did not request a password reset, please ignore this email. Your password will remain unchanged.</p>
            <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
            <p style="font-size: 12px; color: #777;">This link will expire in 30 minutes.</p>
        </div>
    HTML;

    try {
        $mail->send();
        $_SESSION['success_message'] = "Password reset link sent! Please check your email inbox.";
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Message could not be sent. Mailer error: {$mail->ErrorInfo}";
    }
} else {
    $_SESSION['error_message'] = "No account found with that email address.";
}

// Redirects back to index.php and triggers the forgot modal to open
header("Location: index.php?forgot=1"); 
exit();

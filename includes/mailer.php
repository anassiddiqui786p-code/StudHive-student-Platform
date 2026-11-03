<?php
require_once __DIR__ . '/../config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

function sendOTP($email, $otp) {
    global $pdo;
    
    $subject = "Your StudHive Verification Code";

    // Gracefully handle missing SMTP credentials without exposing secrets or throwing errors
    if (empty(SMTP_USER) || empty(SMTP_PASS)) {
        $status = 'Failed';
        $error = 'SMTP credentials not configured in .env';
        $stmt = $pdo->prepare('INSERT INTO email_logs (recipient, subject, status, error_message) VALUES (?, ?, ?, ?)');
        $stmt->execute([$email, $subject, $status, $error]);
        return false;
    }
    
    // HTML email template
    $message = "
    <div style='font-family: Arial, sans-serif; max-width: 500px; margin: 0 auto; padding: 20px; border: 1px solid #eaeaea; border-radius: 8px;'>
        <h2 style='color: #4F46E5; text-align: center;'>Welcome to StudHive!</h2>
        <p style='font-size: 16px; color: #333;'>Hello,</p>
        <p style='font-size: 16px; color: #333;'>Your email verification code is:</p>
        <div style='text-align: center; margin: 30px 0;'>
            <span style='background-color: #F3F4F6; padding: 15px 30px; font-size: 24px; font-weight: bold; letter-spacing: 5px; border-radius: 5px; color: #111;'>$otp</span>
        </div>
        <p style='font-size: 14px; color: #666; text-align: center;'>This code will expire in 15 minutes.</p>
        <hr style='border: none; border-top: 1px solid #eaeaea; margin: 20px 0;'>
        <p style='font-size: 12px; color: #999; text-align: center;'>If you did not request this code, you can safely ignore this email.</p>
    </div>
    ";

    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER; 
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        // Recipients
        $mail->setFrom(SMTP_USER, 'StudHive');
        $mail->addAddress($email);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        $mail->AltBody = "Your StudHive Verification Code is: $otp. It will expire in 15 minutes.";

        $mail->send();
        
        $status = 'Sent';
        $error = null;
    } catch (Exception $e) {
        $status = 'Failed';
        $error = $mail->ErrorInfo;
    }

    // Log the result to database
    $stmt = $pdo->prepare('INSERT INTO email_logs (recipient, subject, status, error_message) VALUES (?, ?, ?, ?)');
    $stmt->execute([$email, $subject, $status, $error]);
    
    return $status === 'Sent';
}

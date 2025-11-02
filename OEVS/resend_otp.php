<?php
session_start();
require_once 'dbcon.php';

// Include PHPMailer
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';
require_once 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/* Send OTP Email via SMTP */
function sendOtpEmailSMTP($toEmail, $toName, $otp): bool {
    try {
        $mail = new PHPMailer(true);
        
        // Server settings - Configure these for your SMTP server
       $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; // Your SMTP server
        $mail->SMTPAuth   = true;
        $mail->Username   = 'southphinmaau@gmail.com'; // Your email
        $mail->Password   = 'rdac fski ttfd wqso'; // Your app password
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;
        
        // Enable debug if needed
        $mail->SMTPDebug = 0;
        $mail->Debugoutput = 'error_log';
        
        // Recipients
        $mail->setFrom('no-reply@oevs.edu.ph', 'OEVS Voting System');
        $mail->addAddress($toEmail, $toName);
        $mail->addReplyTo('no-reply@oevs.edu.ph', 'OEVS Voting System');
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Your New OEVS Verification Code';
        
        $message = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
                .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #2a0944, #6a1b4d); color: white; padding: 20px; text-align: center; border-radius: 8px; margin-bottom: 20px; }
                .otp-code { font-size: 32px; font-weight: bold; text-align: center; color: #002f6c; margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 8px; letter-spacing: 5px; }
                .footer { margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 12px; text-align: center; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Araullo University - OEVS</h2>
                    <p>Student Election Voting System</p>
                </div>
                
                <h3>Hello " . htmlspecialchars($toName) . ",</h3>
                <p>You requested a new verification code for the OEVS voting system:</p>
                
                <div class='otp-code'>$otp</div>
                
                <p>This code will expire in 10 minutes. Please do not share this code with anyone.</p>
                <p>If you didn't request a new code, please secure your account immediately.</p>
                
                <div class='footer'>
                    <p>Araullo University<br>
                    Maharlika Highway, Brgy. Bitas, Cabanatuan City<br>
                    © 2025 OEVS Voting System. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $mail->Body = $message;
        
        // Plain text version for non-HTML email clients
        $mail->AltBody = "Hello $toName,\n\nYou requested a new verification code for the OEVS voting system: $otp\n\nThis code expires in 10 minutes.\n\nAraullo University OEVS Voting System";
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
        return false;
    }
}

$email = trim($_GET['id'] ?? ($_SESSION['pending_email'] ?? ''));
if ($email === '') {
    $_SESSION['verify_error'] = 'Missing email for resend.';
    header('Location: verify_otp.php'); 
    exit;
}

$usingPDO    = isset($pdo) && $pdo instanceof PDO;
$usingMysqli = isset($conn) && ($conn instanceof mysqli);
if (!$usingPDO && !$usingMysqli) {
    $_SESSION['verify_error'] = 'Database connection missing.';
    header('Location: verify_otp.php'); 
    exit;
}

try {
    // Confirm account exists + get name
    if ($usingPDO) {
        $st = $pdo->prepare("SELECT FirstName, LastName FROM voters WHERE Email = :e LIMIT 1");
        $st->execute([':e'=>$email]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
    } else {
        $st = $conn->prepare("SELECT FirstName, LastName FROM voters WHERE Email = ? LIMIT 1");
        $st->bind_param('s',$email); 
        $st->execute();
        $res = $st->get_result(); 
        $row = $res ? $res->fetch_assoc() : null; 
        $st->close();
    }
    
    if (!$row) {
        $_SESSION['verify_error'] = 'Account not found.';
        header('Location: verify_otp.php'); 
        exit;
    }

    $otp    = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiry = (new DateTime('+10 minutes'))->format('Y-m-d H:i:s');

    // Update OTP
    if ($usingPDO) {
        $up = $pdo->prepare("UPDATE voters SET OTP=:o, OTPExpiry=:x WHERE Email=:e LIMIT 1");
        $up->execute([':o'=>$otp, ':x'=>$expiry, ':e'=>$email]);
    } else {
        $up = $conn->prepare("UPDATE voters SET OTP=?, OTPExpiry=? WHERE Email=? LIMIT 1");
        $up->bind_param('sss',$otp,$expiry,$email); 
        $up->execute(); 
        $up->close();
    }

    // Send email via SMTP
    $name = trim(($row['FirstName'] ?? '').' '.($row['LastName'] ?? ''));
    $sent = sendOtpEmailSMTP($email, $name ?: $email, $otp);

    $_SESSION['verify_notice'] = $sent
        ? 'A new code has been sent to your email.'
        : 'We refreshed your code, but email failed to send. Try again later.';
    $_SESSION['pending_email'] = $email;

    header('Location: verify_otp.php'); 
    exit;

} catch (Throwable $e) {
    error_log("Resend OTP error: " . $e->getMessage());
    $_SESSION['verify_error'] = 'Resend error: ' . $e->getMessage();
    header('Location: verify_otp.php'); 
    exit;
}
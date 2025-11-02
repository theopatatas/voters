<?php
// login.php — Student Number–only login (SchoolID), with OTP gate
session_start();
require_once 'dbcon.php';

// Manual PHPMailer includes (if not using Composer)
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';
require_once 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: index.php'); 
    exit; 
}

$schoolId = trim($_POST['SchoolID'] ?? '');
$password = $_POST['Password'] ?? '';

if ($schoolId === '' || $password === '') {
    $_SESSION['login_error']   = 'Enter your Student Number and password.';
    $_SESSION['prefill_login'] = $schoolId;
    header('Location: index.php'); 
    exit;
}

if (!preg_match('/^\d{2}-\d{4}-\d{6}$/', $schoolId)) {
    $_SESSION['login_error']   = 'Student Number must be in format: 00-0000-000000';
    $_SESSION['prefill_login'] = $schoolId;
    header('Location: index.php'); 
    exit;
}

/* table pick (PDO assumed in dbcon.php as $pdo) */
function tableExists(PDO $pdo, string $name): bool {
    $escapedName = $pdo->quote($name);
    $stmt = $pdo->query("SHOW TABLES LIKE $escapedName");
    return (bool)$stmt->fetchColumn();
}

$candidates = ['voters','users','tbl_voters','voter','oevs_voters'];
$table = null;
foreach ($candidates as $t) { 
    if (tableExists($pdo, $t)) { 
        $table = $t; 
        break; 
    } 
}

if (!$table) {
    $_SESSION['login_error']   = 'Login is unavailable: voters/users table not found.';
    $_SESSION['prefill_login'] = $schoolId;
    header('Location: index.php'); 
    exit;
}

/* map columns; require SchoolID + Password */
$cols    = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
$cols_lc = array_map('strtolower', $cols);
$find = function(array $cands) use ($cols, $cols_lc) {
    foreach ($cands as $c) { 
        $i = array_search(strtolower($c), $cols_lc, true); 
        if ($i !== false) return $cols[$i]; 
    }
    return null;
};

$map = [
    'SchoolID'   => ['SchoolID','school_id','schoolid','student_id','stud_id','idnumber','id_number','id_no'],
    'Password'   => ['PasswordHash','password_hash','passwd_hash','pass_hash','Password','password','passwd','pass','pwd'],
    'Verified'   => ['Verified','verified','email_verified','is_verified'],
    'Status'     => ['Status','status','account_status','is_active','active'],
    'FullName'   => ['FullName','full_name','name','fullname','complete_name'],
    'FirstName'  => ['FirstName','first_name','given_name','fname'],
    'LastName'   => ['LastName','last_name','surname','lname'],
    'Department' => ['Department','department','dept'],
    'Campus'     => ['Campus','campus','branch','site'],
    'Year'       => ['Year','year','level','yr','grade_year'],
    'Email'      => ['Email','email','email_address','mail'],
    'Course'     => ['Course','course','program','degree'],
    'OTP'        => ['OTP','otp'],
    'OTPExpiry'  => ['OTPExpiry','otp_expiry','otp_expires']
];

$resolved = [];
foreach ($map as $key => $cands) { 
    $resolved[$key] = $find($cands); 
}

if (!$resolved['SchoolID'] || !$resolved['Password']) {
    $_SESSION['login_error']   = 'Login requires Student Number and Password columns in the database.';
    $_SESSION['prefill_login'] = $schoolId; 
    header('Location: index.php'); 
    exit;
}

/* select by SchoolID only */
$selectParts = [];
foreach (['SchoolID','Password','Verified','Status','FullName','FirstName','LastName','Department','Campus','Year','Email','Course'] as $k) {
    if ($resolved[$k]) $selectParts[] = "`{$resolved[$k]}` AS `$k`";
}

$sql = "SELECT ".implode(', ', $selectParts)." FROM `$table` WHERE `{$resolved['SchoolID']}` = :sid LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->execute([':sid' => $schoolId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION['login_error'] = 'Invalid Student Number or password. Please contact the administrator if you need assistance.';
    $_SESSION['prefill_login'] = $schoolId;
    header('Location: index.php');
    exit;
}



/* password check */
$stored = (string)$user['Password'];
$looksHashed = fn($s) => is_string($s) && (str_starts_with($s,'$2y$')||str_starts_with($s,'$2a$')||str_starts_with($s,'$argon2')||strlen($s)>=50);
$ok = $looksHashed($stored) ? password_verify($password, $stored) : hash_equals($stored, (string)$password);

if (!$ok) {
    $_SESSION['login_error']   = 'Incorrect password. Try again or use "Forgot Password".';
    $_SESSION['prefill_login'] = $schoolId; 
    header('Location: index.php'); 
    exit;
}

/* OTP Generation and Sending Functions with SMTP */
function generateOTP($length = 6) {
    return str_pad(mt_rand(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
}

function sendLoginOTP($email, $otp, $name = '') {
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
        
        // Enable debug if needed (0 = off, 1 = client messages, 2 = client and server messages)
        $mail->SMTPDebug = 0;
        $mail->Debugoutput = 'error_log';
        
        // Recipients
        $mail->setFrom('no-reply@oevs.edu.ph', 'OEVS Voting System');
        $mail->addAddress($email, $name);
        $mail->addReplyTo('no-reply@oevs.edu.ph', 'OEVS Voting System');
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Your OEVS Login Verification Code';
        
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
                
                <h3>Hello " . htmlspecialchars($name ?: 'Student') . ",</h3>
                <p>Your login verification code for the OEVS voting system is:</p>
                
                <div class='otp-code'>$otp</div>
                
                <p>This code will expire in 10 minutes. Please do not share this code with anyone.</p>
                <p>If you didn't attempt to login, please secure your account immediately.</p>
                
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
        $mail->AltBody = "Hello $name,\n\nYour OEVS verification code is: $otp\n\nThis code expires in 10 minutes.\n\nAraullo University OEVS Voting System";
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
        return false;
    }
}

// Check if user needs OTP verification
$verifiedStr = strtolower((string)($user['Verified'] ?? ''));
$needsVerification = in_array($verifiedStr, ['unverified', 'pending', 'no', '0', ''], true);

if ($needsVerification) {
    // Generate and send OTP
    $otp = generateOTP();
    $otpExpiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    
    // Store OTP in database
    try {
        // Map OTP columns
        $otpCol = $resolved['OTP'];
        $otpExpiryCol = $resolved['OTPExpiry'];
        $verifiedCol = $resolved['Verified'];
        
        $usingDatabaseOTP = ($otpCol && $otpExpiryCol);
        
        if ($usingDatabaseOTP) {
            // Update OTP in database
            $updateStmt = $pdo->prepare("UPDATE `$table` SET `$otpCol` = ?, `$otpExpiryCol` = ? WHERE `{$resolved['SchoolID']}` = ?");
            $updateStmt->execute([$otp, $otpExpiry, $schoolId]);
        } else {
            // If OTP columns don't exist, fall back to session-only OTP
            $_SESSION['otp_code'] = $otp;
            $_SESSION['otp_expiry'] = $otpExpiry;
            $_SESSION['otp_school_id'] = $schoolId;
        }
        
        // Send OTP email
        $email = $user['Email'] ?? '';
        $fullName = $user['FullName'] ?? ($user['FirstName'] ?? 'Student');
        
        if ($email) {
            $emailSent = sendLoginOTP($email, $otp, $fullName);
            
            if ($emailSent) {
                $_SESSION['pending_email'] = $email;
                $_SESSION['pending_school_id'] = $schoolId;
                $_SESSION['verify_notice'] = 'Please verify your email to continue. Verification code sent to: ' . $email;
                header('Location: verify_otp.php'); 
                exit;
            } else {
                error_log("Failed to send OTP email to: $email");
                $_SESSION['login_error'] = 'Login successful but failed to send verification email. Please check your email configuration or try again later.';
                header('Location: index.php'); 
                exit;
            }
        } else {
            $_SESSION['login_error'] = 'No email found for your account. Please contact administrator.';
            header('Location: index.php'); 
            exit;
        }
    } catch (PDOException $e) {
        error_log("OTP update error: " . $e->getMessage());
        $_SESSION['login_error'] = 'System error during verification. Please try again.';
        header('Location: index.php'); 
        exit;
    }
}

/* If user is already verified, proceed to home */
$full = trim($user['FullName'] ?? '');
$first = $user['FirstName'] ?? '';
if ($first === '') { 
    $first = $full ? preg_split('/\s+/', $full, 2)[0] : $schoolId; 
}

$_SESSION['user'] = [
    'id'          => $user['SchoolID'],
    'first_name'  => $first,
    'name'        => $full ?: trim(($user['FirstName']??'').' '.($user['LastName']??'')),
    'school_id'   => $user['SchoolID'],
    'dept'        => $user['Department'] ?? '',
    'campus'      => $user['Campus'] ?? '',
    'status'      => $user['Status'] ?? '',
    'year'        => $user['Year'] ?? '',
    'course'      => $user['Course'] ?? ''
];

// Clear any OTP-related session data
unset($_SESSION['otp_code'], $_SESSION['otp_expiry'], $_SESSION['otp_school_id'], $_SESSION['pending_email'], $_SESSION['pending_school_id']);

header('Location: home.php'); 
exit;
?>
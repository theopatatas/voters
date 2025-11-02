<?php
session_start();
require_once 'dbcon.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/* which email are we verifying? */
$pendingEmail = trim($_SESSION['pending_email'] ?? '');
$pendingSchoolId = trim($_SESSION['pending_school_id'] ?? '');
if (isset($_GET['id']) && $_GET['id'] !== '') {
    $pendingEmail = trim($_GET['id']);
}

/* no context -> back to login */
if ($pendingEmail === '' && $pendingSchoolId === '') {
    $_SESSION['login_error'] = 'Verification session expired. Please log in again.';
    header('Location: index.php'); 
    exit;
}

/* handle submit */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = trim($_POST['otp'] ?? '');

    if ($otp === '' || strlen($otp) !== 6 || !ctype_digit($otp)) {
        $_SESSION['verify_error'] = 'Enter the 6-digit code.';
        header('Location: verify_otp.php'); 
        exit;
    }

    try {
        // Find the correct table
        $candidates = ['voters','users','tbl_voters','voter','oevs_voters'];
        $table = null;
        foreach ($candidates as $t) {
            $escapedName = $pdo->quote($t);
            $stmt = $pdo->query("SHOW TABLES LIKE $escapedName");
            if ($stmt->fetchColumn()) {
                $table = $t;
                break;
            }
        }

        if (!$table) {
            $_SESSION['verify_error'] = 'Database table not found.';
            header('Location: verify_otp.php'); 
            exit;
        }

        // Get column names
$cols = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
$cols_lc = array_map('strtolower', $cols);

$find = function(array $cands) use ($cols, $cols_lc) {
    foreach ($cands as $c) { 
        $i = array_search(strtolower($c), $cols_lc, true); 
        if ($i !== false) return $cols[$i]; 
    }
    return null;
};

$emailCol = $find(['Email','email','email_address','mail']);
$schoolIdCol = $find(['SchoolID','school_id','schoolid','student_id','stud_id','idnumber']);
$otpCol = $find(['OTP','otp']);
$otpExpiryCol = $find(['OTPExpiry','otp_expiry','otp_expires']);
$verifiedCol = $find(['Verified','verified','email_verified','is_verified']);
$firstNameCol = $find(['FirstName','first_name','given_name','fname']);
$lastNameCol = $find(['LastName','last_name','surname','lname']);
$departmentCol = $find(['Department','department','dept']);
$campusCol = $find(['Campus','campus','branch','site']);
$yearCol = $find(['Year','year','level','yr','grade_year']);
$courseCol = $find(['Course','course','program','degree']);

        // DEBUG: Log what we found
        error_log("DEBUG - Email Col: " . ($emailCol ?? 'NOT FOUND'));
        error_log("DEBUG - SchoolID Col: " . ($schoolIdCol ?? 'NOT FOUND'));
        error_log("DEBUG - OTP Col: " . ($otpCol ?? 'NOT FOUND'));
        error_log("DEBUG - OTP Expiry Col: " . ($otpExpiryCol ?? 'NOT FOUND'));
        error_log("DEBUG - Verified Col: " . ($verifiedCol ?? 'NOT FOUND'));
        error_log("DEBUG - Pending Email: " . $pendingEmail);
        error_log("DEBUG - Pending School ID: " . $pendingSchoolId);
        error_log("DEBUG - Submitted OTP: " . $otp);

        // Check if we're using session OTP or database OTP
        $usingDatabaseOTP = ($otpCol && $otpExpiryCol);
        
        if ($usingDatabaseOTP) {
            error_log("DEBUG - Using DATABASE OTP verification");
            
            // Try to find user by email first, then by school ID
            if ($pendingEmail && $emailCol) {
                // Database OTP verification
$sql = "SELECT $otpCol as OTP, $otpExpiryCol as OTPExpiry, $verifiedCol as Verified, 
               $schoolIdCol as SchoolID, $firstNameCol as FirstName, $lastNameCol as LastName, 
               $departmentCol as Department, $campusCol as Campus, $yearCol as Year, $courseCol as Course 
        FROM `$table` 
        WHERE $emailCol = ? LIMIT 1";
                $st = $pdo->prepare($sql);
                $st->execute([$pendingEmail]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                error_log("DEBUG - Searching by email: " . $pendingEmail);
            }
            
            // If not found by email, try by school ID
            if (!$row && $pendingSchoolId && $schoolIdCol) {
                $sql = "SELECT $otpCol as OTP, $otpExpiryCol as OTPExpiry, $verifiedCol as Verified, 
                               $schoolIdCol as SchoolID, FullName, Department, Campus, Year, Course 
                        FROM `$table` 
                        WHERE $schoolIdCol = ? LIMIT 1";
                $st = $pdo->prepare($sql);
                $st->execute([$pendingSchoolId]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                error_log("DEBUG - Searching by school ID: " . $pendingSchoolId);
            }

            if (!$row) {
                error_log("DEBUG - User not found in database");
                $_SESSION['login_error'] = 'Account not found. Please log in again.';
                header('Location: index.php'); 
                exit;
            }

            $dbOtp    = (string)($row['OTP'] ?? '');
            $dbExpiry = (string)($row['OTPExpiry'] ?? '');

            error_log("DEBUG - Database OTP: " . $dbOtp);
            error_log("DEBUG - Database OTP Expiry: " . $dbExpiry);
            error_log("DEBUG - User School ID: " . ($row['SchoolID'] ?? 'NOT FOUND'));

            if ($dbOtp === '' || $dbExpiry === '') {
                error_log("DEBUG - No OTP found in database");
                $_SESSION['verify_error'] = 'No active verification code. Please log in again to receive a new code.';
                header('Location: verify_otp.php'); 
                exit;
            }

            $now = new DateTime('now');
            $exp = new DateTime($dbExpiry);
            if ($now > $exp) {
                error_log("DEBUG - OTP expired");
                $_SESSION['verify_error'] = 'Your code has expired. Please log in again to receive a new one.';
                header('Location: verify_otp.php'); 
                exit;
            }

            error_log("DEBUG - Comparing OTP: DB='$dbOtp' vs Submitted='$otp'");
            if ($dbOtp !== $otp) {
                error_log("DEBUG - OTP mismatch");
                $_SESSION['verify_error'] = 'Incorrect code. Try again.';
                header('Location: verify_otp.php'); 
                exit;
            }

            error_log("DEBUG - OTP verification successful");
            /// Success - mark as verified and clear OTP
$updateSql = "UPDATE `$table` SET $verifiedCol = 'Verified', $otpCol = NULL, $otpExpiryCol = NULL WHERE $schoolIdCol = ?";
            $up = $pdo->prepare($updateSql);
            $up->execute([$row['SchoolID']]);

        } else {
            error_log("DEBUG - Using SESSION OTP verification");
            // Session OTP verification (fallback)
            $sessionOtp = $_SESSION['otp_code'] ?? '';
            $sessionExpiry = $_SESSION['otp_expiry'] ?? '';
            $sessionSchoolId = $_SESSION['otp_school_id'] ?? '';

            error_log("DEBUG - Session OTP: " . $sessionOtp);
            error_log("DEBUG - Session Expiry: " . $sessionExpiry);
            error_log("DEBUG - Session School ID: " . $sessionSchoolId);

            if (!$sessionOtp || !$sessionExpiry) {
                error_log("DEBUG - No session OTP found");
                $_SESSION['verify_error'] = 'No active verification code. Please log in again.';
                header('Location: verify_otp.php'); 
                exit;
            }

            $now = new DateTime('now');
            $exp = new DateTime($sessionExpiry);
            if ($now > $exp) {
                error_log("DEBUG - Session OTP expired");
                $_SESSION['verify_error'] = 'Your code has expired. Please log in again to receive a new one.';
                header('Location: verify_otp.php'); 
                exit;
            }

            error_log("DEBUG - Comparing Session OTP: Session='$sessionOtp' vs Submitted='$otp'");
            if ($sessionOtp !== $otp) {
                error_log("DEBUG - Session OTP mismatch");
                $_SESSION['verify_error'] = 'Incorrect code. Try again.';
                header('Location: verify_otp.php'); 
                exit;
            }

            // Get user data for session
            $schoolIdCol = $find(['SchoolID','school_id','schoolid','student_id']);
            // Get user data for session
$sql = "SELECT $schoolIdCol as SchoolID, $firstNameCol as FirstName, $lastNameCol as LastName, 
               $departmentCol as Department, $campusCol as Campus, $yearCol as Year, $courseCol as Course 
        FROM `$table` 
        WHERE $schoolIdCol = ? LIMIT 1";
            $st = $pdo->prepare($sql);
            $st->execute([$sessionSchoolId]);
            $row = $st->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                error_log("DEBUG - User not found for session school ID");
                $_SESSION['login_error'] = 'Account not found. Please log in again.';
                header('Location: index.php'); 
                exit;
            }

            // Clear session OTP data
            unset($_SESSION['otp_code'], $_SESSION['otp_expiry'], $_SESSION['otp_school_id']);
        }

       // Create user session
$firstName = $row['FirstName'] ?? '';
$lastName = $row['LastName'] ?? '';
$fullName = trim("$firstName $lastName");
$displayName = $fullName ?: ($row['SchoolID'] ?? '');

$_SESSION['user'] = [
    'id'          => $row['SchoolID'],
    'first_name'  => $firstName ?: $row['SchoolID'],
    'name'        => $displayName,
    'school_id'   => $row['SchoolID'],
    'dept'        => $row['Department'] ?? '',
    'campus'      => $row['Campus'] ?? '',
    'status'      => $row['Status'] ?? '',
    'year'        => $row['Year'] ?? '',
    'course'      => $row['Course'] ?? ''
];

        error_log("DEBUG - User session created successfully for: " . $row['SchoolID']);
        unset($_SESSION['pending_email'], $_SESSION['pending_school_id']);
        header('Location: home.php'); 
        exit;

    } catch (Throwable $e) {
        error_log("OTP verification error: " . $e->getMessage());
        error_log("OTP verification stack trace: " . $e->getTraceAsString());
        $_SESSION['verify_error'] = 'Verification error. Please try again. Error: ' . $e->getMessage();
        header('Location: verify_otp.php'); 
        exit;
    }
}

/* render form */
$err   = $_SESSION['verify_error'] ?? '';
$note  = $_SESSION['verify_notice'] ?? '';
unset($_SESSION['verify_error'], $_SESSION['verify_notice']);

// Rest of your HTML remains the same...
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Verify OTP | OEVS</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    /* Your existing CSS styles remain the same */
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { 
      font-family: 'Segoe UI', sans-serif; 
      background: #f4f6f9;
      color: #333;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
    }
    
    .wrapper {
      width: 90%;
      max-width: 1000px;
      background: #fff;
      display: flex;
      border-radius: 15px;
      overflow: hidden;
      box-shadow: 0 20px 40px rgba(0,0,0,0.05);
    }
    
    /* Left Panel */
    .left-side {
      flex: 1;
      background: linear-gradient(135deg,#2a0944 0%,#6a1b4d 35%,#b13a28 70%,#f0a500 100%);
      color: #fff;
      text-align: center;
      padding: 50px 30px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      position: relative;
      overflow: hidden;
    }
    
    .left-side::before {
      content: "";
      position: absolute;
      inset: 0;
      background:
        radial-gradient(circle at top left, rgba(255,255,255,.06), transparent 70%),
        radial-gradient(circle at bottom right, rgba(0,0,0,.2), transparent 70%);
    }
    
    .left-side > * {
      position: relative;
      z-index: 1;
    }
    
    .left-side img {
      width: 120px;
      margin-bottom: 20px;
    }
    
    .left-side h2 {
      font-size: 24px;
      margin-bottom: 10px;
    }
    
    .left-side p {
      font-size: 14px;
      line-height: 1.6;
    }
    
    /* Right Panel */
    .right-side {
      flex: 1;
      padding: 50px 40px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }
    
    .logo-container {
      text-align: center;
      margin-bottom: 32px;
    }
    
    .logo-img {
      width: 180px;
      display: block;
      margin: 0 auto 30px;
    }
    
    h1 {
      font-size: 24px;
      color: #002f6c;
      text-align: center;
      margin-bottom: 12px;
      font-weight: 700;
      letter-spacing: 1px;
    }
    
    .subtitle {
      color: #6b7280;
      font-size: 14px;
      line-height: 1.6;
      margin-bottom: 28px;
      text-align: center;
    }
    
    .subtitle strong {
      color: #002f6c;
      font-weight: 600;
    }
    
    /* Alert Messages */
    .alert {
      padding: 14px 16px;
      border-radius: 10px;
      margin-bottom: 24px;
      display: flex;
      align-items: center;
      gap: 12px;
      font-size: 14px;
      font-weight: 500;
      animation: slideIn 0.3s ease;
    }
    
    @keyframes slideIn {
      from { opacity: 0; transform: translateY(-10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    
    .alert i {
      font-size: 18px;
    }
    
    .alert-error {
      background: #fef2f2;
      color: #dc2626;
      border-left: 4px solid #ef4444;
    }
    
    .alert-info {
      background: #eff6ff;
      color: #1e40af;
      border-left: 4px solid #3b82f6;
    }
    
    /* OTP Input Boxes */
    .otp-container {
      display: flex;
      gap: 12px;
      justify-content: center;
      margin-bottom: 28px;
    }
    
    .otp-input {
      width: 56px;
      height: 64px;
      font-size: 24px;
      font-weight: 700;
      text-align: center;
      border: 2px solid #d1d5db;
      border-radius: 12px;
      outline: none;
      transition: all 0.3s ease;
      background: #f9fafb;
      color: #1f2937;
    }
    
    .otp-input:focus {
      border-color: #667eea;
      background: #fff;
      box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
      transform: scale(1.05);
    }
    
    .otp-input.filled {
      border-color: #10b981;
      background: #f0fdf4;
      color: #059669;
    }
    
    .otp-input.error {
      border-color: #ef4444;
      background: #fef2f2;
      animation: shake 0.4s ease;
    }
    
    @keyframes shake {
      0%, 100% { transform: translateX(0); }
      25% { transform: translateX(-8px); }
      75% { transform: translateX(8px); }
    }
    
    /* Hidden actual form input */
    #otpValue {
      position: absolute;
      opacity: 0;
      pointer-events: none;
    }
    
    /* Submit Button */
    .btn-submit {
      width: 100%;
      padding: 14px;
      background: #002f6c;
      color: #fff;
      border: none;
      border-radius: 10px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s;
      box-shadow: 0 2px 4px rgba(0,47,108,0.2);
      margin-bottom: 24px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }
    
    .btn-submit:hover:not(:disabled) {
      background: #001d44;
      box-shadow: 0 4px 8px rgba(0,47,108,0.3);
      transform: translateY(-1px);
    }
    
    .btn-submit:active:not(:disabled) {
      transform: translateY(0);
    }
    
    .btn-submit:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }
    
    /* Links */
    .links {
      display: flex;
      flex-direction: column;
      gap: 12px;
      padding-top: 20px;
      border-top: 1px solid #e5e7eb;
    }
    
    .link-btn {
      color: #002f6c;
      text-decoration: none;
      font-weight: 600;
      font-size: 14px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 10px;
      border-radius: 8px;
      transition: all 0.2s;
    }
    
    .link-btn:hover {
      background: #f3f4f6;
      color: #001d44;
    }
    
    .link-btn i {
      font-size: 14px;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
      .wrapper {
        flex-direction: column;
      }
      
      .left-side, .right-side {
        width: 100%;
        padding: 30px;
      }
      
      .left-side {
        border-radius: 15px 15px 0 0;
      }
      
      .right-side {
        border-radius: 0 0 15px 15px;
      }
      
      h1 {
        font-size: 22px;
      }
      
      .otp-input {
        width: 48px;
        height: 56px;
        font-size: 20px;
      }
      
      .otp-container {
        gap: 8px;
      }
    }
  </style>
</head>
<body>
  <div class="wrapper">
    <!-- Left Panel -->
    <div class="left-side">
      <img src="pic/au.png" alt="Araullo University Logo">
      <h2>Araullo University</h2>
      <p>Maharlika Highway, Brgy. Bitas,<br>Cabanatuan City, 3100 Nueva Ecija,<br>Philippines</p>
    </div>

    <!-- Right Panel -->
    <div class="right-side">
      <div class="logo-container">
        <img src="pic/phinma.png" alt="PHINMA Logo" class="logo-img">
        <h1>LOGIN VERIFICATION</h1>
        <p class="subtitle">
          We sent a 6-digit verification code to<br>
          <strong><?= htmlspecialchars($pendingEmail) ?></strong>
        </p>
      </div>

      <?php if ($note): ?>
        <div class="alert alert-info">
          <i class="fas fa-info-circle"></i>
          <span><?= htmlspecialchars($note) ?></span>
        </div>
      <?php endif; ?>

      <?php if ($err): ?>
        <div class="alert alert-error">
          <i class="fas fa-exclamation-circle"></i>
          <span><?= htmlspecialchars($err) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="verify_otp.php" id="otpForm">
        <div class="otp-container">
          <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="off" data-index="0">
          <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="off" data-index="1">
          <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="off" data-index="2">
          <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="off" data-index="3">
          <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="off" data-index="4">
          <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="off" data-index="5">
        </div>

        <input type="hidden" name="otp" id="otpValue">
        
        <button type="submit" class="btn-submit" id="submitBtn" disabled>
          <i class="fas fa-check-circle"></i> <span>Verify Code</span>
        </button>
      </form>

      <div class="links">
        <a href="resend_otp.php?id=<?= urlencode($pendingEmail) ?>" class="link-btn">
          <i class="fas fa-rotate"></i> Resend Code
        </a>
        <a href="index.php" class="link-btn">
          <i class="fas fa-arrow-left"></i> Back to Login
        </a>
      </div>
    </div>
  </div>

  <script>
    const inputs = document.querySelectorAll('.otp-input');
    const submitBtn = document.getElementById('submitBtn');
    const otpValue = document.getElementById('otpValue');
    const form = document.getElementById('otpForm');

    // Focus first input on load
    inputs[0].focus();

    // OTP Input Handler
    inputs.forEach((input, index) => {
      input.addEventListener('input', (e) => {
        const value = e.target.value;
        
        // Only allow digits
        if (value && !/^\d$/.test(value)) {
          e.target.value = '';
          return;
        }

        // Add filled class
        if (value) {
          e.target.classList.add('filled');
          e.target.classList.remove('error');
          
          // Auto-focus next input
          if (index < inputs.length - 1) {
            inputs[index + 1].focus();
          }
        } else {
          e.target.classList.remove('filled');
        }

        // Update hidden input and button
        updateOTP();
      });

      // Handle backspace
      input.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace' && !e.target.value && index > 0) {
          inputs[index - 1].focus();
          inputs[index - 1].value = '';
          inputs[index - 1].classList.remove('filled');
          updateOTP();
        }
      });

      // Handle paste
      input.addEventListener('paste', (e) => {
        e.preventDefault();
        const pastedData = e.clipboardData.getData('text').trim();
        
        // Check if pasted data is 6 digits
        if (/^\d{6}$/.test(pastedData)) {
          pastedData.split('').forEach((char, i) => {
            if (inputs[i]) {
              inputs[i].value = char;
              inputs[i].classList.add('filled');
            }
          });
          inputs[5].focus();
          updateOTP();
        }
      });

      // Select text on focus
      input.addEventListener('focus', (e) => {
        e.target.select();
      });
    });

    function updateOTP() {
      const otp = Array.from(inputs).map(input => input.value).join('');
      otpValue.value = otp;
      
      if (otp.length === 6) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> <span>Verify Code</span>';
      } else {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> <span>Enter all 6 digits</span>';
      }
    }

    // Form validation
    form.addEventListener('submit', (e) => {
      const otp = otpValue.value;
      
      if (otp.length !== 6) {
        e.preventDefault();
        inputs.forEach(input => input.classList.add('error'));
        
        setTimeout(() => {
          inputs.forEach(input => input.classList.remove('error'));
        }, 400);
        
        return false;
      }
    });
  </script>
</body>
</html>
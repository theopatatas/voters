<?php
session_start();
include('dbcon.php');

$errors = [];

if (isset($_POST['Login'])) {
    // Sanitize inputs
    $UserName = mysqli_real_escape_string($conn, $_POST['UserName']);
    $Password = mysqli_real_escape_string($conn, $_POST['Password']);

    // Check user and position = Admin
    $login_query = mysqli_query($conn, "SELECT * FROM users WHERE UserName='$UserName' AND Password='$Password' AND Position='Admin'");

    if ($login_query && mysqli_num_rows($login_query) > 0) {
        $row = mysqli_fetch_assoc($login_query);
        $f = $row['FirstName'];
        $l = $row['LastName'];

        $_SESSION['id'] = $row['User_id'];
        $_SESSION['User_Type'] = $row['User_Type'];
        $type = $row['User_Type'];

        mysqli_query($conn, "INSERT INTO history (data, action, date, user) VALUES ('$f $l', 'Login', NOW(), '$type')") or die(mysqli_error($conn));

        header("Location: home.php");
        exit;
    } else {
        $errors['login'] = "Invalid username, password, or you do not have admin access.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin Login | OEVS</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body {
      font-family:'Segoe UI',sans-serif;
      background:#f4f6f9;
      height:100vh;
      display:flex;
      align-items:center;
      justify-content:center;
    }
    .wrapper {
      display:flex;
      max-width:1000px;
      width:100%;
      background:#fff;
      border-radius:15px;
      overflow:hidden;
      box-shadow:0 20px 40px rgba(0,0,0,0.05);
    }

    /* Left panel with login gradient */
    .left-side {
      flex:1;
      background: linear-gradient(135deg,#2a0944 0%,#6a1b4d 35%,#b13a28 70%,#f0a500 100%);
      color:#fff;
      text-align:center;
      padding:50px 30px;
      display:flex;
      flex-direction:column;
      justify-content:center;
      align-items:center;
      position:relative;
      overflow:hidden;
    }
    .left-side::before {
      content:"";
      position:absolute;
      inset:0;
      background:
        radial-gradient(circle at top left, rgba(255,255,255,.06), transparent 70%),
        radial-gradient(circle at bottom right, rgba(0,0,0,.2), transparent 70%);
    }
    .left-side > * { position:relative; z-index:1; }

    .left-side img { width:120px; margin-bottom:20px; }
    .left-side h2 { font-size:24px; margin-bottom:10px; }
    .left-side p { font-size:14px; line-height:1.6; }

    .right-side {
      flex:1;
      padding:50px 40px;
      display:flex;
      flex-direction:column;
      justify-content:center;
    }

    .right-side .logo {
      width:180px;
      display:block;
      margin:0 auto 30px;
    }
    .form-title {
      font-size:22px;
      text-align:center;
      margin-bottom:25px;
      color:#002f6c;
      letter-spacing:1px;
    }

    .input-group {
      position:relative;
      margin-bottom:15px;
    }
    .input-group input {
      width:100%;
      padding:10px 40px 10px 40px;
      font-size:16px;
      border-radius:10px;
      border:1px solid #ccc;
      outline:none;
    }
    .input-group i.fas.fa-user,
    .input-group i.fas.fa-lock,
    .input-group i.fas.fa-id-card {
      position:absolute;
      left:12px;
      top:50%;
      transform:translateY(-50%);
      color:#888;
    }
    .input-group.password .fa-eye,
    .input-group.password .fa-eye-slash {
      position:absolute;
      right:12px;
      top:50%;
      transform:translateY(-50%);
      cursor:pointer;
      color:#888;
    }

    .btn {
      width:100%;
      background:#002f6c;
      color:#fff;
      border:none;
      padding:12px;
      font-size:15px;
      border-radius:8px;
      cursor:pointer;
      transition:background 0.3s;
    }
    .btn:hover { background:#001d44; }

    .recover {
      text-align:right;
      margin-top:10px;
    }
    .recover a {
      font-size:13px;
      color:#002f6c;
      text-decoration:none;
      font-weight:500;
    }
    .recover a:hover { text-decoration:underline; }

    .error-result {
      background-color:#721c24;
      color:#fff;
      border:1px solid #721c24;
      padding:15px 20px;
      margin-bottom:15px;
      border-radius:6px;
      font-size:14px;
      box-shadow:0 2px 4px rgba(0,0,0,0.1);
    }

    /* Real-time validation styles */
    .input-group input.valid { border-color:#10b981; background:#f0fdf4; }
    .input-group input.invalid { border-color:#ef4444; background:#fef2f2; }
    .input-group .validation-icon { position:absolute; right:12px; top:50%; transform:translateY(-50%); font-size:18px; display:none; }
    .input-group .validation-icon.valid { color:#10b981; display:block; }
    .input-group .validation-icon.invalid { color:#ef4444; display:block; }
    .input-group.password .validation-icon { right:40px; }
    .validation-msg { font-size:12px; color:#ef4444; margin-top:4px; display:none; padding-left:2px; }
    .validation-msg.show { display:block; }
    .validation-msg.success { color:#10b981; }

    @media(max-width:768px) {
      .wrapper { flex-direction:column; border-radius:0; box-shadow:none; height:100vh; }
      .left-side, .right-side { padding:30px; width:100%; }
      .left-side { border-radius:0 0 15px 15px; }
    }
  </style>
</head>
<body>
<div class="wrapper">
  <!-- Left Panel -->
  <div class="left-side">
    <img src="images/au.png" alt="AU Logo">
    <h2>Araullo University</h2>
    <p>Maharlika Highway, Brgy. Bitas,<br>Cabanatuan City, 3100 Nueva Ecija, Philippines</p>
  </div>

  <!-- Right Panel -->
  <div class="right-side">
    <img src="images/phinma.png" alt="PHINMA Logo" class="logo">
    <h1 class="form-title">Administrator Login</h1>

    <?php if(!empty($errors['login'])): ?>
      <div class="error-result"><?= htmlspecialchars($errors['login']) ?></div>
    <?php endif; ?>

    <form method="POST" action="" id="adminLoginForm" novalidate>
      <div class="input-group">
        <i class="fas fa-user"></i>
        <input type="text" name="UserName" id="username" placeholder="Enter Username" required data-validate="required" />
        <i class="fas fa-check-circle validation-icon"></i>
        <div class="validation-msg" id="usernameError"></div>
      </div>

      <div class="input-group password">
        <i class="fas fa-lock"></i>
        <input type="password" name="Password" id="password" placeholder="Password" required data-validate="required" />
        <i class="fas fa-check-circle validation-icon"></i>
        <i id="eye" class="fa fa-eye" onclick="togglePassword()"></i>
        <div class="validation-msg" id="passwordError"></div>
      </div>

      <p class="recover"><a href="recoverpassword.php">Recover Password</a></p>

      <input type="submit" name="Login" class="btn" value="Sign In" id="adminLoginBtn" />
    </form>
  </div>
</div>

<script>
function togglePassword(){
  const passwordField = document.getElementById("password");
  const eyeIcon = document.getElementById("eye");
  if(passwordField.type === "password"){
    passwordField.type = "text";
    eyeIcon.classList.remove("fa-eye");
    eyeIcon.classList.add("fa-eye-slash");
  } else {
    passwordField.type = "password";
    eyeIcon.classList.remove("fa-eye-slash");
    eyeIcon.classList.add("fa-eye");
  }
}

// ==== REAL-TIME VALIDATION SYSTEM ====
const AdminValidation = {
  validators: {
    required: (value) => {
      if (!value || value.trim() === '') return { valid: false, message: 'This field is required' };
      if (value.trim().length < 3) return { valid: false, message: 'Must be at least 3 characters' };
      return { valid: true, message: 'Valid' };
    }
  },
  
  validate(input) {
    const validationType = input.dataset.validate;
    if (!validationType) return { valid: true };
    
    const validator = this.validators[validationType];
    if (!validator) return { valid: true };
    
    return validator(input.value);
  },
  
  showValidation(input, result) {
    const group = input.closest('.input-group');
    if (!group) return;
    
    const icon = group.querySelector('.validation-icon');
    const msg = group.querySelector('.validation-msg');
    
    // Update input styling
    input.classList.remove('valid', 'invalid');
    if (result.valid) {
      input.classList.add('valid');
    } else {
      input.classList.add('invalid');
    }
    
    // Update icon
    if (icon) {
      icon.classList.remove('valid', 'invalid');
      if (result.valid) {
        icon.classList.add('valid');
        icon.classList.remove('fa-times-circle');
        icon.classList.add('fa-check-circle');
      } else {
        icon.classList.add('invalid');
        icon.classList.remove('fa-check-circle');
        icon.classList.add('fa-times-circle');
      }
    }
    
    // Update message
    if (msg) {
      msg.textContent = result.message;
      msg.classList.remove('show', 'success');
      if (!result.valid) {
        msg.classList.add('show');
      } else {
        msg.classList.add('show', 'success');
        setTimeout(() => msg.classList.remove('show'), 2000);
      }
    }
    
    return result.valid;
  },
  
  validateForm(form) {
    const inputs = form.querySelectorAll('input[data-validate]');
    let allValid = true;
    
    inputs.forEach(input => {
      const result = this.validate(input);
      const isValid = this.showValidation(input, result);
      if (!isValid) allValid = false;
    });
    
    return allValid;
  }
};

// Attach real-time validation
document.querySelectorAll('input[data-validate]').forEach(input => {
  // Validate on blur
  input.addEventListener('blur', function() {
    if (this.value) {
      const result = AdminValidation.validate(this);
      AdminValidation.showValidation(this, result);
    }
  });
  
  // Validate on input
  input.addEventListener('input', function() {
    if (this.classList.contains('valid') || this.classList.contains('invalid')) {
      const result = AdminValidation.validate(this);
      AdminValidation.showValidation(this, result);
    }
  });
});

// Form submission validation
const adminForm = document.getElementById('adminLoginForm');
adminForm?.addEventListener('submit', function(e) {
  if (!AdminValidation.validateForm(this)) {
    e.preventDefault();
    const firstError = this.querySelector('.invalid');
    if (firstError) {
      firstError.focus();
    }
  }
});
</script>
</body>
</html>

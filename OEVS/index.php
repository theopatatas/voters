<?php session_start();
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Check maintenance mode
require_once 'dbcon.php';
try {
    $maintenanceStmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'maintenance_mode'");
    $maintenanceRow = $maintenanceStmt->fetch();
    $maintenanceMode = $maintenanceRow['setting_value'] ?? '0';
    
    if ($maintenanceMode == '1') {
        header('Location: maintenance.php');
        exit;
    }
} catch (PDOException $e) {
    // If settings table doesn't exist yet, allow access
    $maintenanceMode = '0';
}

/* Flags & prefills set by register_account.php / login.php */
/*$showRegister  = !empty($_SESSION['show_register']);
$regErr        = $_SESSION['register_error'] ?? null;*/
$prefill       = $_SESSION['prefill'] ?? [];
$prefill_login = $_SESSION['prefill_login'] ?? '';

/* Flashes */
$loginErr = $_SESSION['login_error'] ?? null;
$regOk    = $_SESSION['register_success'] ?? null;

/* Clear one-time flashes */
unset($_SESSION['show_register'], $_SESSION['register_error'], $_SESSION['prefill'],
      $_SESSION['prefill_login'], $_SESSION['login_error'], $_SESSION['register_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login | OEVS Voting 2025</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; color: #333;
      min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
    .container { width: 90%; max-width: 1000px; background: #fff; display: flex; border-radius: 15px; overflow: hidden;
      box-shadow: 0 20px 40px rgba(0,0,0,.05); }
    .left { flex: 1; color:#fff; padding:40px; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center;
      background: linear-gradient(135deg,#2a0944 0%,#6a1b4d 35%,#b13a28 70%,#f0a500 100%); position:relative; overflow:hidden; }
    .left::before{content:"";position:absolute;inset:0;background:
      radial-gradient(circle at top left, rgba(255,255,255,.06), transparent 70%),
      radial-gradient(circle at bottom right, rgba(0,0,0,.2), transparent 70%);}
    .left > * { position: relative; z-index: 1; }
    .left img{width:120px;margin-bottom:25px;}
    .left h2{font-size:24px;margin-bottom:10px;}
    .left p{font-size:14px;line-height:1.6;opacity:.9;}
    .right{flex:1;padding:50px 40px;background:#fff;display:flex;flex-direction:column;justify-content:center;}
    .right img{width:180px;display:block;margin:0 auto 30px;}
    .right h1{font-size:22px;color:#002f6c;text-align:center;margin-bottom:20px;letter-spacing:1px;}
    form{width:100%}
    .input-group{position:relative;margin-bottom:8px;}
    .input-wrapper{position:relative; display:block;}
    .input-group input,.input-group select{ width:100%; padding:12px 50px 12px 42px; font-size:15px; border-radius:10px; border:2px solid #d1d5db; outline:none; background:#fff; transition:all .3s ease; appearance:none; display:block;}
    .input-group select{
      background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 20 20' fill='%236b7280'%3E%3Cpath fill-rule='evenodd' d='M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z' clip-rule='evenodd'/%3E%3C/svg%3E"); 
      background-repeat:no-repeat; 
      background-position:right 12px center; 
      background-size:20px 20px;
      padding-right:45px;
      cursor:pointer;
      font-weight:500;
      color:#374151;
    }
    .input-group select option{
      padding:12px;
      font-size:15px;
      background:#fff;
      color:#1f2937;
      font-weight:normal;
    }
    .input-group select option:first-child{
      color:#9ca3af;
      font-weight:400;
    }
    .input-group select::-ms-expand{display:none;}
    .input-group input:focus,.input-group select:focus{border-color:#002f6c; box-shadow:0 0 0 3px rgba(0,47,108,0.1);}
    .input-group input.valid{border-color:#10b981; background:#ffffff;}
    .input-group input.invalid{border-color:#ef4444; background:#ffffff;}
    .input-group select.valid{
      border-color:#10b981; 
      background-color:#ffffff; 
      background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 20 20' fill='%2310b981'%3E%3Cpath fill-rule='evenodd' d='M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z' clip-rule='evenodd'/%3E%3C/svg%3E");
    }
    .input-group select.invalid{
      border-color:#ef4444; 
      background-color:#ffffff; 
      background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 20 20' fill='%23ef4444'%3E%3Cpath fill-rule='evenodd' d='M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z' clip-rule='evenodd'/%3E%3C/svg%3E");
    }
    .input-group select:hover{border-color:#9ca3af;}
    .input-group .left-icon{position:absolute; left:14px; top:14px; color:#6b7280; pointer-events:none; transition:color .3s; font-size:17px; z-index:10; line-height:1; width:20px; height:20px; display:flex; align-items:center; justify-content:center;}
    .input-group.is-valid .left-icon{color:#10b981;}
    .input-group.is-invalid .left-icon{color:#ef4444;}
    .input-group .validation-icon{position:absolute; right:14px; top:14px; font-size:18px; opacity:0; transition:opacity .25s ease, color .25s ease; line-height:1; width:20px; height:20px; display:flex; align-items:center; justify-content:center; pointer-events:none;}
    .input-group .validation-icon.valid{color:#10b981; opacity:1;}
    .input-group .validation-icon.invalid{color:#ef4444; opacity:1;}
    .input-group.has-eye-btn .validation-icon{right:46px;}
    .input-group .eye-btn{position:absolute; right:14px; top:10px; border:none; background:transparent; cursor:pointer; padding:6px; line-height:1; color:#6b7280; font-size:16px; transition:all .2s; display:flex; align-items:center; justify-content:center; width:28px; height:28px; border-radius:4px;}
    .input-group .eye-btn:hover{color:#002f6c; background:rgba(0,47,108,0.05);}
    .input-group .eye-btn:focus{outline:2px solid #002f6c; outline-offset:2px; border-radius:6px;}
    .validation-msg{font-size:12px; font-weight:500; margin-top:6px; margin-bottom:16px; padding:6px 10px; border-radius:6px; display:none; opacity:0; transform:translateY(-4px); transition:all .3s ease;}
    .validation-msg.show{display:block; opacity:1; transform:translateY(0);}
    .validation-msg:not(.success){background:#fef2f2; color:#dc2626; border-left:3px solid #ef4444;}
    .validation-msg.success{background:#f0fdf4; color:#15803d; border-left:3px solid #10b981;}
    .btn{width:100%; background:#002f6c; color:#fff; border:none; padding:14px; font-size:16px; font-weight:600; border-radius:10px; cursor:pointer; transition:all .3s; margin-top:10px; box-shadow:0 2px 4px rgba(0,47,108,0.2);}
    .btn:hover:not(:disabled){background:#001d44; box-shadow:0 4px 8px rgba(0,47,108,0.3); transform:translateY(-1px);}
    .btn:active:not(:disabled){transform:translateY(0);}
    .btn:disabled{opacity:0.6; cursor:not-allowed;}
    .switch{text-align:center;margin-top:15px;}
    .switch a{color:#002f6c;font-weight:600;text-decoration:none;transition:color .2s;}
    .switch a:hover{color:#001d44;text-decoration:underline;}
    .flash{ position:relative; display:flex; align-items:center; gap:10px; padding:12px 40px 12px 14px; border-radius:8px; margin-bottom:16px;
      transition: opacity .35s ease, transform .35s ease, max-height .35s ease, margin .35s ease, padding .35s ease; opacity:1; transform:translateY(0); max-height:200px; box-shadow:0 2px 4px rgba(0,0,0,0.08);}
    .error-msg{background:#fef2f2;border-left:4px solid #ef4444;color:#991b1b}
    .success-msg{background:#ecfdf5;border-left:4px solid #10b981;color:#065f46}
    .flash.hide{ opacity:0; transform:translateY(-6px); max-height:0; margin:0; padding-top:0; padding-bottom:0; }
    .flash-close{position:absolute; right:12px; top:50%; transform:translateY(-50%); border:none; background:transparent; cursor:pointer; font-size:20px; line-height:1; color:inherit; opacity:0.7; transition:opacity .2s;}
    .flash-close:hover{opacity:1;}
    .flash-close:focus{ outline:2px solid #cfe3ff; border-radius:6px; }
    .password-strength{margin-top:8px; height:6px; background:#e5e7eb; border-radius:3px; overflow:hidden; display:none; box-shadow:inset 0 1px 2px rgba(0,0,0,0.1);}
    .password-strength.show{display:block;}
    .password-strength-bar{height:100%; transition:width .4s ease, background-color .4s ease; width:0; border-radius:3px;}
    .password-strength-bar.weak{background:linear-gradient(90deg, #ef4444, #f87171); width:33%;}
    .password-strength-bar.medium{background:linear-gradient(90deg, #f59e0b, #fbbf24); width:66%;}
    .password-strength-bar.strong{background:linear-gradient(90deg, #10b981, #34d399); width:100%;}
    .password-strength-text{font-size:11px; font-weight:600; margin-top:5px; display:none; letter-spacing:0.3px;}
    .password-strength-text.show{display:block;}
    @media (max-width:768px){.container{flex-direction:column}.left,.right{width:100%;padding:30px}.left{border-radius:15px 15px 0 0}.right{border-radius:0 0 15px 15px}}
  </style>
</head>
<body>

  <div class="container">
    <!-- Left -->
    <div class="left">
      <img src="pic/au.png" alt="Araullo University Logo">
      <h2>Araullo University</h2>
      <p>Maharlika Highway, Brgy. Bitas,<br>Cabanatuan City, 3100 Nueva Ecija,<br>Philippines</p>
    </div>

    <!-- Right -->
    <div class="right">
      <img src="pic/phinma.png" alt="PHINMA Logo">
      <h1>STUDENT ELECTION</h1>

      <!-- Login flashes -->
      <?php if (!empty($loginErr)): ?>
        <div class="error-msg flash" role="alert" aria-live="polite">
          <span><?= h($loginErr) ?></span>
          <button type="button" class="flash-close" aria-label="Dismiss">&times;</button>
        </div>
      <?php endif; ?>

      <?php if (!empty($regOk)): ?>
        <div class="success-msg flash" role="status" aria-live="polite">
          <span><?= h($regOk) ?></span>
          <button type="button" class="flash-close" aria-label="Dismiss">&times;</button>
        </div>
      <?php endif; ?>

      <!-- Login (SchoolID only) -->
      <form id="loginForm" action="login.php" method="POST" autocomplete="on" novalidate
            style="display: <?= $showRegister ? 'none' : 'block' ?>;">
        <div class="input-group">
          <i class="fas fa-id-card left-icon"></i>
          <input
            type="text"
            name="SchoolID"
            id="loginSchoolID"
            placeholder="Student Number (00-0000-000000)"
            value="<?= h($prefill_login) ?>"
            required
            autocomplete="username"
            data-validate="schoolid"
            maxlength="14"
          >
          <i class="fas fa-check-circle validation-icon"></i>
          <div class="validation-msg" id="loginSchoolIDError"></div>
        </div>
        <div class="input-group has-eye-btn">
          <i class="fas fa-lock left-icon"></i>
          <input type="password" name="Password" id="password" placeholder="Password" required autocomplete="current-password" data-validate="required">
          <button type="button" class="eye-btn" data-target="#password" aria-label="Show password">
            <i class="fas fa-eye"></i>
          </button>
          <i class="fas fa-check-circle validation-icon"></i>
          <div class="validation-msg" id="passwordError"></div>
        </div>
        <button type="submit" class="btn" name="Login" id="loginBtn">Login</button>

        <div style="text-align:right; margin-top:8px;">
          <a href="recoverpassword.php" style="font-size:14px; color:#002f6c; text-decoration:none;">Forgot Password?</a>
        </div>

     <!--   <div class="switch">
          <a href="register_account.php" id="showRegister" data-toggle="inline">Create an account</a>
        </div> -->
      </form>

      <!-- Register error -->
      <?php if (!empty($regErr)): ?>
        <div class="error-msg flash" role="alert" aria-live="polite"
             style="display: <?= $showRegister ? 'block' : 'none' ?>;">
          <span><?= h($regErr) ?></span>
          <button type="button" class="flash-close" aria-label="Dismiss">&times;</button>
        </div>
      <?php endif; ?>

      <!-- Register -->
      <!--<form id="registerForm" action="register_account.php" method="POST" novalidate
            style="display: ;">

        <div class="input-group">
          <i class="fas fa-id-card left-icon"></i>
          <input type="text" name="SchoolID" id="regSchoolID" placeholder="Student Number (00-0000-000000)"
                 value="<?= h($prefill['SchoolID'] ?? '') ?>" required data-validate="schoolid" maxlength="14">
          <i class="fas fa-check-circle validation-icon"></i>
          <div class="validation-msg" id="regSchoolIDError"></div>
        </div>

        <div class="input-group">
          <i class="fas fa-user left-icon"></i>
          <input type="text" name="FullName" id="regFullName" placeholder="Full Name"
                 value="<?= h($prefill['FullName'] ?? '') ?>" required data-validate="fullname">
          <i class="fas fa-check-circle validation-icon"></i>
          <div class="validation-msg" id="regFullNameError"></div>
        </div>

        <div class="input-group">
          <i class="fas fa-envelope left-icon"></i>
          <input type="email" name="Email" id="regEmail" placeholder="School Email (@phinmaed.com)"
                 value="<?= h($prefill['Email'] ?? '') ?>" required data-validate="phinmaemail">
          <i class="fas fa-check-circle validation-icon"></i>
          <div class="validation-msg" id="regEmailError"></div>
        </div>

        <div class="input-group">
          <i class="fas fa-building left-icon"></i>
          <select name="Department" id="dept" required data-validate="select">
            <option value="">Select Department</option>
            <?php foreach (['CMA','CELA','CCJE','COE','CAHS','CIT','CAS'] as $opt): ?>
              <option value="<?= $opt ?>" <?= (($prefill['Department'] ?? '') === $opt) ? 'selected' : '' ?>><?= $opt ?></option>
            <?php endforeach; ?>
          </select>
          <i class="fas fa-check-circle validation-icon"></i>
          <div class="validation-msg" id="deptError"></div>
        </div>

        
        <input type="hidden" name="Campus" id="regCampus" value="AU South">

       
        <div class="input-group">
          <i class="fas fa-calendar-alt left-icon"></i>
          <select name="Year" id="regYear" required data-validate="select">
            <option value="">Select Year Level</option>
            <?php
              $years = ['1st Year','2nd Year','3rd Year','4th Year'];
              $selYear = $prefill['Year'] ?? '';
              foreach ($years as $y): ?>
                <option value="<?= $y ?>" <?= ($selYear === $y ? 'selected' : '') ?>><?= $y ?></option>
            <?php endforeach; ?>
          </select>
          <i class="fas fa-check-circle validation-icon"></i>
          <div class="validation-msg" id="regYearError"></div>
        </div>

        Course (auto filtered by Department; CAS = all courses) 
        <div class="input-group">
          <i class="fas fa-graduation-cap left-icon"></i>
          <select name="Course" id="course" required data-validate="select">
            <option value="">Select Course</option>
          </select>
          <i class="fas fa-check-circle validation-icon"></i>
          <div class="validation-msg" id="courseError"></div>
        </div>

        <div class="input-group has-eye-btn">
          <i class="fas fa-lock left-icon"></i>
          <input type="password" name="Password" id="regPassword" placeholder="Create Password (min 8 characters)" minlength="8" required data-validate="password">
          <button type="button" class="eye-btn" data-target="#regPassword" aria-label="Show password">
            <i class="fas fa-eye"></i>
          </button>
          <i class="fas fa-check-circle validation-icon"></i>
          <div class="validation-msg" id="regPasswordError"></div>
          <div class="password-strength">
            <div class="password-strength-bar"></div>
          </div>
          <div class="password-strength-text"></div>
        </div>

        <div class="input-group has-eye-btn">
          <i class="fas fa-lock left-icon"></i>
          <input type="password" name="ConfirmPassword" id="regConfirm" placeholder="Confirm Password" minlength="8" required data-validate="confirmpassword">
          <button type="button" class="eye-btn" data-target="#regConfirm" aria-label="Show password">
            <i class="fas fa-eye"></i>
          </button>
          <i class="fas fa-check-circle validation-icon"></i>
          <div class="validation-msg" id="regConfirmError"></div>
        </div>

        <button type="submit" class="btn" name="Register" id="registerBtn">Register</button>
        <div class="switch"><a href="#" id="showLogin">Back to login</a></div>
      </form>
    </div>
  </div>
              -->
  <script>
    const loginForm    = document.getElementById('loginForm');
    /* const registerForm = document.getElementById('registerForm');
    const showRegister = document.getElementById('showRegister');*/
    const showLogin    = document.getElementById('showLogin');

    // Respect server flag on first paint
    (function(){
      const show = <?= $showRegister ? 'true' : 'false' ?>;
      if (show && loginForm && registerForm) {
        loginForm.style.display = 'none';
        registerForm.style.display = 'block';
      }
    })();

    // Create Account behavior (toggle inline unless user opens in new tab)
    showRegister?.addEventListener('click', (e) => {
      const inline = showRegister.dataset.toggle === 'inline' && registerForm;
      const metaOpen = e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1;
      if (inline && !metaOpen) {
        e.preventDefault();
        loginForm.style.display = 'none';
        registerForm.style.display = 'block';
      }
    });

    // Back to login
    showLogin?.addEventListener('click', (e) => {
      e.preventDefault();
      registerForm.style.display = 'none';
      loginForm.style.display = 'block';
    });

    // Eye toggle (login + both register passwords)
    document.querySelectorAll('.eye-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const input = document.querySelector(btn.dataset.target);
        const icon  = btn.querySelector('i');
        if (!input) return;
        const showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        icon.classList.toggle('fa-eye', showing);
        icon.classList.toggle('fa-eye-slash', !showing);
        btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
      });
    });

    // ---- Course filtering by Department (CAS = all courses) ----
    const deptEl   = document.getElementById('dept');
    const courseEl = document.getElementById('course');

    const COURSES_ALL = [
      'Bachelor of Science in Accountancy',
      'Bachelor of Science in Hospitality Management',
      'Bachelor of Science in Tourism Management',
      'Bachelor of Science in Entrepreneurship',
      'Bachelor of Science in Business Administration',
      'Bachelor of Science in Management Accounting',
      'Bachelor of Science in Accounting Information System',
      'Bachelor of Elementary Education',
      'Bachelor of Secondary Education',
      'Bachelor of Arts in Political Science',
      'Bachelor of Science in Criminology',
      'Bachelor of Science in Civil Engineering',
      'Bachelor of Science in Nursing',
      'Bachelor of Science in Pharmacy',
      'Bachelor of Science in Midwifery',
      'Bachelor of Science in Information Technology'
    ];

    const COURSE_MAP = {
      CMA: [
        'Bachelor of Science in Accountancy',
        'Bachelor of Science in Hospitality Management',
        'Bachelor of Science in Tourism Management',
        'Bachelor of Science in Entrepreneurship',
        'Bachelor of Science in Business Administration',
        'Bachelor of Science in Management Accounting',
        'Bachelor of Science in Accounting Information System'
      ],
      CELA: [
        'Bachelor of Elementary Education',
        'Bachelor of Secondary Education',
        'Bachelor of Arts in Political Science'
      ],
      CCJE: [
        'Bachelor of Science in Criminology'
      ],
      COE: [
        'Bachelor of Science in Civil Engineering'
      ],
      CAHS: [
        'Bachelor of Science in Nursing',
        'Bachelor of Science in Pharmacy',
        'Bachelor of Science in Midwifery'
      ],
      CIT: [
        'Bachelor of Science in Information Technology'
      ],
      CAS: COURSES_ALL // all courses
    };

    const PREF_DEPT   = <?= json_encode($prefill['Department'] ?? '') ?>;
    const PREF_COURSE = <?= json_encode($prefill['Course'] ?? '') ?>;

    function populateCourses(dept, preselect = '') {
      courseEl.innerHTML = '<option value="">Select Course</option>';
      const list = COURSE_MAP[dept] || [];
      list.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c;
        opt.textContent = c;
        if (preselect && preselect === c) opt.selected = true;
        courseEl.appendChild(opt);
      });
    }

    deptEl?.addEventListener('change', () => {
      populateCourses(deptEl.value, '');
    });

    (function initCourse(){
      const currentDept = deptEl ? (deptEl.value || PREF_DEPT) : '';
      const currentCourse = PREF_COURSE || '';
      if (currentDept) populateCourses(currentDept, currentCourse);
    })();

    // FLASH AUTO-HIDE (4s) + CLOSE
    (function(){
      const flashes = document.querySelectorAll('.flash');
      flashes.forEach(f => {
        const btn = f.querySelector('.flash-close');
        if (btn) btn.addEventListener('click', () => {
          f.classList.add('hide'); setTimeout(() => f.remove(), 400);
        });
        setTimeout(() => {
          f.classList.add('hide'); setTimeout(() => f.remove(), 400);
        }, 4000);
      });
    })();

    // ==== REAL-TIME VALIDATION SYSTEM ====
    const ValidationSystem = {
      validators: {
        schoolid: (value) => {
          if (!value) return { valid: false, message: 'Student Number is required' };
          if (!/^\d{2}-\d{4}-\d{6}$/.test(value)) {
            return { valid: false, message: 'Format must be: 00-0000-000000' };
          }
          return { valid: true, message: 'Valid Student Number' };
        },
        
        fullname: (value) => {
          if (!value) return { valid: false, message: 'Full name is required' };
          if (value.trim().length < 3) return { valid: false, message: 'Please enter your full name' };
          if (!/^[a-zA-Z\s.'-]+$/.test(value)) return { valid: false, message: 'Only letters and spaces allowed' };
          const parts = value.trim().split(/\s+/);
          if (parts.length < 2) return { valid: false, message: 'Please enter first and last name' };
          return { valid: true, message: 'Valid name' };
        },
        
        phinmaemail: (value) => {
          if (!value) return { valid: false, message: 'Email is required' };
          const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
          if (!emailRegex.test(value)) return { valid: false, message: 'Invalid email format' };
          const lower = value.toLowerCase();
          if (!lower.endsWith('@phinmaed.com') && !lower.endsWith('@phinmaed.edu.ph')) {
            return { valid: false, message: 'Must use PHINMAED email (@phinmaed.com)' };
          }
          return { valid: true, message: 'Valid PHINMAED email' };
        },
        
        password: (value) => {
          if (!value) return { valid: false, message: 'Password is required' };
          if (value.length < 8) return { valid: false, message: 'Minimum 8 characters required' };
          
          // Check password strength
          let strength = 0;
          if (value.length >= 8) strength++;
          if (value.length >= 12) strength++;
          if (/[a-z]/.test(value) && /[A-Z]/.test(value)) strength++;
          if (/[0-9]/.test(value)) strength++;
          if (/[^a-zA-Z0-9]/.test(value)) strength++;
          
          return { valid: true, message: 'Valid password', strength };
        },
        
        confirmpassword: (value, originalPassword) => {
          if (!value) return { valid: false, message: 'Please confirm your password' };
          if (value !== originalPassword) return { valid: false, message: 'Passwords do not match' };
          return { valid: true, message: 'Passwords match' };
        },
        
        select: (value) => {
          if (!value || value === '') return { valid: false, message: 'Please make a selection' };
          return { valid: true, message: 'Selected' };
        },
        
        required: (value) => {
          if (!value || value.trim() === '') return { valid: false, message: 'This field is required' };
          return { valid: true, message: 'Valid' };
        }
      },
      
      validate(input) {
        const validationType = input.dataset.validate;
        if (!validationType) return { valid: true };
        
        const validator = this.validators[validationType];
        if (!validator) return { valid: true };
        
        let result;
        if (validationType === 'confirmpassword') {
          const passwordInput = document.getElementById('regPassword');
          result = validator(input.value, passwordInput ? passwordInput.value : '');
        } else {
          result = validator(input.value);
        }
        
        return result;
      },
      
      showValidation(input, result) {
        const group = input.closest('.input-group');
        if (!group) return;
        
        const icon = group.querySelector('.validation-icon');
        const msg = group.querySelector('.validation-msg');
        
        // Update input styling
        input.classList.remove('valid', 'invalid');
        group.classList.remove('is-valid', 'is-invalid');
        if (result.valid) {
          input.classList.add('valid');
          group.classList.add('is-valid');
        } else {
          input.classList.add('invalid');
          group.classList.add('is-invalid');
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
            // Hide success message after 2s
            setTimeout(() => msg.classList.remove('show'), 2000);
          }
        }
        
        return result.valid;
      },
      
      showPasswordStrength(password) {
        const strengthBar = document.querySelector('.password-strength');
        const strengthBarInner = document.querySelector('.password-strength-bar');
        const strengthText = document.querySelector('.password-strength-text');
        
        if (!password || password.length === 0) {
          strengthBar?.classList.remove('show');
          strengthText?.classList.remove('show');
          return;
        }
        
        strengthBar?.classList.add('show');
        strengthText?.classList.add('show');
        
        let strength = 0;
        if (password.length >= 8) strength++;
        if (password.length >= 12) strength++;
        if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^a-zA-Z0-9]/.test(password)) strength++;
        
        strengthBarInner.classList.remove('weak', 'medium', 'strong');
        
        if (strength <= 2) {
          strengthBarInner.classList.add('weak');
          strengthText.textContent = 'Weak password';
          strengthText.style.color = '#ef4444';
        } else if (strength <= 3) {
          strengthBarInner.classList.add('medium');
          strengthText.textContent = 'Medium strength';
          strengthText.style.color = '#f59e0b';
        } else {
          strengthBarInner.classList.add('strong');
          strengthText.textContent = 'Strong password';
          strengthText.style.color = '#10b981';
        }
      },
      
      validateForm(form) {
        const inputs = form.querySelectorAll('input[data-validate], select[data-validate]');
        let allValid = true;
        
        inputs.forEach(input => {
          const result = this.validate(input);
          const isValid = this.showValidation(input, result);
          if (!isValid) allValid = false;
        });
        
        return allValid;
      }
    };
    
    // Auto-format Student ID as user types
    function formatStudentID(input) {
      let value = input.value.replace(/\D/g, ''); // Remove non-digits
      if (value.length > 12) value = value.slice(0, 12);
      
      let formatted = '';
      if (value.length > 0) {
        formatted = value.slice(0, 2);
      }
      if (value.length > 2) {
        formatted += '-' + value.slice(2, 6);
      }
      if (value.length > 6) {
        formatted += '-' + value.slice(6, 12);
      }
      
      input.value = formatted;
    }
    
    // Apply auto-formatting to student ID fields
    document.querySelectorAll('#loginSchoolID, #regSchoolID').forEach(input => {
      input.addEventListener('input', function() {
        const cursorPos = this.selectionStart;
        const oldLength = this.value.length;
        formatStudentID(this);
        const newLength = this.value.length;
        
        // Adjust cursor position if dashes were added
        if (newLength > oldLength) {
          this.setSelectionRange(cursorPos + 1, cursorPos + 1);
        } else {
          this.setSelectionRange(cursorPos, cursorPos);
        }
      });
    });
    
    // Attach real-time validation to all inputs
    document.querySelectorAll('input[data-validate], select[data-validate]').forEach(input => {
      // Validate on blur
      input.addEventListener('blur', function() {
        if (this.value) { // Only validate if field has content
          const result = ValidationSystem.validate(this);
          ValidationSystem.showValidation(this, result);
        }
      });
      
      // Validate on input (for text fields)
      if (input.tagName === 'INPUT') {
        input.addEventListener('input', function() {
          if (this.dataset.validate === 'password' && this.id === 'regPassword') {
            ValidationSystem.showPasswordStrength(this.value);
          }
          
          // Only show validation after user has started typing and field has been blurred once
          if (this.classList.contains('valid') || this.classList.contains('invalid')) {
            const result = ValidationSystem.validate(this);
            ValidationSystem.showValidation(this, result);
          }
          
          // For confirm password, also revalidate when typing
          if (this.id === 'regPassword') {
            const confirmInput = document.getElementById('regConfirm');
            if (confirmInput && (confirmInput.classList.contains('valid') || confirmInput.classList.contains('invalid'))) {
              const confirmResult = ValidationSystem.validate(confirmInput);
              ValidationSystem.showValidation(confirmInput, confirmResult);
            }
          }
        });
      }
      
      // Validate on change (for select fields)
      if (input.tagName === 'SELECT') {
        input.addEventListener('change', function() {
          const result = ValidationSystem.validate(this);
          ValidationSystem.showValidation(this, result);
        });
      }
    });
    
    // Form submission validation
    loginForm?.addEventListener('submit', function(e) {
      if (!ValidationSystem.validateForm(this)) {
        e.preventDefault();
        // Scroll to first error
        const firstError = this.querySelector('.invalid');
        if (firstError) {
          firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
          firstError.focus();
        }
      }
    });
    
    registerForm?.addEventListener('submit', function(e) {
      if (!ValidationSystem.validateForm(this)) {
        e.preventDefault();
        // Scroll to first error
        const firstError = this.querySelector('.invalid');
        if (firstError) {
          firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
          firstError.focus();
        }
      }
    });
    
    // Clear validation when switching forms
    showRegister?.addEventListener('click', () => {
      setTimeout(() => {
        // Clear all validation states
        document.querySelectorAll('.valid, .invalid').forEach(el => {
          el.classList.remove('valid', 'invalid');
        });
        document.querySelectorAll('.is-valid, .is-invalid').forEach(el => {
          el.classList.remove('is-valid', 'is-invalid');
        });
        document.querySelectorAll('.validation-msg.show').forEach(el => {
          el.classList.remove('show');
        });
        document.querySelectorAll('.validation-icon').forEach(el => {
          el.classList.remove('valid', 'invalid');
        });
      }, 100);
    });
    
    showLogin?.addEventListener('click', () => {
      setTimeout(() => {
        // Clear all validation states
        document.querySelectorAll('.valid, .invalid').forEach(el => {
          el.classList.remove('valid', 'invalid');
        });
        document.querySelectorAll('.is-valid, .is-invalid').forEach(el => {
          el.classList.remove('is-valid', 'is-invalid');
        });
        document.querySelectorAll('.validation-msg.show').forEach(el => {
          el.classList.remove('show');
        });
        document.querySelectorAll('.validation-icon').forEach(el => {
          el.classList.remove('valid', 'invalid');
        });
      }, 100);
    });
  </script>
</body>
</html>

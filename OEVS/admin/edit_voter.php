<?php
include('session.php');
include('dbcon.php');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) { header('Location: voters.php'); exit; }

// Fetch voter data
$stmt = mysqli_prepare($conn, "SELECT * FROM voters WHERE VoterID = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$voter = mysqli_fetch_assoc($result);

if (!$voter) {
    header('Location: voters.php?error=not_found');
    exit;
}

/* ---------- Master Departments ---------- */
$MASTER_DEPTS = ['CMA','CELA','CCJE','COE','CAHS','CIT','CAS'];

/* ---------- Canonical Department → Courses map ---------- */
$DEPT_COURSES = [
  'CMA'  => [
    'Bachelor of Science in Accountancy',
    'Bachelor of Science in Business Administration',
    'Bachelor of Science in Management Accounting',
    'Bachelor of Science in Accounting Information System',
    'Bachelor of Science in Entrepreneurship',
    'Bachelor of Science in Hospitality Management',
    'Bachelor of Science in Tourism Management',
  ],
  'CELA' => [
    'Bachelor of Science in Elementary Education',
    'Bachelor of Science in Secondary Education',
    'Bachelor of Science in Political Science',
  ],
  'CCJE' => [
    'Bachelor of Science in Criminology',
  ],
  'COE'  => [
    'Bachelor of Science in Civil Engineering',
  ],
  'CAHS' => [
    'Bachelor of Science in Nursing',
    'Bachelor of Science in Pharmacy',
    'Bachelor of Science in Midwifery',
  ],
  'CIT'  => [
    'Bachelor of Science in Information Technology',
  ],
  'CAS'  => [],
];

/* Build ALL_COURSES and fill CAS = ALL */
$ALL_COURSES = [];
foreach ($DEPT_COURSES as $list) {
  foreach ($list as $c) { if ($c !== '' && !in_array($c, $ALL_COURSES, true)) $ALL_COURSES[] = $c; }
}
$DEPT_COURSES['CAS'] = $ALL_COURSES;

$esc = fn($v)=>htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Voter - Online Election Voting System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root{
      --primary:#002f6c; --accent:#0056b3; --bg:#f4f6f8; --white:#fff;
      --shadow:0 4px 12px rgba(0,0,0,.1); --radius:14px;
    }
    *{ box-sizing:border-box; }
    body{
      font-family:'Inter',sans-serif; background:var(--bg); margin:0; color:#1f2937;
    }
    .wrap{
      max-width:900px; margin:28px auto; padding:0 16px;
    }
    .top-row{
      display:flex; align-items:center; justify-content:space-between; margin-bottom:20px;
    }
    .back-btn{
      display:inline-flex; align-items:center; gap:8px;
      background:#fff; color:#2563eb; border:2px solid #2563eb;
      padding:10px 16px; border-radius:8px; text-decoration:none; font-weight:700;
    }
    .back-btn:hover{ background:#eff6ff; }
    
    .card{
      background:var(--white); border-radius:var(--radius);
      box-shadow:var(--shadow); padding:32px;
    }
    .card-header{
      display:flex; align-items:center; gap:12px; margin-bottom:20px;
      color:var(--primary);
    }
    .card-header h1{ font-size:24px; margin:0; font-weight:700; }
    
    .form-grid{
      display:grid; grid-template-columns:1fr 1fr; gap:20px;
    }
    .form-group{
      display:flex; flex-direction:column;
    }
    .form-group.full{
      grid-column:span 2;
    }
    
    label{
      font-weight:600; font-size:14px; margin-bottom:8px; color:#374151;
    }
    label .required{ color:#dc2626; }
    
    input[type="text"],
    input[type="email"],
    input[type="password"],
    select{
      width:100%; padding:12px; border:1px solid #d1d5db; border-radius:8px;
      font-family:inherit; font-size:14px; outline:none; transition:all .2s;
    }
    input:focus, select:focus{
      border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,.15);
    }
    
    .actions{
      display:flex; gap:12px; margin-top:32px; justify-content:flex-end;
    }
    .btn{
      padding:12px 24px; border-radius:8px; font-weight:700;
      cursor:pointer; border:none; display:inline-flex; align-items:center; gap:8px;
      transition:all .2s; font-size:14px;
    }
    .btn-primary{
      background:linear-gradient(135deg, #002f6c, #0056b3); color:#fff;
    }
    .btn-primary:hover{
      transform:translateY(-2px); box-shadow:0 6px 16px rgba(0,47,108,0.2);
    }
    .btn-secondary{
      background:#6b7280; color:#fff;
    }
    .btn-secondary:hover{ background:#4b5563; }
    
    .alert{
      padding:16px; border-radius:8px; margin-bottom:20px; font-weight:500;
    }
    .alert-success{
      background:#d1fae5; color:#065f46; border:1px solid #a7f3d0;
    }
    .alert-error{
      background:#fee2e2; color:#991b1b; border:1px solid #fca5a5;
    }
    
    @media (max-width:768px){
      .form-grid{ grid-template-columns:1fr; }
      .form-group.full{ grid-column:span 1; }
      .actions{ flex-direction:column; }
      .btn{ width:100%; justify-content:center; }
    }
  </style>
</head>
<body>
  <?php $activePage = 'voters'; include 'header.php'; ?>
  
  <div class="wrap">
    <div class="top-row">
      <a class="back-btn" href="voters.php">
        <i class="fas fa-arrow-left"></i> Back to Voters
      </a>
    </div>
    
    <?php if (isset($_GET['success'])): ?>
      <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        Voter updated successfully!
      </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['error'])): ?>
      <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?php
          $error = $_GET['error'];
          if ($error === 'not_found') echo 'Voter not found.';
          elseif ($error === 'update_failed') echo 'Failed to update voter.';
          else echo 'An error occurred.';
        ?>
      </div>
    <?php endif; ?>
    
    <div class="card">
      <div class="card-header">
        <i class="fas fa-user-edit"></i>
        <h1>Edit Voter #<?= $esc($voter['VoterID']) ?></h1>
      </div>
      
      <form method="POST" action="update_voter.php">
        <input type="hidden" name="VoterID" value="<?= $esc($voter['VoterID']) ?>">
        
        <div class="form-grid">
          <div class="form-group">
            <label>
              First Name <span class="required">*</span>
            </label>
            <input type="text" name="FirstName" value="<?= $esc($voter['FirstName']) ?>" required>
          </div>
          
          <div class="form-group">
            <label>
              Last Name <span class="required">*</span>
            </label>
            <input type="text" name="LastName" value="<?= $esc($voter['LastName']) ?>" required>
          </div>
          
          <div class="form-group">
            <label>Middle Name</label>
            <input type="text" name="MiddleName" value="<?= $esc($voter['MiddleName'] ?? '') ?>">
          </div>
          
          <div class="form-group">
            <label>
              Year Level <span class="required">*</span>
            </label>
            <select name="Year" required>
              <option value="">Select year level</option>
              <?php
              $years = ['1st year', '2nd year', '3rd year', '4th year'];
              foreach ($years as $y) {
                $sel = ($voter['Year'] === $y) ? 'selected' : '';
                echo "<option value=\"{$esc($y)}\" {$sel}>{$esc($y)}</option>";
              }
              ?>
            </select>
          </div>
          
          <div class="form-group">
            <label>
              Department <span class="required">*</span>
            </label>
            <select name="Department" id="deptSelect" required>
              <option value="">Select department</option>
              <?php foreach ($MASTER_DEPTS as $d): ?>
                <option value="<?= $esc($d) ?>" <?= $voter['Department'] === $d ? 'selected' : '' ?>>
                  <?= $esc($d) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <div class="form-group">
            <label>
              Course <span class="required">*</span>
            </label>
            <select name="Course" id="courseSelect" required>
              <option value="">Select course</option>
              <?php foreach ($ALL_COURSES as $c): ?>
                <option value="<?= $esc($c) ?>" <?= $voter['Course'] === $c ? 'selected' : '' ?>>
                  <?= $esc($c) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <div class="form-group">
            <label>
              Student ID <span class="required">*</span>
            </label>
            <input type="text" name="SchoolID" value="<?= $esc($voter['SchoolID']) ?>" required>
          </div>
          
          <div class="form-group full">
            <label>
              Phinma Email <span class="required">*</span>
            </label>
            <input type="email" name="Email" value="<?= $esc($voter['Email'] ?? $voter['UserName'] ?? '') ?>" required>
          </div>
          
          <div class="form-group full">
            <label>Password (leave blank to keep current)</label>
            <input type="password" name="Password" placeholder="Enter new password or leave blank">
          </div>
        </div>
        
        <div class="actions">
          <a href="voters.php" class="btn btn-secondary">
            <i class="fas fa-times"></i> Cancel
          </a>
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>
  
  <footer style="text-align:center; padding:24px 0; color:#6b7280; font-size:14px;">
    &copy; 2025 Online Election Voting System
  </footer>
  
  <script>
    // Department → Course mapping
    const DEPT_COURSES = <?= json_encode($DEPT_COURSES, JSON_UNESCAPED_UNICODE) ?>;
    const ALL_COURSES = <?= json_encode($ALL_COURSES, JSON_UNESCAPED_UNICODE) ?>;
    
    const deptSelect = document.getElementById('deptSelect');
    const courseSelect = document.getElementById('courseSelect');
    const currentCourse = courseSelect.value;
    
    function updateCourses(keepSelection = false) {
      const dept = deptSelect.value;
      const courses = (dept && DEPT_COURSES[dept] && DEPT_COURSES[dept].length) 
                      ? DEPT_COURSES[dept] 
                      : ALL_COURSES;
      
      const selected = keepSelection ? courseSelect.value : '';
      
      courseSelect.innerHTML = '<option value="">Select course</option>';
      courses.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c;
        opt.textContent = c;
        if (c === selected) opt.selected = true;
        courseSelect.appendChild(opt);
      });
    }
    
    deptSelect.addEventListener('change', () => updateCourses(false));
    
    // Initialize courses on load
    updateCourses(true);
  </script>
</body>
</html>
<?php
session_start();
if (empty($_SESSION['user'])) { header('Location: index.php'); exit; }
$user = $_SESSION['user'];
require __DIR__.'/dbcon.php';

// Refresh user data from database to get latest changes from admin
try {
    $schoolId = $user['school_id'] ?? $user['SchoolID'] ?? null;
    $email = $user['email'] ?? $user['Email'] ?? null;
    
    if ($schoolId) {
        $stmt = $pdo->prepare("SELECT * FROM voters WHERE SchoolID = ? LIMIT 1");
        $stmt->execute([$schoolId]);
        $freshData = $stmt->fetch(PDO::FETCH_ASSOC);
    } elseif ($email) {
        $stmt = $pdo->prepare("SELECT * FROM voters WHERE Email = ? LIMIT 1");
        $stmt->execute([$email]);
        $freshData = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Update session with fresh data if found
    if (!empty($freshData)) {
        $_SESSION['user'] = array_merge($_SESSION['user'], [
            'VoterID' => $freshData['VoterID'],
            'FirstName' => $freshData['FirstName'],
            'LastName' => $freshData['LastName'],
            'MiddleName' => $freshData['MiddleName'] ?? '',
            'name' => trim($freshData['FirstName'] . ' ' . $freshData['LastName']),
            'SchoolID' => $freshData['SchoolID'],
            'school_id' => $freshData['SchoolID'],
            'Email' => $freshData['Email'],
            'email' => $freshData['Email'],
            'Year' => $freshData['Year'],
            'year' => $freshData['Year'],
            'Course' => $freshData['Course'],
            'course' => $freshData['Course'],
            'Department' => $freshData['Department'],
            'dept' => $freshData['Department'],
            'Campus' => $freshData['Campus'],
            'campus' => $freshData['Campus'],
            'Status' => $freshData['Status'],
            'status' => $freshData['Status'],
        ]);
        $user = $_SESSION['user']; // Update local variable
    }
} catch (PDOException $e) {
    // If refresh fails, continue with cached session data
}

/* helpers */
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function photo_url($val){
  $v = trim((string)$val);
  if ($v === '') return 'pic/avatar.svg';

  // absolute web URLs or absolute server paths
  if (preg_match('~^https?://~i', $v)) return $v;
  if ($v[0] === '/') return $v;

  // normalize legacy admin prefixes saved in DB
  //   admin/upload/xxx.jpg                -> upload/xxx.jpg
  //   admin/images/candidates/xxx.jpg     -> images/candidates/xxx.jpg
  $v = preg_replace('~^admin/+(upload|images/candidates)/~i', '$1/', $v);

  // if the path (as saved) exists, use it (with cache-buster)
  $fs = __DIR__ . '/' . ltrim($v, '/');
  if (is_file($fs)) {
    $ver = @filemtime($fs);
    return $v . ($ver ? '?v='.$ver : '');
  }

  // try common locations; supports DB values that are just filenames
  $basename = basename($v);
  $candidates = [
    // preferred current locations
    "images/candidates/$basename",
    "upload/$basename",

    // also try the value as subpath under common roots
    "images/candidates/$v",
    "upload/$v",

    // other historical/fallback folders
    "admin/images/candidates/$basename",
    "admin/upload/$basename",
    "photos/$basename",
    "images/$basename",
    "pic/$basename",
    $basename,
    $v,
  ];

  foreach ($candidates as $rel) {
    $path = __DIR__ . '/' . ltrim($rel, '/');
    if (is_file($path)) {
      $ver = @filemtime($path);
      return $rel . ($ver ? '?v='.$ver : '');
    }
  }

  // final fallback
  return 'pic/avatar.svg';
}

/* voted? (accept both status/Status) */
$hasVoted = in_array(strtolower((string)($user['status'] ?? $user['Status'] ?? '')), ['voted','yes'], true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Profile | OEVS Voting 2025</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
  <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    :root{ 
      --bg:#f6f8fc; --ink:#0f2653; --muted:#5b6b86; --card:#fff; --line:#e7edf6; --soft:rgba(12,27,64,.06);
      --r:14px; --pad:18px; --gap:14px; --site-width:1320px; 
    }
    *{box-sizing:border-box} 
    html,body{height:100%; overflow-x:hidden;}
    body{
      margin:0;
      background:var(--bg);
      color:var(--ink);
      font:14px/1.55 Inter, ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      padding-bottom:env(safe-area-inset-bottom, 0px);
    }
    a{color:inherit;text-decoration:none}
    .visually-hidden{position:absolute !important;clip:rect(1px,1px,1px,1px);clip-path:inset(50%);height:1px;width:1px;overflow:hidden;white-space:nowrap}

    .container-body{
      max-width:var(--site-width);
      margin:0 auto;
      padding:0 20px;
      padding-bottom:40px;
    }
    .card{
      background:var(--card);
      border:1px solid var(--line);
      border-radius:var(--r);
      box-shadow:0 10px 28px var(--soft);
      padding:var(--pad);
    }
    .tile{
      border:1px dashed var(--line);
      border-radius:12px;
      padding:12px;
      background:#fff;
      min-height:68px;
      display:flex;
      flex-direction:column;
      justify-content:center;
    }
    .label{
      font-size:11px;
      text-transform:uppercase;
      letter-spacing:.4px;
      color:var(--muted);
      margin-bottom:4px;
      font-weight:600;
    }
    .value{
      font-size:15px;
      word-break:break-word;
      color:var(--ink);
      font-weight:500;
    }

    .profile-grid{
      display:grid;
      gap:var(--gap);
      grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
    }
    
    .profile-header{
      display:flex;
      align-items:center;
      gap:20px;
      margin-bottom:24px;
      padding:20px;
      background:linear-gradient(135deg, #f8fafc, #e2e8f0);
      border-radius:16px;
      border:1px solid var(--line);
    }
    .profile-info h1{
      margin:0 0 8px;
      font-size:24px;
      font-weight:800;
      color:var(--ink);
    }
    .profile-info .subtitle{
      font-size:16px;
      color:var(--muted);
      font-weight:600;
    }
    .status-badge{
      display:inline-flex;
      align-items:center;
      gap:6px;
      padding:6px 12px;
      border-radius:20px;
      font-size:12px;
      font-weight:600;
      margin-top:8px;
    }
    .status-badge.voted{
      background:#dcfce7;
      color:#166534;
      border:1px solid #bbf7d0;
    }
    .status-badge.not-voted{
      background:#fef3c7;
      color:#92400e;
      border:1px solid #fde68a;
    }

    .back-btn{
      display:inline-flex;
      align-items:center;
      gap:8px;
      padding:10px 16px;
      background:#fff;
      border:1px solid var(--line);
      border-radius:8px;
      color:var(--ink);
      font-weight:600;
      transition:all .2s ease;
      margin-bottom:20px;
    }
    .back-btn:hover{
      background:#f9fafb;
      transform:translateY(-1px);
      box-shadow:0 2px 8px rgba(0,0,0,0.08);
    }

    /* ===== MOBILE RESPONSIVE ===== */
    @media (max-width: 1024px) {
      .container-body{
        padding:0 16px;
        padding-bottom:30px;
      }
      .profile-grid{
        grid-template-columns:repeat(auto-fit,minmax(160px,1fr));
        gap:12px;
      }
    }

    @media (max-width: 768px) {
      .container-body{
        padding:0 12px;
        padding-bottom:24px;
      }
      .card{
        padding:14px;
        border-radius:12px;
      }
      .profile-header{
        flex-direction:column;
        text-align:center;
        gap:16px;
      }
      .profile-info h1{
        font-size:20px;
      }
      .profile-info .subtitle{
        font-size:14px;
      }
      .profile-grid{
        grid-template-columns:repeat(2, 1fr);
        gap:10px;
      }
      .tile{
        padding:10px;
        min-height:60px;
      }
      .label{
        font-size:10px;
      }
      .value{
        font-size:13px;
      }
    }

    @media (max-width: 480px) {
      .container-body{
        padding:0 10px;
        padding-bottom:20px;
      }
      .card{
        padding:12px;
      }
      .profile-grid{
        grid-template-columns:1fr;
        gap:8px;
      }
      .tile{
        padding:8px;
        min-height:52px;
      }
    }
    .foot{
      color: #666;
    text-align: center;
    padding: 20px 0;
    margin-top: 24px;
    border-top: 2px solid #e5e7eb;
    }
  </style>
</head>
<body>

<?php require __DIR__.'/header.php'; ?>

<main class="container-body" role="main">
  <!-- Back button -->
  <a href="home.php" class="back-btn">
    <i class="fas fa-arrow-left"></i>
    <span>Back to Home</span>
  </a>

  <!-- Profile Header -->
  <section class="card">
    <div class="profile-header" style="flex-direction: column; text-align: center; gap: 16px;">
      <div class="profile-info">
        <h1><?= h($user['name'] ?? 'Student') ?></h1>
        <div class="subtitle"><?= h($user['course'] ?? $user['Course'] ?? 'Student') ?> • <?= h($user['year'] ?? $user['Year'] ?? '') ?></div>
        <div class="status-badge <?= $hasVoted ? 'voted' : 'not-voted' ?>">
          <i class="fas <?= $hasVoted ? 'fa-check-circle' : 'fa-clock' ?>"></i>
          <span><?= $hasVoted ? 'Voted' : 'Not Voted' ?></span>
        </div>
      </div>
    </div>
  </section>

  <!-- Profile Details -->
  <section aria-labelledby="profile-heading" class="card">
    <h2 id="profile-heading" class="visually-hidden">Student Profile</h2>
    <div class="profile-grid">
      <div class="tile"><div class="label">Student Number</div><div class="value"><?= h($user['school_id'] ?? $user['SchoolID'] ?? '—') ?></div></div>
      <div class="tile"><div class="label">Full Name</div><div class="value"><?= h($user['name'] ?? '—') ?></div></div>
      <div class="tile"><div class="label">Department</div><div class="value"><?= h($user['dept'] ?? $user['Department'] ?? '—') ?></div></div>
      <div class="tile"><div class="label">Course</div><div class="value"><?= h($user['course'] ?? $user['Course'] ?? '—') ?></div></div>
      <div class="tile"><div class="label">Year</div><div class="value"><?= h($user['year'] ?? $user['Year'] ?? '—') ?></div></div>
      <div class="tile"><div class="label">Status</div><div class="value"><?= h($user['status'] ?? $user['Status'] ?? '—') ?></div></div>
    </div>
  </section>

  <div class="foot">&copy; 2025 Online Election Voting System</div>
</main>

</body>
</html>

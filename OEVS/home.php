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

// Check maintenance mode
try {
    $maintenanceStmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'maintenance_mode'");
    $maintenanceRow = $maintenanceStmt->fetch();
    $maintenanceMode = $maintenanceRow['setting_value'] ?? '0';
    
    if ($maintenanceMode == '1') {
        header('Location: maintenance.php');
        exit;
    }
    
    // Check if voting is enabled
    $votingStmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'voting_enabled'");
    $votingRow = $votingStmt->fetch();
    $votingEnabled = $votingRow['setting_value'] ?? '1';
} catch (PDOException $e) {
    // If settings table doesn't exist yet, allow access
    $maintenanceMode = '0';
    $votingEnabled = '1';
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

/* tiny DB layer */
function db_driver(){ foreach (['pdo','conn','con'] as $v) if (isset($GLOBALS[$v])) return $v; throw new RuntimeException('No DB handle found.'); }
function db_fetch_value($sql,$params=[]){
  $d=db_driver();
  if ($d==='pdo' && $GLOBALS['pdo'] instanceof PDO){ $st=$GLOBALS['pdo']->prepare($sql); $st->execute($params); return $st->fetchColumn(); }
  $m=$GLOBALS[$d]; if($params){$st=$m->prepare($sql);$types=str_repeat('s',count($params));$st->bind_param($types,...$params);$st->execute();$res=$st->get_result();} else {$res=$m->query($sql);}
  $row=$res?$res->fetch_array():null; return $row?$row[0]:null;
}
function db_fetch_all($sql,$params=[]){
  $d=db_driver();
  if ($d==='pdo' && $GLOBALS['pdo'] instanceof PDO){ $st=$GLOBALS['pdo']->prepare($sql); $st->execute($params); return $st->fetchAll(PDO::FETCH_ASSOC); }
  $m=$GLOBALS[$d]; if($params){$st=$m->prepare($sql);$types=str_repeat('s',count($params));$st->bind_param($types,...$params);$st->execute();$res=$st->get_result();} else {$res=$m->query($sql);}
  return $res?$res->fetch_all(MYSQLI_ASSOC):[];
}

/* filters (dept and campus ALWAYS applied) */
$campusFilter   = $user['campus'] ?? $user['Campus'] ?? 'Au South';
$deptFilter     = $user['dept']   ?? $user['Department'] ?? null;
$showAll        = false; // Removed - always show specific campus
$campusForQuery = $campusFilter;

/* stats & data — limited to department */
$where  = "WHERE Department = ?";
$params = [$deptFilter];
if ($campusForQuery){ $where .= " AND Campus = ?"; $params[] = $campusForQuery; }

$totalCandidates  = (int) db_fetch_value("SELECT COUNT(*) FROM candidate $where", $params);
$campusCandidates = $totalCandidates;

$byPosition = db_fetch_all("SELECT Position, COUNT(*) c FROM candidate $where GROUP BY Position ORDER BY Position", $params);
$byParty    = db_fetch_all("SELECT Party, COUNT(*) c FROM candidate $where GROUP BY Party ORDER BY Party", $params);

$list = db_fetch_all(
  "SELECT CandidateID, Position, Party, FirstName, LastName, MiddleName, Gender, Year, Department, Course, Photo, Qualification, Campus
     FROM candidate $where
   ORDER BY Position, LastName, FirstName", $params
);

/* group by position */
$groups = [];
foreach ($list as $row) { $pos = trim($row['Position'] ?: 'Unspecified'); $groups[$pos][] = $row; }

/* voted? (accept both status/Status) */
$hasVoted = in_array(strtolower((string)($user['status'] ?? $user['Status'] ?? '')), ['voted','yes'], true);

/* Fetch voter's ballot if they voted */
$myBallot = [];
if ($hasVoted) {
  try {
    $voterId = $user['VoterID'] ?? null;
    $schoolId = $user['school_id'] ?? $user['SchoolID'] ?? null;
    
    $ballotQuery = "SELECT vb.position, vb.vote_date, vb.vote_time,
                           c.CandidateID, c.FirstName, c.LastName, c.Party, c.Photo, c.Department, c.Campus
                    FROM voter_ballots vb
                    INNER JOIN candidate c ON vb.candidate_id = c.CandidateID
                    WHERE ";
    
    if ($voterId) {
      $ballotQuery .= "vb.voter_id = ?";
      $myBallot = db_fetch_all($ballotQuery, [$voterId]);
    } elseif ($schoolId) {
      $ballotQuery .= "vb.school_id = ?";
      $myBallot = db_fetch_all($ballotQuery, [$schoolId]);
    }
    
    // Group by position
    $ballotByPosition = [];
    foreach ($myBallot as $vote) {
      $pos = $vote['position'] ?? 'Unspecified';
      $ballotByPosition[$pos] = $vote;
    }
    $myBallot = $ballotByPosition;
  } catch (Exception $e) {
    $myBallot = [];
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Home | OEVS Voting 2025</title>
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
/*
    .container-body{
      max-width:var(--site-width);
      margin:0 auto;
      padding:0 20px;
      padding-bottom:40px;
    }
      */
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
    .stats-grid{
      display:grid;
      gap:var(--gap);
      grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
      margin-top:14px;
    }
    .stat{
      background:#fff;
      border:1px solid var(--line);
      border-radius:12px;
      padding:14px;
      transition:transform .2s ease, box-shadow .2s ease;
    }
    .stat:hover{
      transform:translateY(-2px);
      box-shadow:0 4px 12px var(--soft);
    }
    .stat .sm{font-size:12px;color:var(--muted);font-weight:600} 
    .stat .num{font-size:22px;font-weight:800;margin-top:4px;color:var(--ink)}
    .chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
    .chip{
      border:1px solid var(--line);
      border-radius:999px;
      padding:6px 10px;
      font-size:12px;
      background:#f3f6ff;
      white-space:nowrap;
      font-weight:500;
    }

    .toolbar{
      display:flex;
      gap:10px;
      align-items:center;
      flex-wrap:wrap;
      margin-top:18px;
    }
    .search{
      position:relative;
      flex:1 1 320px;
      min-width:220px;
    }
    .search input{
      width:100%;
      border:2px solid var(--line);
      border-radius:10px;
      padding:12px 40px 12px 14px;
      background:#fff;
      transition:border-color .3s, box-shadow .3s;
      font-size:15px;
    }
    .search input:focus{
      outline:none;
      border-color:#002f6c;
      box-shadow:0 0 0 3px rgba(0,47,108,0.1);
    }
    .search i{
      position:absolute;
      right:12px;
      top:50%;
      transform:translateY(-50%);
      color:#7183a3;
      font-size:16px;
    }

    .section{margin-top:22px} 
    .section-title{
      font-size:18px;
      margin:0 0 14px;
      color:#0e2444;
      font-weight:700;
      padding-bottom:8px;
      border-bottom:2px solid var(--line);
    }
    .list{
      display:grid;
      gap:var(--gap);
      grid-template-columns:repeat(auto-fill,minmax(280px,1fr));
    }
    .cand{
      background:#fff;
      border:1px solid var(--line);
      border-radius:12px;
      padding:14px;
      display:flex;
      gap:12px;
      transition:all .2s ease;
    }
    .cand:hover{
      box-shadow:0 6px 20px var(--soft);
      transform:translateY(-2px);
      border-color:#002f6c;
    }
    .avatar{
      width:64px;
      height:64px;
      border-radius:12px;
      overflow:hidden;
      background:#eef2fb;
      display:flex;
      align-items:center;
      justify-content:center;
      border:2px solid var(--line);
      flex:0 0 64px;
    }
    .avatar img{width:100%;height:100%;object-fit:cover;display:block}
    .c-name{
      font-weight:700;
      font-size:15px;
      color:var(--ink);
      line-height:1.3;
    }
    .meta{
      font-size:12px;
      color:var(--muted);
      margin-top:4px;
      line-height:1.4;
    }
    .badges{
      display:flex;
      gap:6px;
      flex-wrap:wrap;
      margin-top:8px;
    }
    .badge{
      border:1px solid var(--line);
      border-radius:999px;
      padding:4px 8px;
      font-size:11px;
      background:#f8fafc;
      font-weight:500;
    }
    .qual{
      font-size:12px;
      color:var(--muted);
      margin-top:8px;
      display:-webkit-box;
      -webkit-line-clamp:2;
      -webkit-box-orient:vertical;
      overflow:hidden;
      line-height:1.5;
    }
    .empty{
      padding:40px 18px;
      border:2px dashed var(--line);
      border-radius:12px;
      background:#fff;
      text-align:center;
      color:var(--muted);
      font-size:15px;
    }
    .foot{
      color:#6b7a99;
      font-size:12px;
      text-align:center;
      padding:20px;
      border-top:1px solid var(--line);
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
      .stats-grid{
        grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
        gap:12px;
      }
      .list{
        grid-template-columns:repeat(auto-fit,minmax(260px,1fr));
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
      /* Welcome section responsive */
      .card > div[style*="grid-template-columns: 1fr 1fr"] {
        grid-template-columns: 1fr !important;
        gap: 20px !important;
      }
      .card > div[style*="grid-template-columns: 1fr 1fr"] > div:first-child {
        order: 2;
      }
      .card > div[style*="grid-template-columns: 1fr 1fr"] > div:last-child {
        order: 1;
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
      .stats-grid{
        grid-template-columns:1fr;
        gap:10px;
        margin-top:12px;
      }
      .stat{
        padding:12px;
      }
      .stat .sm{
        font-size:11px;
      }
      .stat .num{
        font-size:20px;
      }
      .chip{
        font-size:11px;
        padding:5px 8px;
      }
      .toolbar{
        margin-top:14px;
        gap:8px;
      }
      .search{
        flex:1 1 100%;
        min-width:100%;
        order:-1;
      }
      .search input{
        padding:10px 36px 10px 12px;
        font-size:14px;
      }
      .section{
        margin-top:18px;
      }
      .section-title{
        font-size:16px;
        margin-bottom:12px;
      }
      .list{
        grid-template-columns:1fr;
        gap:10px;
      }
      .cand{
        padding:12px;
      }
      .avatar{
        width:56px;
        height:56px;
        flex:0 0 56px;
      }
      .c-name{
        font-size:14px;
      }
      .meta{
        font-size:11px;
      }
      .badges{
        gap:4px;
        margin-top:6px;
      }
      .badge{
        font-size:10px;
        padding:3px 6px;
      }
      .qual{
        font-size:11px;
        margin-top:6px;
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
      .avatar{
        width:48px;
        height:48px;
        flex:0 0 48px;
      }
      .c-name{
        font-size:13px;
      }
      .cand{
        gap:10px;
        padding:10px;
      }
      .foot{
        font-size:11px;
        margin:30px 0 15px;
        padding:15px 10px;
      }
    }

    
.banner {
  position: relative;
  width: 100%;        
  height: 100vh;     
  background: url('images/au-south.jpg') no-repeat center center/cover;
  display: flex;
  align-items: center;
  justify-content: flex-end; 
  margin: 0;
  padding: 0;
  overflow: hidden;
}

.overlay {
  color: #ffffffff;
  padding: 40px;
  border-radius: 10px;
  width: 40%;
  background: rgba(0, 0, 0, 0.55); /* dark semi-transparent box */
  margin-right: 50px;
  backdrop-filter: blur(3px); 
  box-shadow: 0 0 20px rgba(0,0,0,0.2); 
}

.overlay h2 {
  margin-top: 0;
  font-size: 26px;
  font-weight: 700;
}

.overlay p {
  font-size: 18px;
  line-height: 1.6;
}
/* ========== MOBILE RESPONSIVE STYLES ========== */
@media (max-width: 1024px) {
  .overlay {
    width: 60%;
    margin-right: 30px;
    padding: 30px;
  }
}

@media (max-width: 768px) {
  .banner {
    justify-content: center;
    height: auto;
    padding: 60px 20px;
  }

  .overlay {
    width: 90%;
    margin: 0;
    padding: 25px;
    background: rgba(255, 255, 255, 0.45); 
    backdrop-filter: none;
  }

  .overlay h2 {
    font-size: 22px;
  }

  .overlay p {
    font-size: 16px;
  }
}

@media (max-width: 480px) {
  .overlay {
    width: 100%;
    padding: 20px;
  }

  .overlay h2 {
    font-size: 20px;
  }

  .overlay p {
    font-size: 15px;
  }
}
  @media (max-width: 768px) {
    .overlay {
      background: rgba(0, 0, 0, 0.6); /* dark background */
      color: #fff; /* white text */
    }
  }

  </style>
</head>
<body>

<?php require __DIR__.'/header.php'; ?>

<div class="banner">
  <div class="overlay">
    <h2>Araullo University Vision:</h2>
    <p>To be the leading University in Nueva Ecija and Central Luzon in the development of globally competitive professionals.</p>

    <h2>Phinma Education Mission:</h2>
    <p>To make lives better through education.</p>

    <h2>Araullo University Mission:</h2>
    <p>Through education, to make the lives of those who need a good education the most, better.</p>
  </div>
</div>

<main class="container-body" role="main">
  <!-- Welcome Section with Araullo South Picture 
  <section class="card" style="background: linear-gradient(135deg, #f8fafc, #e2e8f0); border: 2px solid #cbd5e1;">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; align-items: center;"> -->
      <!-- Left side: Araullo South Picture 
      <div style="text-align: center;">
        <img src="images/au3.jpg" 
             alt="Phinma Araullo University - South Campus" 
             style="width: 100%; max-width: 400px; height: auto; border-radius: 16px; box-shadow: 0 8px 32px rgba(0,0,0,0.1);"
             onerror="this.src='images/au.png'">
        <div style="margin-top: 16px;">
          <h2 style="margin: 0; font-size: 24px; font-weight: 800; color: #1e293b; text-transform: uppercase; letter-spacing: 1px;">
            Phinma Araullo University
          </h2>
          <p style="margin: 8px 0 0; font-size: 16px; color: #64748b; font-weight: 600;">
            South Campus
          </p>
        </div>
      </div>
      -->
      <!-- Right side: Mission & Vision 
      <div style="display: flex; flex-direction: column; gap: 24px;">-->
        <!-- Mission 
        <div style="background: white; padding: 24px; border-radius: 12px; border-left: 4px solid #3b82f6; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
          <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #3b82f6, #1d4ed8); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
              <i class="fas fa-bullseye" style="color: white; font-size: 18px;"></i>
            </div>
            <h3 style="margin: 0; font-size: 20px; font-weight: 700; color: #1e293b;">MISSION</h3>
          </div>
          <p style="margin: 0; font-size: 15px; line-height: 1.6; color: #475569;">
            To provide accessible, quality education that empowers students to become competent professionals and responsible citizens, contributing to the development of the nation and the global community.
          </p>
        </div>
        -->
        <!-- Vision 
        <div style="background: white; padding: 24px; border-radius: 12px; border-left: 4px solid #10b981; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
          <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #10b981, #059669); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
              <i class="fas fa-eye" style="color: white; font-size: 18px;"></i>
            </div>
            <h3 style="margin: 0; font-size: 20px; font-weight: 700; color: #1e293b;">VISION</h3>
          </div>
          <p style="margin: 0; font-size: 15px; line-height: 1.6; color: #475569;">
            To be the leading educational institution that produces globally competitive graduates who are innovative, ethical, and committed to excellence in their chosen fields.
          </p>
        </div>
      </div>
    </div>
  </section>-->

  <!-- Quick Stats 
  <section class="stats-grid" aria-label="Quick stats">
    <div class="stat">
      <div class="sm">Quick Access</div>
      <div style="display: flex; gap: 8px; margin-top: 8px;">
        <a href="candidates.php" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; background: #f3f6ff; border: 1px solid var(--line); border-radius: 8px; font-size: 12px; font-weight: 600; color: var(--ink); text-decoration: none; transition: all .2s ease;">
          <i class="fa-solid fa-users"></i>
          <span>View Candidates</span>
        </a>
        <a href="profile.php" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; background: #f3f6ff; border: 1px solid var(--line); border-radius: 8px; font-size: 12px; font-weight: 600; color: var(--ink); text-decoration: none; transition: all .2s ease;">
          <i class="fa-solid fa-user"></i>
          <span>My Profile</span>
        </a>
      </div>
    </div>
    <div class="stat">
      <div class="sm">Voting Status</div>
      
    </div>
    <div class="stat">
      <div class="sm">Department</div>
     
    <div class="stat">
      <div class="sm">Campus</div>
      
  </section>
-->
  <!-- My Ballot (if voted) -->
  <?php if ($hasVoted && !empty($myBallot)): ?>
  <section class="card" style="margin-top: 20px; background: linear-gradient(135deg, #ecfdf5, #d1fae5); border: 1px solid #a7f3d0;">
    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 2px solid #a7f3d0;">
      <i class="fas fa-check-circle" style="font-size: 32px; color: #059669;"></i>
      <div>
        <h2 style="margin: 0; font-size: 20px; font-weight: 700; color: #065f46;">My Ballot</h2>
        <p style="margin: 4px 0 0; font-size: 14px; color: #047857;">Here are the candidates you voted for:</p>
      </div>
    </div>
    
    <div style="display: grid; gap: 16px;">
      <?php foreach ($myBallot as $position => $vote): ?>
        <div style="background: white; border-radius: 12px; padding: 16px; border: 1px solid #a7f3d0; display: flex; align-items: center; gap: 16px;">
          <div style="width: 56px; height: 56px; border-radius: 50%; overflow: hidden; flex-shrink: 0; border: 2px solid #10b981;">
            <img src="<?= h(photo_url($vote['Photo'] ?? '')) ?>" 
                 alt="<?= h($vote['FirstName'] . ' ' . $vote['LastName']) ?>"
                 style="width: 100%; height: 100%; object-fit: cover;"
                 onerror="this.src='pic/avatar.svg'">
          </div>
          <div style="flex: 1; min-width: 0;">
            <div style="font-size: 12px; font-weight: 600; color: #059669; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">
              <?= h($position) ?>
            </div>
            <div style="font-size: 16px; font-weight: 700; color: #065f46; margin-bottom: 2px;">
              <?= h(trim($vote['FirstName'] . ' ' . $vote['LastName'])) ?>
            </div>
            <div style="font-size: 13px; color: #047857;">
              <?= h($vote['Party'] ?: 'Independent') ?> • 
              <?= h($vote['Department']) ?> • 
              <?= h($vote['Campus']) ?>
            </div>
          </div>
          <div style="width: 40px; height: 40px; border-radius: 50%; background: #10b981; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <i class="fas fa-check" style="color: white; font-size: 20px;"></i>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    
    <?php if (!empty($myBallot)): 
      $firstVote = reset($myBallot);
      $voteDate = $firstVote['vote_date'] ?? '';
      $voteTime = $firstVote['vote_time'] ?? '';
    ?>
      <div style="margin-top: 16px; text-align: center; padding-top: 16px; border-top: 1px solid #a7f3d0;">
        <p style="margin: 0; font-size: 13px; color: #047857;">
          <i class="fas fa-clock"></i>
          Voted on <?= $voteDate ? date('F j, Y', strtotime($voteDate)) : 'N/A' ?>
          <?= $voteTime ? ' at ' . date('g:i A', strtotime($voteTime)) : '' ?>
        </p>
      </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <div class="foot">&copy; 2025 Online Election Voting System</div>
</main>

<!-- Voting Disabled Modal -->
<?php if ($votingEnabled != '1'): ?>
<div id="votingDisabledModal" class="modal-overlay">
  <div class="modal-box">
    <div class="modal-icon">
      <i class="fas fa-exclamation-triangle"></i>
    </div>
    <h2 class="modal-title">Can't Start Voting</h2>
    <p class="modal-message">Voting has been temporarily disabled by the administrator. Please check back later.</p>
    <button class="modal-btn" onclick="closeVotingModal()">
      <i class="fas fa-check"></i> I Understand
    </button>
  </div>
</div>

<style>
  .modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    animation: fadeIn 0.3s ease;
  }
  
  @keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
  }
  
  @keyframes fadeOut {
    from { opacity: 1; }
    to { opacity: 0; }
  }
  
  .modal-box {
    background: white;
    border-radius: 16px;
    padding: 40px;
    max-width: 500px;
    width: 90%;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    animation: slideUp 0.3s ease;
  }
  
  @keyframes slideUp {
    from {
      transform: translateY(30px);
      opacity: 0;
    }
    to {
      transform: translateY(0);
      opacity: 1;
    }
  }
  
  .modal-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #f59e0b, #d97706);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    font-size: 36px;
    color: white;
  }
  
  .modal-title {
    margin: 0 0 16px;
    font-size: 28px;
    font-weight: 700;
    color: #0f2653;
  }
  
  .modal-message {
    margin: 0 0 32px;
    font-size: 16px;
    color: #5b6b86;
    line-height: 1.6;
  }
  
  .modal-btn {
    background: linear-gradient(135deg, #002f6c, #0056b3);
    color: white;
    border: none;
    padding: 14px 32px;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
  }
  
  .modal-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 47, 108, 0.3);
  }
  
  @media (max-width: 768px) {
    .modal-box {
      padding: 32px 24px;
    }
    .modal-title {
      font-size: 24px;
    }
    .modal-message {
      font-size: 14px;
    }
  }
</style>

<script>
  function closeVotingModal() {
    const modal = document.getElementById('votingDisabledModal');
    modal.style.animation = 'fadeOut 0.3s ease';
    setTimeout(() => {
      modal.style.display = 'none';
    }, 300);
  }
  
  // Auto-show modal on page load
  window.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('votingDisabledModal');
    if (modal) {
      document.body.style.overflow = 'hidden'; // Prevent scrolling
    }
  });
  
  // Close on Escape key
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeVotingModal();
      document.body.style.overflow = 'auto';
    }
  });
  
  // Close on overlay click
  document.getElementById('votingDisabledModal')?.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-overlay')) {
      closeVotingModal();
      document.body.style.overflow = 'auto';
    }
  });
  
  // Re-enable scrolling when modal closes
  const originalClose = closeVotingModal;
  closeVotingModal = function() {
    document.body.style.overflow = 'auto';
    originalClose();
  };
</script>
<?php endif; ?>

</body>
</html>

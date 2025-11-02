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
  <title>Candidates | OEVS Voting 2025</title>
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
      margin:40px 0 20px;
      color:#6b7a99;
      font-size:12px;
      text-align:center;
      padding:20px;
      border-top:1px solid var(--line);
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

  <!-- stats -->
  <section class="stats-grid" aria-label="Summary stats">
    <div class="stat"><div class="sm">Candidates (Your Dept)</div><div class="num"><?= number_format($totalCandidates) ?></div></div>
    <div class="stat"><div class="sm">Shown (Your Campus)</div><div class="num"><?= number_format($campusCandidates) ?></div></div>
    <div class="stat">
      <div class="sm">Positions</div>
      <div class="chips">
        <?php foreach ($byPosition as $p): ?>
          <span class="chip"><?= h($p['Position'] ?: 'Unspecified') ?>: <b><?= (int)$p['c'] ?></b></span>
        <?php endforeach; if (!$byPosition): ?><span class="chip">None</span><?php endif; ?>
      </div>
    </div>
    <div class="stat">
      <div class="sm">Parties</div>
      <div class="chips">
        <?php foreach ($byParty as $p): ?>
          <span class="chip"><?= h($p['Party'] ?: 'Independent') ?>: <b><?= (int)$p['c'] ?></b></span>
        <?php endforeach; if (!$byParty): ?><span class="chip">None</span><?php endif; ?>
      </div>
    </div>
  </section>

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

  <!-- search + chips -->
  <div class="toolbar">
    <div class="search">
      <input id="search" type="search" placeholder="Search candidates by name, party, course…" aria-label="Search candidates">
      <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
    </div>
    <div class="chip">Department: <?= h($deptFilter ?? '—') ?></div>
  </div>

  <!-- candidate lists -->
  <?php if (!$groups): ?>
    <div class="section"><div class="empty">No candidates found for your department<?= $campusForQuery ? ' in campus '.h($campusForQuery) : '' ?>.</div></div>
  <?php else: ?>
    <?php foreach ($groups as $position => $rows): ?>
      <section class="section" aria-labelledby="pos-<?= md5($position) ?>">
        <h3 id="pos-<?= md5($position) ?>" class="section-title"><?= h($position) ?></h3>
        <div class="list" data-position="<?= h($position) ?>">
          <?php foreach ($rows as $c):
            $name  = trim(preg_replace('/\s+/', ' ', ($c['FirstName'] ?? '').' '.($c['MiddleName'] ?? '').' '.($c['LastName'] ?? '')));
            $party = $c['Party'] ?: 'Independent';
            $tags  = implode(' • ', array_filter([$party, $c['Gender'] ?? null, $c['Year'] ?? null]));
            $img   = photo_url($c['Photo'] ?? '');
          ?>
            <article class="cand"
                     data-name="<?= h(strtolower($name)) ?>"
                     data-party="<?= h(strtolower($party)) ?>"
                     data-course="<?= h(strtolower($c['Course'] ?? '')) ?>">
              <div class="avatar" aria-hidden="true">
                <img src="<?= h($img) ?>" alt="<?= h($name) ?>" loading="lazy" decoding="async"
                     onerror="this.onerror=null;this.src='pic/avatar.svg';">
              </div>
              <div>
                <div class="c-name"><?= h($name ?: 'Unnamed') ?></div>
                <div class="meta"><?= h($tags ?: '—') ?></div>
                <div class="badges">
                  <span class="badge"><?= h($c['Department'] ?: 'Dept —') ?></span>
                  <span class="badge"><?= h($c['Course'] ?: 'Course —') ?></span>
                  
                </div>
                <?php if (!empty($c['Qualification'])): ?>
                  <div class="qual"><?= h($c['Qualification']) ?></div>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  <?php endif; ?>

  <div class="foot">&copy; 2025 Online Election Voting System</div>
</main>

<script>
  // search filter
  const search = document.getElementById('search');
  if (search) {
    search.addEventListener('input', () => {
      const q = search.value.trim().toLowerCase();
      document.querySelectorAll('.list .cand').forEach(card => {
        const hit = (card.dataset.name?.includes(q) || card.dataset.party?.includes(q) || card.dataset.course?.includes(q));
        card.style.display = hit ? '' : 'none';
      });
    });
  }
</script>
</body>
</html>

<?php
session_start();
if (empty($_SESSION['user'])) { header('Location: index.php'); exit; }

require __DIR__ . '/dbcon.php';

// Refresh user data from database to get latest changes from admin
try {
    $schoolId = $_SESSION['user']['school_id'] ?? $_SESSION['user']['SchoolID'] ?? null;
    $email = $_SESSION['user']['email'] ?? $_SESSION['user']['Email'] ?? null;
    
    if ($schoolId) {
        $stmt = $pdo->prepare("SELECT * FROM voters WHERE SchoolID = ? LIMIT 1");
        $stmt->execute([$schoolId]);
        $freshData = $stmt->fetch(PDO::FETCH_ASSOC);
    } elseif ($email) {
        $stmt = $pdo->prepare("SELECT * FROM voters WHERE Email = ? LIMIT 1");
        $stmt->execute([$email]);
        $freshData = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    if (!empty($freshData)) {
        $_SESSION['user'] = array_merge($_SESSION['user'], [
            'FirstName' => $freshData['FirstName'],
            'LastName' => $freshData['LastName'],
            'name' => trim($freshData['FirstName'] . ' ' . $freshData['LastName']),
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
    }
} catch (PDOException $e) {}

$user = $_SESSION['user'];
$dept = $user['dept'] ?? $user['Department'] ?? null;
$campus = $user['campus'] ?? $user['Campus'] ?? null;

// Check if user has voted
$hasVoted = in_array(strtolower((string)($user['status'] ?? $user['Status'] ?? '')), ['voted','yes'], true);
if (!$hasVoted) {
    header('Location: home.php');
    exit;
}

// Check if it was a timeout
$timeout = isset($_GET['timeout']) && $_GET['timeout'] == '1';

/* db helpers */
function db_all($sql,$params=[]){
  global $pdo;
  if ($pdo instanceof PDO){ $st=$pdo->prepare($sql); $st->execute($params); return $st->fetchAll(PDO::FETCH_ASSOC); }
  return [];
}

// Get vote results for user's department
$where  = "WHERE c.Department = ?";
$params = [$dept];
if ($campus){ $where .= " AND c.Campus = ?"; $params[] = $campus; }

$sql = "SELECT c.CandidateID, c.Position, c.FirstName, c.LastName, c.Party, c.Department, c.Campus,
               COALESCE(v.votes, c.VoteCount, 0) as vote_count
        FROM candidate c
        LEFT JOIN votes v ON c.CandidateID = v.CandidateID
        $where
        ORDER BY c.Position, vote_count DESC, c.LastName, c.FirstName";

$results = db_all($sql, $params);

// Group by position
$byPosition = [];
$totalVotes = 0;
foreach ($results as $r) {
    $pos = trim($r['Position'] ?: 'Unspecified');
    $byPosition[$pos][] = $r;
    $totalVotes += (int)$r['vote_count'];
}

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Voting Complete - Results</title>
  <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    :root{
      --bg:#f6f8fc; --ink:#0f2653; --muted:#5b6b86; --card:#fff; --line:#e7edf6;
      --primary:#002f6c; --success:#10b981; --warning:#f59e0b;
    }
    *{ box-sizing:border-box; }
    body{
      margin:0; background:var(--bg); color:var(--ink);
      font:14px/1.55 Inter, ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      padding-bottom:40px;
    }
    .wrap{ max-width:1200px; margin:0 auto; padding:24px; }
    .card{ background:var(--card); border:1px solid var(--line); border-radius:14px; padding:24px; margin-bottom:20px; box-shadow:0 4px 12px rgba(0,0,0,.06); }
    
    .success-banner{
      background:linear-gradient(135deg, #10b981, #059669);
      color:white;
      text-align:center;
      padding:48px 24px;
      border-radius:14px;
      margin-bottom:32px;
    }
    .success-icon{
      width:80px; height:80px;
      background:rgba(255,255,255,0.2);
      border-radius:50%;
      display:flex; align-items:center; justify-content:center;
      margin:0 auto 20px;
      font-size:40px;
    }
    .success-title{ margin:0 0 12px; font-size:32px; font-weight:700; }
    .success-text{ margin:0; font-size:16px; opacity:0.95; }
    
    .section-title{
      font-size:20px; font-weight:700; color:var(--primary);
      margin:0 0 16px;
      padding-bottom:12px;
      border-bottom:2px solid var(--line);
    }
    
    .position-block{
      margin-bottom:32px;
    }
    .position-name{
      font-size:18px; font-weight:700; color:var(--primary);
      margin:0 0 12px;
      display:flex; align-items:center; gap:8px;
    }
    .position-name i{ font-size:16px; }
    
    .candidate-row{
      display:flex;
      align-items:center;
      justify-content:space-between;
      padding:16px;
      border:1px solid var(--line);
      border-radius:10px;
      margin-bottom:8px;
      transition:all 0.2s;
    }
    .candidate-row:hover{
      background:#f9fafb;
      transform:translateX(4px);
    }
    .candidate-row.winner{
      background:#ecfdf5;
      border-color:#10b981;
      box-shadow:0 4px 12px rgba(16,185,129,0.1);
    }
    
    .candidate-info{
      flex:1;
      display:flex;
      align-items:center;
      gap:12px;
    }
    .rank{
      width:36px; height:36px;
      background:var(--line);
      border-radius:50%;
      display:flex; align-items:center; justify-content:center;
      font-weight:700;
      font-size:16px;
      color:var(--muted);
    }
    .candidate-row.winner .rank{
      background:linear-gradient(135deg, #fbbf24, #f59e0b);
      color:white;
      font-size:18px;
    }
    .candidate-name{
      font-weight:700;
      font-size:15px;
      color:var(--ink);
    }
    .candidate-meta{
      font-size:13px;
      color:var(--muted);
      margin-top:2px;
    }
    
    .vote-display{
      display:flex;
      align-items:center;
      gap:16px;
    }
    .vote-bar-container{
      width:120px;
      height:8px;
      background:var(--line);
      border-radius:4px;
      overflow:hidden;
    }
    .vote-bar{
      height:100%;
      background:linear-gradient(90deg, #3b82f6, #2563eb);
      border-radius:4px;
      transition:width 0.5s ease;
    }
    .candidate-row.winner .vote-bar{
      background:linear-gradient(90deg, #10b981, #059669);
    }
    .vote-count{
      font-weight:700;
      font-size:18px;
      color:var(--primary);
      min-width:60px;
      text-align:right;
    }
    .vote-percent{
      font-size:14px;
      color:var(--muted);
      min-width:50px;
      text-align:right;
    }
    
    .btn{
      display:inline-flex;
      align-items:center;
      gap:8px;
      padding:14px 28px;
      border-radius:10px;
      font-weight:600;
      text-decoration:none;
      transition:all 0.2s;
      border:none;
      cursor:pointer;
      font-size:15px;
    }
    .btn-primary{
      background:linear-gradient(135deg, #002f6c, #0056b3);
      color:white;
    }
    .btn-primary:hover{
      transform:translateY(-2px);
      box-shadow:0 6px 16px rgba(0,47,108,0.2);
    }
    
    .actions{
      text-align:center;
      margin-top:32px;
    }
    
    @media (max-width: 768px){
      .wrap{ padding:16px; }
      .success-banner{ padding:32px 20px; }
      .success-title{ font-size:24px; }
      .candidate-row{ flex-direction:column; align-items:flex-start; gap:12px; }
      .vote-display{ width:100%; justify-content:space-between; }
      .vote-bar-container{ width:80px; }
    }
  </style>
</head>
<body>
  <?php require __DIR__.'/header.php'; ?>
  
  <div class="wrap">
    <!-- Success Banner -->
    <div class="success-banner">
      <div class="success-icon">
        <i class="fas fa-check-circle"></i>
      </div>
      <h1 class="success-title">
        <?php if ($timeout): ?>
          Time Expired - Vote Submitted!
        <?php else: ?>
          Thank You for Voting!
        <?php endif; ?>
      </h1>
      <p class="success-text">
        <?php if ($timeout): ?>
          Your voting time has expired. Your ballot has been automatically submitted.
        <?php else: ?>
          Your vote has been successfully recorded. Thank you for participating in this election!
        <?php endif; ?>
      </p>
    </div>
    
    <!-- Vote Tally -->
    <div class="card">
      <h2 class="section-title">
        <i class="fas fa-chart-bar"></i>
        Current Vote Tally
      </h2>
      
      <p style="color:var(--muted); margin:0 0 24px; font-size:14px;">
        Below are the current vote counts for your department<?= $campus ? ' and campus' : '' ?>.
        Results are updated in real-time.
      </p>
      
      <?php if (empty($byPosition)): ?>
        <p style="color:var(--muted); text-align:center; padding:40px;">No results available yet.</p>
      <?php else: ?>
        <?php foreach ($byPosition as $position => $candidates): 
          $maxVotes = !empty($candidates) ? max(array_column($candidates, 'vote_count')) : 1;
          $positionTotal = array_sum(array_column($candidates, 'vote_count'));
        ?>
          <div class="position-block">
            <h3 class="position-name">
              <i class="fas fa-trophy"></i>
              <?= h($position) ?>
              <span style="font-weight:400; font-size:14px; color:var(--muted); margin-left:auto;">
                <?= count($candidates) ?> candidate<?= count($candidates) != 1 ? 's' : '' ?> • 
                <?= number_format($positionTotal) ?> votes
              </span>
            </h3>
            
            <?php foreach ($candidates as $index => $cand): 
              $isWinner = $index === 0 && $cand['vote_count'] > 0;
              $barPercent = $maxVotes > 0 ? ($cand['vote_count'] / $maxVotes) * 100 : 0;
              $votePercent = $positionTotal > 0 ? ($cand['vote_count'] / $positionTotal) * 100 : 0;
            ?>
              <div class="candidate-row <?= $isWinner ? 'winner' : '' ?>">
                <div class="candidate-info">
                  <div class="rank">
                    <?php if ($isWinner): ?>
                      <i class="fas fa-crown"></i>
                    <?php else: ?>
                      <?= $index + 1 ?>
                    <?php endif; ?>
                  </div>
                  <div>
                    <div class="candidate-name">
                      <?= h(trim($cand['FirstName'].' '.$cand['LastName'])) ?>
                    </div>
                    <div class="candidate-meta">
                      <?= h($cand['Party'] ?: 'Independent') ?> • 
                      <?= h($cand['Department']) ?> • 
                      <?= h($cand['Campus']) ?>
                    </div>
                  </div>
                </div>
                
                <div class="vote-display">
                  <div class="vote-bar-container">
                    <div class="vote-bar" style="width:<?= $barPercent ?>%"></div>
                  </div>
                  <div class="vote-count"><?= number_format($cand['vote_count']) ?></div>
                  <div class="vote-percent"><?= number_format($votePercent, 1) ?>%</div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    
    <div class="actions">
      <a href="home.php" class="btn btn-primary">
        <i class="fas fa-home"></i>
        Back to Home
      </a>
    </div>
  </div>
  
  <script>
    // Clear voting session storage
    sessionStorage.removeItem('votingSubmitted');
    sessionStorage.setItem('hasVoted', 'true');
    
    // Animate vote bars
    document.addEventListener('DOMContentLoaded', () => {
      const bars = document.querySelectorAll('.vote-bar');
      bars.forEach(bar => {
        const width = bar.style.width;
        bar.style.width = '0%';
        setTimeout(() => {
          bar.style.width = width;
        }, 100);
      });
    });
  </script>
</body>
</html>

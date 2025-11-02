<?php
include('session.php');
include('dbcon.php');

/* ---------- helpers ---------- */
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function j($v){ return json_encode($v, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); }

/* ---------- Position order ---------- */
$POSITION_ORDER = [
  'Governor',
  'Vice-Governor',
  'Treasurer',
  'Auditor',
  'Social Media Manager',
  'Representative',
];

/* ---------- Fetch all voters data ---------- */
$totalVoters = 0;
$votedCount = 0;
$unvotedCount = 0;

$voterQuery = mysqli_query($conn, "SELECT Status, COUNT(*) as count FROM voters GROUP BY Status");
while ($voterQuery && ($row = mysqli_fetch_assoc($voterQuery))) {
    $status = strtolower($row['Status'] ?? '');
    $count = (int)$row['count'];
    $totalVoters += $count;
    if ($status === 'voted') {
        $votedCount = $count;
    } else {
        $unvotedCount = $count;
    }
}

$turnoutPercent = $totalVoters > 0 ? round(($votedCount / $totalVoters) * 100, 2) : 0;

/* ---------- Fetch candidates and votes ---------- */
$candidateCount = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM candidate"))['count'];

/* ---------- Get vote data by position ---------- */
$votesByPosition = [];
foreach ($POSITION_ORDER as $pos) {
    $sql = "SELECT c.CandidateID, c.FirstName, c.LastName, c.Party, c.Position, c.Department, c.Campus,
                   c.VoteCount,
                   (SELECT COUNT(*) FROM votes v WHERE v.CandidateID = c.CandidateID) as vote_count
            FROM candidate c
            WHERE c.Position = ?
            ORDER BY vote_count DESC, c.VoteCount DESC, c.LastName, c.FirstName";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $pos);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $candidates = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $candidates[] = $row;
    }
    mysqli_stmt_close($stmt);
    
    if (!empty($candidates)) {
        $votesByPosition[$pos] = $candidates;
    }
}

/* ---------- Get total votes cast ---------- */
$totalVotesCast = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM votes"))['count'];

/* ---------- Party statistics ---------- */
$partyStats = [];
$partyQuery = mysqli_query($conn, "SELECT Party, COUNT(*) as count FROM candidate GROUP BY Party ORDER BY count DESC");
while ($partyQuery && ($row = mysqli_fetch_assoc($partyQuery))) {
    $partyStats[] = $row;
}

/* ---------- Department statistics ---------- */
$deptStats = [];
$deptQuery = mysqli_query($conn, "SELECT Department, COUNT(*) as count FROM candidate WHERE Department IS NOT NULL GROUP BY Department ORDER BY count DESC");
while ($deptQuery && ($row = mysqli_fetch_assoc($deptQuery))) {
    $deptStats[] = $row;
}

/* ---------- Campus statistics ---------- */
$campusStats = [];
$campusQuery = mysqli_query($conn, "SELECT Campus, COUNT(*) as count FROM candidate WHERE Campus IS NOT NULL GROUP BY Campus ORDER BY count DESC");
while ($campusQuery && ($row = mysqli_fetch_assoc($campusQuery))) {
    $campusStats[] = $row;
}

/* ---------- Voter turnout by Year Level ---------- */
$yearStats = [];
$yearQuery = mysqli_query($conn, "SELECT Year, 
                                         SUM(CASE WHEN Status = 'Voted' THEN 1 ELSE 0 END) as voted,
                                         SUM(CASE WHEN Status != 'Voted' THEN 1 ELSE 0 END) as unvoted,
                                         COUNT(*) as total
                                  FROM voters 
                                  WHERE Year IS NOT NULL AND Year != ''
                                  GROUP BY Year 
                                  ORDER BY Year");
while ($yearQuery && ($row = mysqli_fetch_assoc($yearQuery))) {
    $yearStats[] = $row;
}

/* ---------- Top candidates overall ---------- */
$topCandidates = [];
$topQuery = mysqli_query($conn, "SELECT c.CandidateID, c.FirstName, c.LastName, c.Position, c.Party, c.Department,
                                        (SELECT COUNT(*) FROM votes v WHERE v.CandidateID = c.CandidateID) as vote_count
                                 FROM candidate c
                                 ORDER BY vote_count DESC
                                 LIMIT 10");
while ($topQuery && ($row = mysqli_fetch_assoc($topQuery))) {
    $topCandidates[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard - Analytics & Vote Tally | OEVS</title>

  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    :root{
      --primary:#002f6c;
      --accent:#0056b3;
      --bg:#f4f6f8;
      --white:#fff;
      --shadow:0 4px 12px rgba(0,0,0,.08);
      --muted:#6b7280;
      --radius:14px;
    }
    
    *{box-sizing:border-box}
    body{
      margin:0;
      font-family:Inter,system-ui,Segoe UI,Roboto,Arial;
      background:var(--bg);
      color:#0b1324;
    }
    
    .content{
      max-width:1600px;
      margin:24px auto;
      padding:0 20px;
    }
    
    /* Stats Cards */
    .stats-grid{
      display:grid;
      grid-template-columns:repeat(auto-fit, minmax(240px, 1fr));
      gap:16px;
      margin-bottom:24px;
    }
    
    .stat-card{
      background:var(--white);
      border-radius:var(--radius);
      padding:20px;
      box-shadow:var(--shadow);
      border:1px solid #e8eef7;
      transition:transform .2s ease, box-shadow .2s ease;
    }
    
    .stat-card:hover{
      transform:translateY(-4px);
      box-shadow:0 8px 20px rgba(0,0,0,.12);
    }
    
    .stat-card .icon{
      width:48px;
      height:48px;
      border-radius:12px;
      display:flex;
      align-items:center;
      justify-content:center;
      font-size:24px;
      margin-bottom:12px;
    }
    
    .stat-card.primary .icon{background:linear-gradient(135deg, #667eea, #764ba2); color:#fff;}
    .stat-card.success .icon{background:linear-gradient(135deg, #10b981, #059669); color:#fff;}
    .stat-card.warning .icon{background:linear-gradient(135deg, #f59e0b, #d97706); color:#fff;}
    .stat-card.info .icon{background:linear-gradient(135deg, #3b82f6, #2563eb); color:#fff;}
    
    .stat-card .label{
      font-size:13px;
      color:var(--muted);
      font-weight:600;
      text-transform:uppercase;
      letter-spacing:0.5px;
      margin-bottom:8px;
    }
    
    .stat-card .value{
      font-size:32px;
      font-weight:800;
      color:#111827;
      line-height:1;
      margin-bottom:8px;
    }
    
    .stat-card .subtext{
      font-size:12px;
      color:var(--muted);
    }
    
    /* Charts Section */
    .charts-grid{
      display:grid;
      grid-template-columns:repeat(auto-fit, minmax(400px, 1fr));
      gap:20px;
      margin-bottom:24px;
    }
    
    .chart-card{
      background:var(--white);
      border-radius:var(--radius);
      padding:20px;
      box-shadow:var(--shadow);
      border:1px solid #e8eef7;
    }
    
    .chart-card h3{
      margin:0 0 16px;
      font-size:18px;
      color:#111827;
      font-weight:700;
      border-bottom:2px solid #e5e7eb;
      padding-bottom:12px;
    }
    
    .chart-wrap{
      position:relative;
      height:320px;
    }
    
    canvas{
      max-width:100%;
      max-height:100%;
    }
    
    /* Vote Tally Section */
    .tally-section{
      margin-bottom:24px;
    }
    
    .tally-section h2{
      font-size:24px;
      color:#111827;
      margin:0 0 16px;
      font-weight:800;
    }
    
    .position-tally{
      background:var(--white);
      border-radius:var(--radius);
      padding:20px;
      box-shadow:var(--shadow);
      border:1px solid #e8eef7;
      margin-bottom:20px;
    }
    
    .position-tally h3{
      margin:0 0 16px;
      font-size:18px;
      color:#002f6c;
      font-weight:700;
      display:flex;
      align-items:center;
      gap:10px;
    }
    
    .position-badge{
      display:inline-block;
      padding:4px 12px;
      border-radius:6px;
      font-size:12px;
      font-weight:600;
      background:#dbeafe;
      color:#1e40af;
      border:1px solid #93c5fd;
    }
    
    .candidate-list{
      display:grid;
      gap:12px;
    }
    
    .candidate-row{
      display:flex;
      align-items:center;
      justify-content:space-between;
      padding:14px 16px;
      border-radius:10px;
      border:1px solid #e5e7eb;
      transition:all .2s ease;
      background:#fafbfc;
    }
    
    .candidate-row:hover{
      background:#f0f9ff;
      border-color:#0284c7;
      transform:translateX(4px);
    }
    
    .candidate-row.winner{
      background:linear-gradient(135deg, #ecfdf5, #d1fae5);
      border:2px solid #10b981;
      font-weight:700;
    }
    
    .candidate-row.winner .rank{
      background:#10b981;
      color:#fff;
    }
    
    .candidate-info{
      display:flex;
      align-items:center;
      gap:12px;
      flex:1;
    }
    
    .rank{
      width:32px;
      height:32px;
      border-radius:50%;
      background:#e5e7eb;
      color:#374151;
      display:flex;
      align-items:center;
      justify-content:center;
      font-weight:800;
      font-size:14px;
    }
    
    .rank.top-rank{
      font-size:16px;
    }
    
    .rank i.fa-crown{
      color:#fbbf24;
    }
    
    .rank i.fa-medal{
      color:#9ca3af;
    }
    
    .rank i.fa-award{
      color:#cd7f32;
    }
    
    .candidate-name{
      font-size:15px;
      color:#111827;
      font-weight:600;
    }
    
    .party-label{
      display:inline-block;
      padding:3px 8px;
      border-radius:6px;
      font-size:11px;
      background:#f3f4f6;
      color:#6b7280;
      margin-left:8px;
    }
    
    .vote-count{
      display:flex;
      align-items:center;
      gap:8px;
      font-size:18px;
      font-weight:800;
      color:#002f6c;
      min-width:80px;
    }
    
    .vote-count i{
      font-size:16px;
      color:#6b7280;
    }
    
    .vote-percentage{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      min-width:60px;
      padding:4px 12px;
      border-radius:6px;
      font-size:14px;
      font-weight:700;
      background:#eff6ff;
      color:#1e40af;
      border:1px solid #bfdbfe;
    }
    
    .vote-bar{
      width:120px;
      height:8px;
      background:#e5e7eb;
      border-radius:4px;
      overflow:hidden;
      margin-left:12px;
    }
    
    .vote-bar-fill{
      height:100%;
      background:linear-gradient(90deg, #3b82f6, #2563eb);
      transition:width .3s ease;
    }
    
    /* Empty state */
    .empty-state{
      text-align:center;
      padding:40px 20px;
      color:var(--muted);
      font-size:15px;
    }
    
    footer{
      color:#666;
      text-align:center;
      padding:20px 0;
      margin-top:24px;
      border-top:2px solid #e5e7eb;
    }
    
    /* Responsive */
    @media (max-width:1024px){
      .charts-grid{
        grid-template-columns:1fr;
      }
      .stats-grid{
        grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));
      }
    }
    
    @media (max-width:768px){
      .content{
        padding:0 12px;
      }
      .stat-card{
        padding:16px;
      }
      .stat-card .value{
        font-size:28px;
      }
      .chart-wrap{
        height:280px;
      }
      .vote-bar{
        width:60px;
      }
      .candidate-row{
        flex-wrap:wrap;
        gap:8px;
      }
      .vote-count{
        min-width:70px;
        font-size:16px;
      }
      .vote-percentage{
        min-width:55px;
        padding:3px 8px;
        font-size:12px;
      }
    }
  </style>
</head>
<body>

<?php $activePage='analytics'; include 'header.php'; ?>

<div class="content">
  <!-- Stats Overview -->
  <div class="stats-grid">
    <div class="stat-card primary">
      <div class="icon"><i class="fas fa-users"></i></div>
      <div class="label">Total Voters</div>
      <div class="value"><?php echo number_format($totalVoters); ?></div>
      <div class="subtext">Registered students</div>
    </div>
    
    <div class="stat-card success">
      <div class="icon"><i class="fas fa-check-circle"></i></div>
      <div class="label">Voted</div>
      <div class="value"><?php echo number_format($votedCount); ?></div>
      <div class="subtext"><?php echo number_format($turnoutPercent, 1); ?>% turnout</div>
    </div>
    
    <div class="stat-card warning">
      <div class="icon"><i class="fas fa-clock"></i></div>
      <div class="label">Pending Votes</div>
      <div class="value"><?php echo number_format($unvotedCount); ?></div>
      <div class="subtext"><?php echo number_format(100 - $turnoutPercent, 1); ?>% remaining</div>
    </div>
    
    <div class="stat-card info">
      <div class="icon"><i class="fas fa-users-rectangle"></i></div>
      <div class="label">Total Candidates</div>
      <div class="value"><?php echo number_format($candidateCount); ?></div>
      <div class="subtext">Running for office</div>
    </div>
  </div>

  <!-- Charts Row 1 -->
  <div class="charts-grid">
    <!-- Voter Turnout Chart -->
    <div class="chart-card">
      <h3><i class="fas fa-chart-pie"></i> Voter Turnout</h3>
      <div class="chart-wrap">
        <canvas id="turnoutChart"></canvas>
      </div>
    </div>
    
    <!-- Candidates by Position -->
    <div class="chart-card">
      <h3><i class="fas fa-chart-bar"></i> Candidates by Position</h3>
      <div class="chart-wrap">
        <canvas id="positionChart"></canvas>
      </div>
    </div>
  </div>

  <!-- Charts Row 2 -->
  <div class="charts-grid">
    <!-- Candidates by Party -->
    <div class="chart-card">
      <h3><i class="fas fa-chart-column"></i> Candidates by Party</h3>
      <div class="chart-wrap">
        <canvas id="partyChart"></canvas>
      </div>
    </div>
    
    <!-- Candidates by Department -->
    <div class="chart-card">
      <h3><i class="fas fa-chart-bar"></i> Candidates by Department</h3>
      <div class="chart-wrap">
        <canvas id="departmentChart"></canvas>
      </div>
    </div>
  </div>

  <!-- Charts Row 3 
  <div class="charts-grid">
     Candidates by Campus 
    <div class="chart-card">
      <h3><i class="fas fa-location-dot"></i> Candidates by Campus</h3>
      <div class="chart-wrap">
        <canvas id="campusChart"></canvas>
      </div>
    </div>
    
     Turnout by Year Level 
    <div class="chart-card">
      <h3><i class="fas fa-graduation-cap"></i> Voter Turnout by Year Level</h3>
      <div class="chart-wrap">
        <canvas id="yearTurnoutChart"></canvas>
      </div>
    </div>
    </div>
-->
  <!-- Top 10 Candidates -->
  <?php if (!empty($topCandidates)): ?>
  <div class="tally-section">
    <h2><i class="fas fa-crown"></i> Top 10 Candidates (All Positions)</h2>
    <div class="position-tally">
      <div class="candidate-list">
        <?php 
        $totalTopVotes = array_sum(array_column($topCandidates, 'vote_count'));
        foreach ($topCandidates as $index => $cand): 
          $totalVotesForCandidate = (int)$cand['vote_count'];
          $maxTopVotes = !empty($topCandidates) ? max(array_column($topCandidates, 'vote_count')) : 1;
          $barPercentage = $maxTopVotes > 0 ? ($totalVotesForCandidate / $maxTopVotes) * 100 : 0;
          $votePercentage = $totalTopVotes > 0 ? ($totalVotesForCandidate / $totalTopVotes) * 100 : 0;
          $isTop = $index < 3;
        ?>
          <div class="candidate-row <?php echo $index === 0 ? 'winner' : ''; ?>">
            <div class="candidate-info">
              <div class="rank <?php echo $isTop ? 'top-rank' : ''; ?>">
                <?php if ($index === 0): ?>
                  <i class="fas fa-crown"></i>
                <?php elseif ($index === 1): ?>
                  <i class="fas fa-medal"></i>
                <?php elseif ($index === 2): ?>
                  <i class="fas fa-award"></i>
                <?php else: ?>
                  <?php echo $index + 1; ?>
                <?php endif; ?>
              </div>
              <div>
                <div class="candidate-name">
                  <?php echo h(trim($cand['FirstName'] . ' ' . $cand['LastName'])); ?>
                  <?php if (!empty($cand['Party'])): ?>
                    <span class="party-label"><?php echo h($cand['Party']); ?></span>
                  <?php endif; ?>
                </div>
                <div style="font-size:12px;color:#6b7280;margin-top:2px;">
                  <?php echo h($cand['Position']); ?> • <?php echo h($cand['Department'] ?? '—'); ?> • <?php echo h($cand['Campus'] ?? '—'); ?>
                </div>
              </div>
            </div>
            
            <div style="display:flex;align-items:center;gap:12px;">
              <div class="vote-bar">
                <div class="vote-bar-fill" style="width:<?php echo $barPercentage; ?>%"></div>
              </div>
              <div class="vote-count">
                <i class="fas fa-hashtag"></i>
                <?php echo number_format($totalVotesForCandidate); ?>
              </div>
              <div class="vote-percentage">
                <?php echo number_format($votePercentage, 1); ?>%
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Vote Tally Section -->
  <div class="tally-section">
    <h2><i class="fas fa-trophy"></i> Detailed Vote Tally by Position</h2>
    
    <?php if (empty($votesByPosition)): ?>
      <div class="empty-state">
        <i class="fas fa-inbox" style="font-size:48px;margin-bottom:12px;opacity:0.3;"></i>
        <p>No candidates found.</p>
      </div>
    <?php else: ?>
      <?php foreach ($POSITION_ORDER as $pos): ?>
        <?php if (isset($votesByPosition[$pos])): 
          $candidates = $votesByPosition[$pos];
          $maxVotes = !empty($candidates) ? max(array_column($candidates, 'vote_count')) : 1;
          $totalVotesForPosition = array_sum(array_column($candidates, 'vote_count'));
        ?>
          <div class="position-tally">
            <h3>
              <span class="position-badge"><?php echo h($pos); ?></span>
              <span style="color:#6b7280;font-size:14px;font-weight:400;margin-left:auto;">
                <?php echo count($candidates); ?> candidate<?php echo count($candidates) != 1 ? 's' : ''; ?> • 
                <?php echo number_format($totalVotesForPosition); ?> total votes
              </span>
            </h3>
            
            <div class="candidate-list">
              <?php foreach ($candidates as $index => $cand): 
                $isWinner = $index === 0 && $cand['vote_count'] > 0;
                $barPercentage = $maxVotes > 0 ? ($cand['vote_count'] / $maxVotes) * 100 : 0;
                $votePercentage = $totalVotesForPosition > 0 ? ($cand['vote_count'] / $totalVotesForPosition) * 100 : 0;
              ?>
                <div class="candidate-row <?php echo $isWinner ? 'winner' : ''; ?>">
                  <div class="candidate-info">
                    <div class="rank"><?php echo $index + 1; ?></div>
                    <div>
                      <div class="candidate-name">
                        <?php echo h(trim($cand['FirstName'] . ' ' . $cand['LastName'])); ?>
                        <?php if (!empty($cand['Party'])): ?>
                          <span class="party-label"><?php echo h($cand['Party']); ?></span>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                  
                  <div style="display:flex;align-items:center;gap:12px;">
                    <div class="vote-bar">
                      <div class="vote-bar-fill" style="width:<?php echo $barPercentage; ?>%"></div>
                    </div>
                    <div class="vote-count">
                      <i class="fas fa-hashtag"></i>
                      <?php echo number_format($cand['vote_count']); ?>
                    </div>
                    <div class="vote-percentage">
                      <?php echo number_format($votePercentage, 1); ?>%
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <footer>&copy; 2025 Online Election Voting System</footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  // Chart.js default settings
  Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
  Chart.defaults.color = '#374151';
  
  // Voter Turnout Pie Chart
  new Chart(document.getElementById('turnoutChart').getContext('2d'), {
    type: 'doughnut',
  data: {
      labels: ['Voted', 'Not Yet Voted'],
    datasets: [{
        data: [<?php echo $votedCount; ?>, <?php echo $unvotedCount; ?>],
        backgroundColor: ['#10b981', '#f59e0b'],
        borderWidth: 2,
        borderColor: '#fff'
    }]
  },
  options: {
      responsive: true,
      maintainAspectRatio: false,
    plugins: {
        legend: {
          position: 'bottom',
          labels: {
            padding: 16,
            font: { size: 13, weight: '600' }
          }
        },
        tooltip: {
          callbacks: {
            label: function(context) {
              const total = <?php echo $totalVoters; ?>;
              const value = context.parsed;
              const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
              return context.label + ': ' + value.toLocaleString() + ' (' + percentage + '%)';
            }
          }
        }
    }
  }
});

  // Candidates by Position Bar Chart
  new Chart(document.getElementById('positionChart').getContext('2d'), {
    type: 'bar',
    data: {
      labels: <?php 
        $posLabels = [];
        $posCounts = [];
        foreach ($POSITION_ORDER as $pos) {
          $count = isset($votesByPosition[$pos]) ? count($votesByPosition[$pos]) : 0;
          $posLabels[] = $pos;
          $posCounts[] = $count;
        }
        echo j($posLabels); 
      ?>,
      datasets: [{
        label: 'Number of Candidates',
        data: <?php echo j($posCounts); ?>,
        backgroundColor: '#3b82f6',
        borderColor: '#2563eb',
        borderWidth: 1,
        borderRadius: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            stepSize: 1,
            font: { size: 12 }
          },
          grid: { color: '#f3f4f6' }
        },
        x: {
          ticks: {
            font: { size: 11 },
            maxRotation: 45,
            minRotation: 45
          },
          grid: { display: false }
        }
      },
      plugins: {
        legend: {
          display: false
        }
      }
    }
  });
  
  // Candidates by Party Pie Chart
  new Chart(document.getElementById('partyChart').getContext('2d'), {
    type: 'pie',
    data: {
      labels: <?php echo j(array_column($partyStats, 'Party')); ?>,
      datasets: [{
        data: <?php echo j(array_column($partyStats, 'count')); ?>,
        backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899'],
        borderWidth: 2,
        borderColor: '#fff'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            padding: 12,
            font: { size: 12 }
          }
        }
      }
    }
  });
  
  // Candidates by Department Bar Chart
  new Chart(document.getElementById('departmentChart').getContext('2d'), {
    type: 'bar',
    data: {
      labels: <?php echo j(array_column($deptStats, 'Department')); ?>,
      datasets: [{
        label: 'Number of Candidates',
        data: <?php echo j(array_column($deptStats, 'count')); ?>,
        backgroundColor: '#10b981',
        borderColor: '#059669',
        borderWidth: 1,
        borderRadius: 6
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        x: {
          beginAtZero: true,
          ticks: {
            stepSize: 1,
            font: { size: 12 }
          },
          grid: { color: '#f3f4f6' }
        },
        y: {
          ticks: {
            font: { size: 12 }
          },
          grid: { display: false }
        }
      },
      plugins: {
        legend: {
          display: false
        }
      }
    }
  });
  /*
  // Candidates by Campus Doughnut Chart
  new Chart(document.getElementById('campusChart').getContext('2d'), {
    type: 'doughnut',
    data: {
      labels: <?php echo j(array_column($campusStats, 'Campus')); ?>,
      datasets: [{
        data: <?php echo j(array_column($campusStats, 'count')); ?>,
        backgroundColor: ['#8b5cf6', '#ec4899', '#10b981', '#f59e0b'],
        borderWidth: 2,
        borderColor: '#fff'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            padding: 16,
            font: { size: 13, weight: '600' }
          }
        },
        tooltip: {
          callbacks: {
            label: function(context) {
              const total = <?php echo array_sum(array_column($campusStats, 'count')); ?>;
              const value = context.parsed;
              const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
              return context.label + ': ' + value + ' (' + percentage + '%)';
            }
          }
        }
      }
    }
  });
  
  // Voter Turnout by Year Level (Stacked Bar)
  new Chart(document.getElementById('yearTurnoutChart').getContext('2d'), {
    type: 'bar',
    data: {
      labels: <?php echo j(array_column($yearStats, 'Year')); ?>,
      datasets: [
        {
          label: 'Voted',
          data: <?php echo j(array_column($yearStats, 'voted')); ?>,
          backgroundColor: '#10b981',
          borderColor: '#059669',
          borderWidth: 1,
          borderRadius: 6
        },
        {
          label: 'Not Voted',
          data: <?php echo j(array_column($yearStats, 'unvoted')); ?>,
          backgroundColor: '#f59e0b',
          borderColor: '#d97706',
          borderWidth: 1,
          borderRadius: 6
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        x: {
          stacked: true,
          ticks: {
            font: { size: 12 }
          },
          grid: { display: false }
        },
        y: {
          stacked: true,
          beginAtZero: true,
          ticks: {
            stepSize: 1,
            font: { size: 12 }
          },
          grid: { color: '#f3f4f6' }
        }
      },
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            padding: 12,
            font: { size: 12, weight: '600' }
          }
        },
        tooltip: {
          callbacks: {
            label: function(context) {
              const datasetLabel = context.dataset.label || '';
              const value = context.parsed.y;
              return datasetLabel + ': ' + value;
            }
          }
        }
      }
    }
}); */
</script>
</body>
</html>

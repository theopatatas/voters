<?php
// (dev) show errors while wiring
ini_set('display_errors', 1); ini_set('display_startup_errors', 1); error_reporting(E_ALL);

session_start();
if (empty($_SESSION['user'])) { header('Location: index.php'); exit; }
if (empty($_SESSION['ballot_started'])) { header('Location: home.php?msg=ballot_not_started'); exit; }

// Check maintenance mode and voting enabled
require __DIR__ . '/dbcon.php';
try {
    $maintenanceStmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'maintenance_mode'");
    $maintenanceRow = $maintenanceStmt->fetch();
    if (($maintenanceRow['setting_value'] ?? '0') == '1') { header('Location: maintenance.php'); exit; }
    
    $votingStmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'voting_enabled'");
    $votingRow = $votingStmt->fetch();
    if (($votingRow['setting_value'] ?? '1') != '1') { header('Location: home.php'); exit; }
} catch (PDOException $e) {}
unset($maintenanceStmt, $maintenanceRow, $votingStmt, $votingRow);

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
        ]);
    }
} catch (PDOException $e) {}

$user   = $_SESSION['user'];
$campus = $_GET['campus'] ?? ($_SESSION['ballot_campus'] ?? ($user['campus'] ?? $user['Campus'] ?? null));
$dept   = $user['dept'] ?? $user['Department'] ?? null;

// Timer logic - 30 minutes
$votingDuration = 30 * 60; // 30 minutes in seconds
$startTime = $_SESSION['ballot_timestamp'] ?? time();
$elapsed = time() - $startTime;
$remaining = max(0, $votingDuration - $elapsed);

// If time expired, auto-submit
if ($remaining <= 0) {
    // Time expired - redirect to auto-submit
    echo '<script>window.location.href="submit_vote.php?timeout=1";</script>';
    exit;
}

/* db helpers */
function db_driver(){ foreach (['pdo','conn','con'] as $v) if (isset($GLOBALS[$v])) return $v; throw new RuntimeException('No DB handle'); }
function db_all($sql,$params=[]){
  $d=db_driver();
  if ($d==='pdo' && $GLOBALS['pdo'] instanceof PDO){ $st=$GLOBALS['pdo']->prepare($sql); $st->execute($params); return $st->fetchAll(PDO::FETCH_ASSOC); }
  $m=$GLOBALS[$d]; if($params){$st=$m->prepare($sql);$types=str_repeat('s',count($params));$st->bind_param($types,...$params);$st->execute();$res=$st->get_result();} else {$res=$m->query($sql);}
  return $res?$res->fetch_all(MYSQLI_ASSOC):[];
}

/* load positions + candidates — ALWAYS limited by department (and campus if given) */
$where  = "WHERE Department = ?";
$params = [$dept];
if ($campus){ $where .= " AND Campus = ?"; $params[] = $campus; }

// Limit Representative candidates by the same course as logged-in voter
$rows = db_all("
  SELECT CandidateID, Position, Party, FirstName, MiddleName, LastName, Course, Gender, Year, Photo
  FROM candidate
  $where
  ORDER BY Position, LastName, FirstName
", $params);

// After your database query, add this diagnostic code
echo "<!-- DEBUG: Database Photo Values -->\n";
foreach ($rows as $row) {
    echo "<!-- Candidate ID: " . $row['CandidateID'] . " | Photo: '" . $row['Photo'] . "' -->\n";
}

// Check what files actually exist in the candidates directory
$candidatesDir = __DIR__ . '/images/candidates/';
echo "<!-- DEBUG: Checking directory: " . $candidatesDir . " -->\n";
if (is_dir($candidatesDir)) {
    $files = scandir($candidatesDir);
    echo "<!-- Files in candidates directory: " . implode(', ', $files) . " -->\n";
} else {
    echo "<!-- ERROR: candidates directory does not exist -->\n";
}

// Filter representatives by course
$course = $user['course'] ?? $user['Course'] ?? null;
if ($course) {
    $rows = array_filter($rows, function($r) use ($course) {
        // Only show Representative if same course
        if (stripos($r['Position'], 'Representative') !== false) {
            return trim($r['Course']) === trim($course);
        }
        return true; // Show others normally
    });
}

/* Photo URL normalizer - FIXED FOR DATABASE PATHS */
function get_photo_url($photo) {
    $photo = trim((string)$photo);
    
    // If empty, return default image
    if (empty($photo) || $photo === 'NULL' || $photo === 'null') {
        return 'images/candidates/default.png';
    }
    
    // If it's already a full URL, return as is
    if (preg_match('~^(https?://|/)~', $photo)) {
        return $photo;
    }
    
    // Common cases for database paths:
    // 1. If it's just a filename without path, assume it's in images/candidates/
    if (!str_contains($photo, '/') && !str_contains($photo, '\\')) {
        $possible_path = 'images/candidates/' . $photo;
        if (file_exists(__DIR__ . '/' . $possible_path)) {
            return $possible_path;
        }
    }
    
    // 2. If it has a path but we need to fix it
    // Remove any "../" or "./" for security and normalize path
    $clean_path = str_replace(['../', './'], '', $photo);
    
    // Check if the path exists as stored in database
    if (file_exists(__DIR__ . '/' . $clean_path)) {
        return $clean_path;
    }
    
    // 3. Try with images/candidates/ prefix if not already there
    if (!str_starts_with($clean_path, 'images/candidates/')) {
        $prefixed_path = 'images/candidates/' . basename($clean_path);
        if (file_exists(__DIR__ . '/' . $prefixed_path)) {
            return $prefixed_path;
        }
    }
    
    // 4. Try just the filename in images/candidates/
    $filename_only = basename($clean_path);
    $filename_path = 'images/candidates/' . $filename_only;
    if (file_exists(__DIR__ . '/' . $filename_path)) {
        return $filename_path;
    }
    
    // Final fallback to default image
    return 'images/candidates/default.png';
}

/* Debug function to check image paths */
function debug_photo_paths($rows) {
    echo "<!-- DEBUG PHOTO PATHS -->\n";
    foreach ($rows as $index => $row) {
        $db_photo = $row['Photo'] ?? 'NULL';
        $resolved_path = get_photo_url($db_photo);
        $full_path = __DIR__ . '/' . $resolved_path;
        $exists = file_exists($full_path) ? 'EXISTS' : 'MISSING';
        echo "<!-- Candidate {$row['CandidateID']}: DB='{$db_photo}' -> RESOLVED='{$resolved_path}' -> {$exists} -->\n";
    }
    echo "<!-- END DEBUG -->\n";
}

// Uncomment the line below to see debug information about image paths
// debug_photo_paths($rows);

/* group for rendering */
$groups = [];
foreach ($rows as $r) { $pos = trim($r['Position'] ?: 'Unspecified'); $groups[$pos][] = $r; }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Ballot | OEVS Voting 2025</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    :root{ --bg:#f6f8fc; --ink:#0f2653; --muted:#5b6b86; --card:#fff; --line:#e7edf6; --soft:rgba(12,27,64,.06);
           --r:14px; --pad:18px; --gap:14px; --site-width:960px; }
    *{ box-sizing:border-box } html,body{ height:100% }
    body{ margin:0; background:var(--bg); color:var(--ink); font:14px/1.55 Inter, ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif }
    .wrap{ max-width:var(--site-width); margin:0 auto; padding:18px; }
    .card{ background:var(--card); border:1px solid var(--line); border-radius:var(--r); box-shadow:0 10px 28px var(--soft); padding:var(--pad) }
    h1{ font-size:20px; margin:0 0 6px } .muted{ color:var(--muted); font-size:12.5px }
    .pos{ margin-top:18px } .pos h2{ font-size:16px; margin:0 0 10px }
    .grid{ display:grid; gap:var(--gap); grid-template-columns:repeat(auto-fit, minmax(260px,1fr)); }
    .cand{ display:flex; gap:10px; align-items:center; padding:10px 12px; border:1px solid var(--line); border-radius:10px; background:#fff }
    .cand + .cand{ margin-top:10px } .btn{ display:inline-flex; gap:8px; align-items:center; border-radius:10px; border:1px solid var(--line); padding:10px 14px; font-weight:700; background:#fff }
    .btn.primary{ background:#1c3770; border-color:#1c3770; color:#fff } .actions{ display:flex; gap:10px; margin-top:20px }
  </style>
</head>
<body>
  <?php require __DIR__.'/header.php'; ?>

  <main class="wrap">
    <form class="card" method="post" action="submit_vote.php" id="votingForm">
      <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
        <div>
          <h1 style="margin: 0 0 6px;">Ballot</h1>
          <div class="muted">
            <?= htmlspecialchars($user['name'] ?? $user['SchoolID'] ?? 'Student', ENT_QUOTES, 'UTF-8') ?>
            • Department: <?= htmlspecialchars($dept ?? '—', ENT_QUOTES, 'UTF-8') ?>
            <?= $campus ? ' • Campus: '.htmlspecialchars($campus, ENT_QUOTES, 'UTF-8') : '' ?>
          </div>
        </div>
        <div id="timer-display" style="background: linear-gradient(135deg, #dc2626, #ef4444); color: white; padding: 12px 20px; border-radius: 10px; font-weight: 700; font-size: 18px; display: flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);">
          <i class="fas fa-clock"></i>
          <span id="timer">30:00</span>
        </div>
      </div>

      <?php if (!$groups): ?>
        <p class="muted" style="margin-top:8px">No candidates found for your department.</p>
      <?php else: 
// Define the desired position order
$desired_order = ['Governor', 'Vice Governor', 'Secretary', 'Treasurer', 'Auditor', 'Social-Media Manager', 'Representative'];

// Reorder groups according to desired order
$ordered_groups = [];
foreach ($desired_order as $pos) {
    if (isset($groups[$pos])) {
        $ordered_groups[$pos] = $groups[$pos];
    }
}

// Add any remaining positions that weren't in the desired order
foreach ($groups as $pos => $cands) {
    if (!in_array($pos, $desired_order)) {
        $ordered_groups[$pos] = $cands;
    }
}

foreach ($ordered_groups as $position => $cands): ?>
        <section class="pos">
          <h2><?= htmlspecialchars($position, ENT_QUOTES, 'UTF-8') ?></h2>
          <div class="grid">
            <?php foreach ($cands as $c):
              $name = trim(preg_replace('/\s+/', ' ', ($c['FirstName'] ?? '').' '.($c['MiddleName'] ?? '').' '.($c['LastName'] ?? '')));
              $label = $name ?: ('Candidate #'.$c['CandidateID']);
              $meta  = implode(' • ', array_filter([ $c['Party'] ?: 'Independent', $c['Course'] ?? null, $c['Gender'] ?? null, $c['Year'] ?? null ]));
              $input = 'pos['.$position.']'; $id='p'.md5($position).'_'.$c['CandidateID'];
              $photo_url = get_photo_url($c['Photo'] ?? '');
              
              // Debug output for troubleshooting (remove in production)
              // echo "<!-- DEBUG: Candidate {$c['CandidateID']} - DB Photo: " . ($c['Photo'] ?? 'empty') . " -> Resolved: $photo_url -->";
            ?>
              <label class="cand" for="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>">
                <input type="radio" id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"
                       name="<?= htmlspecialchars($input, ENT_QUOTES, 'UTF-8') ?>"
                       value="<?= (int)$c['CandidateID'] ?>">
                <div class="candidate-photo">
                  <img src="<?= htmlspecialchars($photo_url, ENT_QUOTES, 'UTF-8') ?>" 
                       alt="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>"
                       style="width: 100%; height: 100%; object-fit: cover;"
                       onerror="this.onerror=null; this.src='images/candidates/default.png';">
                </div>
                <div class="candidate-info">
                  <div style="font-weight:700"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></div>
                  <small style="color:#5b6b86"><?= htmlspecialchars($meta, ENT_QUOTES, 'UTF-8') ?></small>
                </div>
              </label>
            <?php endforeach; ?>
            
            <!-- Unselect option -->
            <label class="cand unselect-option" for="unselect_<?= md5($position) ?>">
              <input type="radio" id="unselect_<?= md5($position) ?>"
                     name="<?= htmlspecialchars($input, ENT_QUOTES, 'UTF-8') ?>"
                     value="">
              <div class="candidate-photo">
                <i class="fas fa-times-circle"></i>
              </div>
              <div class="candidate-info">
                <div style="font-weight:700; color: #dc2626;">Don't Vote</div>
                <small style="color:#6b7280">Skip this position</small>
              </div>
            </label>
          </div>
        </section>
      <?php endforeach; endif; ?>

      <div class="actions">
        <button class="btn" type="button" onclick="window.location.href='home.php'"><i class="fa-solid fa-arrow-left"></i>Previous</button>
        <button class="btn primary" type="button" onclick="showConfirmation()"><i class="fa-solid fa-eye"></i>Review Votes</button>
      </div>
      <input type="hidden" name="campus" value="<?= htmlspecialchars($campus ?? '', ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="timeout" id="timeoutFlag" value="0">
    </form>
  </main>

  <!-- Confirmation Modal -->
  <div id="confirmationModal" class="modal" style="display: none;">
    <div class="modal-content">
      <div class="modal-header">
        <h2><i class="fas fa-check-circle"></i> Review Your Votes</h2>
        <p>Please review your selections before submitting</p>
      </div>
      
      <div class="modal-body" id="voteSummary">
        <!-- Vote summary will be populated here -->
      </div>
      
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeConfirmation()">
          <i class="fas fa-edit"></i> Edit Votes
        </button>
        <button type="button" class="btn btn-primary" onclick="submitVote()">
          <i class="fas fa-paper-plane"></i> Submit Vote
        </button>
      </div>
    </div>
  </div>

  <script>
    // Timer countdown
    let remainingSeconds = <?= $remaining ?>;
    const timerElement = document.getElementById('timer');
    const timerDisplay = document.getElementById('timer-display');
    const form = document.getElementById('votingForm');
    
    function formatTime(seconds) {
      const mins = Math.floor(seconds / 60);
      const secs = seconds % 60;
      return `${mins}:${secs.toString().padStart(2, '0')}`;
    }
    
    function updateTimer() {
      if (remainingSeconds <= 0) {
        // Time's up - auto submit
        document.getElementById('timeoutFlag').value = '1';
        alert('Time is up! Your ballot will be submitted automatically.');
        form.submit();
        return;
      }
      
      timerElement.textContent = formatTime(remainingSeconds);
      
      // Change color based on time remaining
      if (remainingSeconds <= 60) {
        // Last minute - flash red
        timerDisplay.style.background = 'linear-gradient(135deg, #dc2626, #ef4444)';
        timerDisplay.style.animation = 'pulse 1s infinite';
      } else if (remainingSeconds <= 300) {
        // Last 5 minutes - orange
        timerDisplay.style.background = 'linear-gradient(135deg, #f59e0b, #d97706)';
      } else {
        // Normal - green
        timerDisplay.style.background = 'linear-gradient(135deg, #059669, #10b981)';
      }
      
      remainingSeconds--;
      setTimeout(updateTimer, 1000);
    }
    
    // Start timer
    updateTimer();
    
    // Prevent back button after submission
    let formSubmitted = false;
    form.addEventListener('submit', function() {
      formSubmitted = true;
      sessionStorage.setItem('votingSubmitted', 'true');
    });
    
    // Check if user tried to come back after voting
    if (sessionStorage.getItem('votingSubmitted') === 'true') {
      alert('You have already submitted your vote. You cannot vote again.');
      window.location.href = 'vote_results.php';
    }
    
    // Warn before leaving
    window.addEventListener('beforeunload', function(e) {
      if (!formSubmitted && remainingSeconds > 0) {
        e.preventDefault();
        e.returnValue = 'Are you sure you want to leave? Your voting session is still active.';
        return e.returnValue;
      }
    });
    
    // Confirmation modal functions
    function showConfirmation() {
      const modal = document.getElementById('confirmationModal');
      const summary = document.getElementById('voteSummary');
      
      // Collect all selected votes
      const votes = {};
      const radioGroups = document.querySelectorAll('input[type="radio"]:checked');
      
      let summaryHTML = '<div class="vote-summary">';
      
      radioGroups.forEach(radio => {
        const position = radio.name.replace('pos[', '').replace(']', '');
        const candidateId = radio.value;
        const candidateLabel = radio.closest('label').querySelector('.candidate-info div').textContent;
        
        votes[position] = {
          id: candidateId,
          name: candidateLabel
        };
      });
      
      // Display summary
      Object.keys(votes).forEach(position => {
        const vote = votes[position];
        if (vote.id === '') {
          summaryHTML += `
            <div class="vote-item">
              <div class="position">${position}</div>
              <div class="candidate selected">❌ No Vote Selected</div>
            </div>
          `;
        } else {
          summaryHTML += `
            <div class="vote-item">
              <div class="position">${position}</div>
              <div class="candidate selected">✅ ${vote.name}</div>
            </div>
          `;
        }
      });
      
      summaryHTML += '</div>';
      summary.innerHTML = summaryHTML;
      
      modal.style.display = 'flex';
    }
    
    function closeConfirmation() {
      document.getElementById('confirmationModal').style.display = 'none';
    }
    
    function submitVote() {
      formSubmitted = true;
      document.getElementById('votingForm').submit();
    }
    
    // Enhanced image error handling
    document.addEventListener('DOMContentLoaded', function() {
      const images = document.querySelectorAll('.candidate-photo img');
      images.forEach(img => {
        img.addEventListener('error', function() {
          console.log('Image failed to load:', this.src);
          this.src = 'images/candidates/default.png';
        });
      });
    });
  </script>
  
  <style>
    @keyframes pulse {
      0%, 100% { transform: scale(1); }
      50% { transform: scale(1.05); }
    }
    
    /* Candidate photo styling */
    .candidate-photo {
      width: 80px;
      height: 80px;
      border-radius: 12px;
      overflow: hidden;
      background: #f3f4f6;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 16px;
      flex-shrink: 0;
      border: 2px solid #e5e7eb;
    }
    
    .candidate-photo img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    
    .candidate-photo i {
      font-size: 32px;
      color: #dc2626;
    }
    
    .candidate-info {
      flex: 1;
      min-width: 0;
    }
    
    .cand {
      display: flex;
      align-items: center;
      padding: 16px;
      border: 2px solid #e5e7eb;
      border-radius: 12px;
      cursor: pointer;
      transition: all 0.3s ease;
      background: #fff;
      margin-bottom: 12px;
    }
    
    .cand:hover {
      border-color: #3b82f6;
      box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15);
      transform: translateY(-2px);
    }
    
    .cand input[type="radio"] {
      margin-right: 16px;
      transform: scale(1.2);
    }
    
    .cand input[type="radio"]:checked + .candidate-photo {
      border: 3px solid #3b82f6;
    }
    
    .cand input[type="radio"]:checked {
      accent-color: #3b82f6;
    }
    
    .unselect-option {
      border-color: #fbbf24 !important;
      background: #fef3c7 !important;
    }
    
    .unselect-option:hover {
      border-color: #f59e0b !important;
      background: #fde68a !important;
    }
    
    .unselect-option input[type="radio"]:checked + .candidate-photo {
      border: 3px solid #f59e0b !important;
    }
    
    .unselect-option input[type="radio"]:checked {
      accent-color: #f59e0b !important;
    }
    
    /* Modal styling */
    .modal {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.5);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 1000;
    }
    
    .modal-content {
      background: white;
      border-radius: 16px;
      max-width: 600px;
      width: 90%;
      max-height: 80vh;
      overflow-y: auto;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
    }
    
    .modal-header {
      padding: 24px;
      border-bottom: 1px solid #e5e7eb;
      text-align: center;
    }
    
    .modal-header h2 {
      margin: 0 0 8px;
      font-size: 24px;
      font-weight: 700;
      color: #1f2937;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 12px;
    }
    
    .modal-header p {
      margin: 0;
      color: #6b7280;
      font-size: 14px;
    }
    
    .modal-body {
      padding: 24px;
    }
    
    .vote-summary {
      display: flex;
      flex-direction: column;
      gap: 16px;
    }
    
    .vote-item {
      padding: 16px;
      border: 2px solid #e5e7eb;
      border-radius: 12px;
      background: #f9fafb;
    }
    
    .vote-item .position {
      font-weight: 700;
      font-size: 16px;
      color: #374151;
      margin-bottom: 8px;
    }
    
    .vote-item .candidate {
      font-size: 14px;
      color: #6b7280;
    }
    
    .vote-item .candidate.selected {
      font-weight: 600;
      color: #059669;
    }
    
    .modal-footer {
      padding: 24px;
      border-top: 1px solid #e5e7eb;
      display: flex;
      gap: 12px;
      justify-content: flex-end;
    }
    
    .modal-footer .btn {
      padding: 12px 24px;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      border: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.3s ease;
    }
    
    .modal-footer .btn-secondary {
      background: #f3f4f6;
      color: #374151;
      border: 2px solid #d1d5db;
    }
    
    .modal-footer .btn-secondary:hover {
      background: #e5e7eb;
    }
    
    .modal-footer .btn-primary {
      background: linear-gradient(135deg, #059669, #10b981);
      color: white;
      box-shadow: 0 4px 12px rgba(5, 150, 105, 0.3);
    }
    
    .modal-footer .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(5, 150, 105, 0.4);
    }
    
    @media (max-width: 768px) {
      #timer-display {
        padding: 10px 16px !important;
        font-size: 16px !important;
      }
      
      .candidate-photo {
        width: 60px;
        height: 60px;
        margin-right: 12px;
      }
      
      .cand {
        padding: 12px;
      }
    }
  </style>
</body>
</html>
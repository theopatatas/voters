<?php
session_start();

// Check if user is logged in
if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

require __DIR__ . '/dbcon.php';

// Check maintenance mode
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
}

// Check if voting is enabled
try {
    $votingStmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'voting_enabled'");
    $votingRow = $votingStmt->fetch();
    $votingEnabled = $votingRow['setting_value'] ?? '1';
} catch (PDOException $e) {
    $votingEnabled = '1';
}

if ($votingEnabled != '1') {
    $_SESSION['error_message'] = 'Voting is currently disabled.';
    header('Location: home.php');
    exit;
}

$user = $_SESSION['user'];

// Check if user has already voted
$status = strtolower((string)($user['status'] ?? $user['Status'] ?? ''));
if (in_array($status, ['voted', 'yes'], true)) {
    $_SESSION['error_message'] = 'You have already voted.';
    header('Location: home.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accept_disclaimer'])) {
    // Set ballot session variables
    $_SESSION['ballot_started'] = true;
    $_SESSION['ballot_campus'] = $user['campus'] ?? $user['Campus'] ?? null;
    $_SESSION['ballot_timestamp'] = time();
    
    // Redirect to voting page
    header('Location: vote.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Voting Disclaimer | OEVS Voting 2025</title>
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

    .disclaimer-header{
      text-align: center;
      margin-bottom: 32px;
      padding: 24px;
      background: linear-gradient(135deg, #f8fafc, #e2e8f0);
      border-radius: 16px;
      border: 2px solid #cbd5e1;
    }

    .disclaimer-header h1{
      margin: 0 0 12px;
      font-size: 28px;
      font-weight: 800;
      color: #1e293b;
      text-transform: uppercase;
      letter-spacing: 1px;
    }

    .disclaimer-header p{
      margin: 0;
      font-size: 16px;
      color: #64748b;
      font-weight: 600;
    }

    .disclaimer-content{
      background: #fff;
      border: 2px solid #fbbf24;
      border-radius: 16px;
      padding: 32px;
      margin-bottom: 24px;
    }

    .disclaimer-content h2{
      margin: 0 0 20px;
      font-size: 22px;
      font-weight: 700;
      color: #92400e;
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .disclaimer-list{
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .disclaimer-list li{
      padding: 12px 0;
      border-bottom: 1px solid #fde68a;
      display: flex;
      align-items: flex-start;
      gap: 12px;
    }

    .disclaimer-list li:last-child{
      border-bottom: none;
    }

    .disclaimer-list .icon{
      width: 24px;
      height: 24px;
      background: #fbbf24;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #92400e;
      font-size: 12px;
      font-weight: 700;
      flex-shrink: 0;
      margin-top: 2px;
    }

    .disclaimer-list .content{
      flex: 1;
    }

    .disclaimer-list .content strong{
      color: #92400e;
      font-weight: 700;
    }

    .warning-box{
      background: linear-gradient(135deg, #fef3c7, #fde68a);
      border: 2px solid #f59e0b;
      border-radius: 12px;
      padding: 20px;
      margin: 24px 0;
      text-align: center;
    }

    .warning-box h3{
      margin: 0 0 8px;
      font-size: 18px;
      font-weight: 700;
      color: #92400e;
    }

    .warning-box p{
      margin: 0;
      font-size: 14px;
      color: #92400e;
      font-weight: 600;
    }

    .action-buttons{
      display: flex;
      gap: 16px;
      justify-content: center;
      margin-top: 32px;
    }

    .btn{
      padding: 14px 32px;
      border-radius: 12px;
      font-weight: 600;
      font-size: 16px;
      cursor: pointer;
      transition: all 0.3s ease;
      border: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      text-decoration: none;
      text-align: center;
      justify-content: center;
    }
    
    .btn * {
      color: inherit;
    }

    .btn-primary{
      background: linear-gradient(135deg, rgba(5, 150, 105, 0.9), rgba(16, 185, 129, 0.9));
      color: white !important;
      box-shadow: 0 4px 12px rgba(5, 150, 105, 0.3);
      border: 2px solid #047857;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
    }

    .btn-primary:hover{
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(5, 150, 105, 0.4);
      background: linear-gradient(135deg, rgba(4, 120, 87, 0.9), rgba(5, 150, 105, 0.9));
      backdrop-filter: blur(15px);
      -webkit-backdrop-filter: blur(15px);
    }
    
    .btn-primary span,
    .btn-primary i{
      color: white !important;
      font-weight: 700;
    }
    
    .btn-primary button{
      color: white !important;
    }

    .btn-secondary{
      background: #f3f4f6;
      color: #374151;
      border: 2px solid #d1d5db;
    }

    .btn-secondary:hover{
      background: #e5e7eb;
      transform: translateY(-1px);
    }

    /* Mobile responsive */
    @media (max-width: 768px) {
      .container-body{
        padding: 0 16px;
      }
      
      .disclaimer-header h1{
        font-size: 24px;
      }
      
      .disclaimer-content{
        padding: 24px;
      }
      
      .disclaimer-content h2{
        font-size: 20px;
      }
      
      .action-buttons{
        flex-direction: column;
        gap: 12px;
      }
      
      .btn{
        width: 100%;
        justify-content: center;
      }
    }
  </style>
</head>
<body>

<?php require __DIR__.'/header.php'; ?>

<main class="container-body" role="main">
  <!-- Disclaimer Header -->
  <div class="disclaimer-header">
    <h1>Voting Disclaimer</h1>
    <p>Please read the following information carefully before proceeding to vote.</p>
  </div>

  <!-- Disclaimer Content -->
  <div class="disclaimer-content">
    <h2>
      <i class="fas fa-exclamation-triangle"></i>
      Important Voting Information
    </h2>
    
    <ul class="disclaimer-list">
      <li>
        <div class="icon">1</div>
        <div class="content">
          <strong>One Vote Only:</strong> You may vote only once. After submitting your ballot, you cannot change your votes.
        </div>
      </li>
      
      <li>
        <div class="icon">2</div>
        <div class="content">
          <strong>Time Limit:</strong> You have a 30 minutes to complete your voting session. Please vote efficiently and carefully.
        </div>
      </li>
      
      <li>
        <div class="icon">3</div>
        <div class="content">
          <strong>Review Your Choices:</strong> You will have the opportunity to review all your selections before final submission.
        </div>
      </li>
      
      <li>
        <div class="icon">4</div>
        <div class="content">
          <strong>No Changes After Submission:</strong> Once you click “Submit Vote”, your choices are final and cannot be modified.
        </div>
      </li>
      
      <li>
        <div class="icon">5</div>
        <div class="content">
          <strong>Vote for All Positions:</strong> You may vote for candidates in each position, but you are not required to vote for every position.
        </div>
      </li>
    </ul>

    <div class="warning-box">
      <h3>⚠️ Final Warning</h3>
      <p>Make sure you are ready to vote before proceeding. This action cannot be undone!</p>
    </div>
  </div>

  <!-- Action Buttons -->
  <div class="action-buttons">
    <a href="home.php" class="btn btn-secondary">
      <i class="fas fa-arrow-left"></i>
      <span>Back to Home</span>
    </a>
    
    <form method="POST" style="display: inline;">
      <button type="submit" name="accept_disclaimer" class="btn btn-primary" 
        style="
          background: linear-gradient(135deg, rgba(5, 150, 105, 0.9), rgba(16, 185, 129, 0.9));
          backdrop-filter: blur(10px);
          -webkit-backdrop-filter: blur(10px);
          border: 2px solid #047857;
          color: white !important;
          text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
          box-shadow: 0 4px 12px rgba(5, 150, 105, 0.3);
          transition: all 0.3s ease;
        "
        onmouseover="this.style.background='linear-gradient(135deg, rgba(4, 120, 87, 0.9), rgba(5, 150, 105, 0.9))'; this.style.backdropFilter='blur(15px)'; this.style.webkitBackdropFilter='blur(15px)'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 8px 20px rgba(5, 150, 105, 0.4)'"
        onmouseout="this.style.background='linear-gradient(135deg, rgba(5, 150, 105, 0.9), rgba(16, 185, 129, 0.9))'; this.style.backdropFilter='blur(10px)'; this.style.webkitBackdropFilter='blur(10px)'; this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(5, 150, 105, 0.3)'"
      >
        <i class="fas fa-check-circle" style="color: white !important;"></i>
        <span style="color: white !important; font-weight: 700;">I Understand, Start Voting</span>
      </button>
    </form>
  </div>
</main>

</body>
</html>

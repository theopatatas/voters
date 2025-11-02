<?php
include('session.php');
include('dbcon.php');

// Check maintenance mode (election officer can still access)
$maintenanceResult = mysqli_query($conn, "SELECT setting_value FROM system_settings WHERE setting_key = 'maintenance_mode'");
$maintenanceRow = mysqli_fetch_assoc($maintenanceResult);
$maintenanceMode = $maintenanceRow['setting_value'] ?? '0';

/* Fetch quick stats */
$totalVoters = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM voters"))['count'];
$votedCount = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM voters WHERE Status='Voted'"))['count'];
$candidateCount = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM candidate"))['count'];
$turnoutPercent = $totalVoters > 0 ? round(($votedCount / $totalVoters) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Election Officer Home - Online Voting System</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --primary: #002f6c;
      --bg: #f4f6f8;
      --white: #fff;
      --border: #e5e7eb;
      --text: #374151;
      --muted: #6b7280;
    }
    
    * { box-sizing: border-box; }
    body {
      font-family: 'Inter', sans-serif;
      background: var(--bg);
      margin: 0;
      color: var(--text);
    }
    /*
    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 40px 20px;
    }
    */
    /* Header */
    .page-header {
      text-align: center;
      margin-bottom: 48px;
    }
    
    .page-header img {
      width: 100px;
      margin-bottom: 20px;
    }
    
    .page-header h1 {
      margin: 0 0 8px;
      font-size: 32px;
      font-weight: 700;
      color: var(--primary);
    }
    
    .page-header p {
      margin: 0;
      font-size: 16px;
      color: var(--muted);
    }
    
    /* Stats */
    .stats {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 20px;
      margin-bottom: 48px;
    }
    
    .stat {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 24px;
      text-align: center;
    }
    
    .stat-icon {
      font-size: 32px;
      color: var(--primary);
      margin-bottom: 12px;
    }
    
    .stat-value {
      font-size: 36px;
      font-weight: 700;
      color: var(--primary);
      margin-bottom: 8px;
    }
    
    .stat-label {
      font-size: 14px;
      color: var(--muted);
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    
    /* Quick Actions */
    .actions {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 20px;
      margin-bottom: 48px;
    }
    
    .action-card {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 24px;
      text-decoration: none;
      color: inherit;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      gap: 16px;
    }
    
    .action-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
      border-color: var(--primary);
    }
    
    .action-icon {
      width: 48px;
      height: 48px;
      background: linear-gradient(135deg, var(--primary), #0056b3);
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 20px;
      flex-shrink: 0;
    }
    
    .action-content h3 {
      margin: 0 0 4px;
      font-size: 18px;
      font-weight: 600;
      color: var(--text);
    }
    
    .action-content p {
      margin: 0;
      font-size: 14px;
      color: var(--muted);
    }
    
    /* Footer */
    footer {
      text-align: center;
      padding: 20px 0;
      color: var(--muted);
      font-size: 14px;
      border-top: 1px solid var(--border);
    }
    
    /* Responsive */
    @media (max-width: 768px) {
      .container {
        padding: 20px 16px;
      }
      
      .page-header h1 {
        font-size: 24px;
      }
      
      .stats {
        grid-template-columns: 1fr;
        gap: 16px;
      }
      
      .actions {
        grid-template-columns: 1fr;
        gap: 16px;
      }
      
      .action-card {
        padding: 20px;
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
  </style>
</head>
<body>
  <?php include('header.php'); ?>
  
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

  <div class="container">
    <div class="page-header">
      <img src="../images/au.png" alt="Phinma Araullo University" />
      <h1>Election Officer Dashboard</h1>
      <p>Manage and monitor the online voting system</p>
    </div>

    <!-- Statistics 
    <div class="stats">
      <div class="stat">
        <div class="stat-icon">
          <i class="fas fa-users"></i>
        </div>
        <div class="stat-value"><?= number_format($totalVoters) ?></div>
        <div class="stat-label">Total Voters</div>
      </div>
      
      <div class="stat">
        <div class="stat-icon">
          <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-value"><?= number_format($votedCount) ?></div>
        <div class="stat-label">Voted</div>
      </div>
      
      <div class="stat">
        <div class="stat-icon">
          <i class="fas fa-percentage"></i>
        </div>
        <div class="stat-value"><?= $turnoutPercent ?>%</div>
        <div class="stat-label">Turnout</div>
      </div>
      
      <div class="stat">
        <div class="stat-icon">
          <i class="fas fa-user-tie"></i>
        </div>
        <div class="stat-value"><?= number_format($candidateCount) ?></div>
        <div class="stat-label">Candidates</div>
      </div>
    </div>
-->
    <!-- Quick Actions 
    <div class="actions">
      <a href="candidates.php" class="action-card">
        <div class="action-icon">
          <i class="fas fa-user-tie"></i>
        </div>
        <div class="action-content">
          <h3>Candidates</h3>
          <p>Manage candidate information and profiles</p>
        </div>
      </a>
      
      <a href="voters.php" class="action-card">
        <div class="action-icon">
          <i class="fas fa-users"></i>
        </div>
        <div class="action-content">
          <h3>Voters</h3>
          <p>View and manage voter registrations</p>
        </div>
      </a>
      
      <a href="canvassing_report.php" class="action-card">
        <div class="action-icon">
          <i class="fas fa-chart-bar"></i>
        </div>
        <div class="action-content">
          <h3>Vote Count Report</h3>
          <p>View real-time voting results and statistics</p>
        </div>
      </a>
      
      <a href="history.php" class="action-card">
        <div class="action-icon">
          <i class="fas fa-history"></i>
        </div>
        <div class="action-content">
          <h3>History Log</h3>
          <p>View system activity and audit trail</p>
        </div>
      </a>
      
      <a href="complaint.php" class="action-card">
        <div class="action-icon">
          <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="action-content">
          <h3>Complaints</h3>
          <p>Review and manage voter complaints</p>
        </div>
      </a>
      
      <a href="profile.php" class="action-card">
        <div class="action-icon">
          <i class="fas fa-user"></i>
        </div>
        <div class="action-content">
          <h3>Profile</h3>
          <p>Update your account information</p>
        </div>
      </a>
    </div>
  </div>
-->
  <footer>
    &copy; 2025 Online Election Voting System - Phinma Araullo University
  </footer>
</body>
</html>
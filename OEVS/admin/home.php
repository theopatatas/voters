<?php
include('session.php');
include('dbcon.php');

// Check maintenance mode (admin can still access)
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
  <title>Admin Home - Online Voting System</title>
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
      font-weight: 500;
    }
    
    /* Quick Links */
    .section-title {
      font-size: 20px;
      font-weight: 700;
      color: var(--primary);
      margin: 0 0 20px;
      padding-bottom: 12px;
      border-bottom: 2px solid var(--border);
    }
    
    .links-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 16px;
      margin-bottom: 48px;
    }
    
    .link-card {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 20px;
      text-decoration: none;
      text-align: center;
      transition: all .2s;
    }
    
    .link-card:hover {
      border-color: var(--primary);
      box-shadow: 0 4px 12px rgba(0,47,108,0.1);
    }
    
    .link-icon {
      font-size: 24px;
      color: var(--primary);
      margin-bottom: 12px;
    }
    
    .link-title {
      font-size: 14px;
      font-weight: 600;
      color: var(--text);
    }
    
    /* Info Box */
    .info-box {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 24px;
      margin-bottom: 20px;
    }
    
    .info-box h3 {
      margin: 0 0 12px;
      font-size: 16px;
      color: var(--primary);
      font-weight: 700;
    }
     
    .info-box p {
      margin: 0;
      line-height: 1.6;
      color: var(--text);
      font-size: 14px;
    }
    
    footer {
      text-align: center;
      padding: 24px 0;
      color: var(--muted);
      font-size: 14px;
      border-top: 1px solid var(--border);
    }
    
    /* Responsive */
    @media (max-width: 768px) {
      .container {
        padding: 24px 16px;
      }
      .page-header h1 {
        font-size: 24px;
      }
      .stats {
        grid-template-columns: 1fr 1fr;
        gap: 12px;
      }
      .stat-value {
        font-size: 28px;
      }
      .links-grid {
        grid-template-columns: 1fr 1fr;
        gap: 12px;
      }
    }
    
    @media (max-width: 480px) {
      .stats {
        grid-template-columns: 1fr;
      }
      .links-grid {
        grid-template-columns: 1fr;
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
  <?php
    $activePage = 'home';
    include 'header.php';
  ?>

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

    <!-- Header -->
    <div class="page-header">

  <!--    <img src="images/au.png" alt="Araullo University"> 
      <h1>Admin Dashboard</h1>
      <p>Online Election Voting System</p> 
      <?php if ($maintenanceMode == '1'): ?>
        <div style="background: #fef3c7; border: 1px solid #fde68a; border-radius: 8px; padding: 12px; margin-top: 16px; display: inline-block;">
          <i class="fas fa-tools" style="color: #d97706; margin-right: 8px;"></i>
          <strong style="color: #92400e;">Maintenance Mode Active</strong>
        </div>
      <?php endif; ?>
    </div> -->

    <!-- Statistics 
    <div class="stats">
      <div class="stat">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-value"><?php echo number_format($totalVoters); ?></div>
        <div class="stat-label">Total Voters</div>
      </div>
      
      <div class="stat">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-value"><?php echo number_format($votedCount); ?></div>
        <div class="stat-label">Voted (<?php echo $turnoutPercent; ?>%)</div>
      </div>
      
      <div class="stat">
        <div class="stat-icon"><i class="fas fa-user-tie"></i></div>
        <div class="stat-value"><?php echo number_format($candidateCount); ?></div>
        <div class="stat-label">Candidates</div>
      </div>
    </div> -->

    <!-- Quick Links 
    <h2 class="section-title">Quick Links</h2>
    <div class="links-grid">
      <a href="candidates.php" class="link-card">
        <div class="link-icon"><i class="fas fa-user-tie"></i></div>
        <div class="link-title">Candidates</div>
      </a>
      
      
      <a href="dashboard.php" class="link-card">
        <div class="link-icon"><i class="fas fa-chart-line"></i></div>
        <div class="link-title">Analytics</div>
      </a>
      
      <a href="result.php" class="link-card">
        <div class="link-icon"><i class="fas fa-trophy"></i></div>
        <div class="link-title">Results</div>
      </a>
      
      <a href="history.php" class="link-card">
        <div class="link-icon"><i class="fas fa-clock-rotate-left"></i></div>
        <div class="link-title">History</div>
      </a>
      
      <a href="complaint.php" class="link-card">
        <div class="link-icon"><i class="fas fa-flag"></i></div>
        <div class="link-title">Complaints</div>
      </a>
      
      <a href="settings.php" class="link-card">
        <div class="link-icon"><i class="fas fa-cog"></i></div>
        <div class="link-title">Settings</div>
      </a>
    </div>  -->

    <!-- Vision & Mission 
    <h2 class="section-title">About</h2>
    
    <div class="info-box">
      <h3>Araullo University Vision</h3>
      <p>To be the leading University in Nueva Ecija and Central Luzon in development of globally competitive professionals.</p>
    </div>
    
    <div class="info-box">
      <h3>Phinma Education Mission</h3>
      <p>To make lives better through education.</p>
    </div>
    
    <div class="info-box">
      <h3>Araullo University Mission</h3>
      <p>Through education, to make the lives of those who need a good education the most, better.</p>
    </div> -->

    <footer>&copy; 2025 Online Election Voting System</footer>
  </div>
</body>
</html>

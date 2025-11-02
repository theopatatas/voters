<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>System Maintenance - Online Voting System</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --primary: #002f6c;
      --bg: #f4f6f8;
      --white: #fff;
      --text: #374151;
      --muted: #6b7280;
    }
    
    * { box-sizing: border-box; }
    body {
      font-family: 'Inter', sans-serif;
      background: var(--bg);
      margin: 0;
      color: var(--text);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    
    .container {
      max-width: 500px;
      margin: 0 auto;
      padding: 40px 20px;
      text-align: center;
    }
    
    .maintenance-card {
      background: var(--white);
      border-radius: 16px;
      padding: 48px 32px;
      box-shadow: 0 10px 40px rgba(0,0,0,0.1);
    }
    
    .maintenance-icon {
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
    
    .maintenance-title {
      font-size: 28px;
      font-weight: 700;
      color: var(--primary);
      margin-bottom: 16px;
    }
    
    .maintenance-message {
      font-size: 16px;
      color: var(--muted);
      line-height: 1.6;
      margin-bottom: 32px;
    }
    
    .status-info {
      background: #fef3c7;
      border: 1px solid #fde68a;
      border-radius: 8px;
      padding: 16px;
      margin-bottom: 24px;
    }
    
    .status-info i {
      color: #d97706;
      margin-right: 8px;
    }
    
    .back-link {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      color: var(--primary);
      text-decoration: none;
      font-weight: 600;
      padding: 12px 24px;
      border: 2px solid var(--primary);
      border-radius: 8px;
      transition: all 0.3s;
    }
    
    .back-link:hover {
      background: var(--primary);
      color: white;
    }
    
    .footer {
      margin-top: 32px;
      font-size: 14px;
      color: var(--muted);
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="maintenance-card">
      <div class="maintenance-icon">
        <i class="fas fa-tools"></i>
      </div>
      
      <h1 class="maintenance-title">System Under Maintenance</h1>
      
      <div class="maintenance-message">
        <?php
        include('dbcon.php');
        try {
            $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'maintenance_message'");
            $row = $stmt->fetch();
            $message = $row['setting_value'] ?? 'System is under maintenance. Please try again later.';
        } catch (PDOException $e) {
            $message = 'System is under maintenance. Please try again later.';
        }
        echo htmlspecialchars($message);
        ?>
      </div>
      
      <div class="status-info">
        <i class="fas fa-info-circle"></i>
        We're working to improve your experience. Please check back soon.
      </div>
      
      <a href="index.php" class="back-link">
        <i class="fas fa-arrow-left"></i>
        Back to Login
      </a>
      
      <div class="footer">
        &copy; 2025 Online Election Voting System
      </div>
    </div>
  </div>
</body>
</html>

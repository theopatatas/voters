<?php
include('session.php');
include('dbcon.php');

// Handle reset voting
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_voting'])) {
    if ($_POST['confirm_reset'] === 'RESET') {
        mysqli_begin_transaction($conn);
        try {
            // Clear all votes
            mysqli_query($conn, "DELETE FROM votes");
            mysqli_query($conn, "DELETE FROM voter_ballots");
            
            // Reset vote counts in candidates
            mysqli_query($conn, "UPDATE candidate SET VoteCount = 0");
            
            // Reset voter statuses
            mysqli_query($conn, "UPDATE voters SET Status = 'Unvoted', DateVoted = NULL, TimeVoted = NULL");
            
            // Clear any active ballot sessions (if table exists)
            $sessionsCheck = mysqli_query($conn, "SHOW TABLES LIKE 'sessions'");
            if (mysqli_num_rows($sessionsCheck) > 0) {
                mysqli_query($conn, "DELETE FROM sessions WHERE session_data LIKE '%ballot_started%'");
            }
            
            mysqli_commit($conn);
            $success = "All voting data has been successfully reset!";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Error resetting votes: " . $e->getMessage();
        }
    } else {
        $error = "Confirmation failed. Please type 'RESET' exactly to confirm.";
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['reset_voting'])) {
    $votingEnabled = isset($_POST['voting_enabled']) ? 1 : 0;
    $maintenanceMode = isset($_POST['maintenance_mode']) ? 1 : 0;
    $maintenanceMessage = mysqli_real_escape_string($conn, $_POST['maintenance_message'] ?? '');
    
    // Update or insert settings
    $sql = "INSERT INTO system_settings (setting_key, setting_value) VALUES 
            ('voting_enabled', '$votingEnabled'),
            ('maintenance_mode', '$maintenanceMode'),
            ('maintenance_message', '$maintenanceMessage')
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
    
    if (mysqli_query($conn, $sql)) {
        $success = "Settings updated successfully!";
    } else {
        $error = "Error updating settings: " . mysqli_error($conn);
    }
}

// Get current settings
$settings = [];
$result = mysqli_query($conn, "SELECT setting_key, setting_value FROM system_settings");
while ($row = mysqli_fetch_assoc($result)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$votingEnabled = $settings['voting_enabled'] ?? '1';
$maintenanceMode = $settings['maintenance_mode'] ?? '0';
$maintenanceMessage = $settings['maintenance_message'] ?? 'System is under maintenance. Please try again later.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>System Settings - Admin</title>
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
      --success: #10b981;
      --warning: #f59e0b;
      --danger: #ef4444;
    }
    
    * { box-sizing: border-box; }
    body {
      font-family: 'Inter', sans-serif;
      background: var(--bg);
      margin: 0;
      color: var(--text);
    }
    
    .container {
      max-width: 800px;
      margin: 0 auto;
      padding: 40px 20px;
    }
    
    .page-header {
      text-align: center;
      margin-bottom: 40px;
    }
    
    .page-header h1 {
      margin: 0 0 8px;
      font-size: 28px;
      font-weight: 700;
      color: var(--primary);
    }
    
    .page-header p {
      margin: 0;
      font-size: 16px;
      color: var(--muted);
    }
    
    .settings-card {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 32px;
      margin-bottom: 24px;
    }
    
    .setting-group {
      margin-bottom: 32px;
    }
    
    .setting-group:last-child {
      margin-bottom: 0;
    }
    
    .setting-title {
      font-size: 18px;
      font-weight: 700;
      color: var(--primary);
      margin-bottom: 16px;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .setting-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 16px 0;
      border-bottom: 1px solid #f0f4f8;
    }
    
    .setting-item:last-child {
      border-bottom: none;
    }
    
    .setting-info {
      flex: 1;
    }
    
    .setting-label {
      font-size: 16px;
      font-weight: 600;
      color: var(--text);
      margin-bottom: 4px;
    }
    
    .setting-desc {
      font-size: 14px;
      color: var(--muted);
    }
    
    .toggle-switch {
      position: relative;
      width: 60px;
      height: 32px;
      background: #e5e7eb;
      border-radius: 16px;
      cursor: pointer;
      transition: background 0.3s;
    }
    
    .toggle-switch.active {
      background: var(--success);
    }
    
    .toggle-switch::after {
      content: '';
      position: absolute;
      top: 4px;
      left: 4px;
      width: 24px;
      height: 24px;
      background: white;
      border-radius: 50%;
      transition: transform 0.3s;
    }
    
    .toggle-switch.active::after {
      transform: translateX(28px);
    }
    
    .toggle-input {
      display: none;
    }
    
    .text-input {
      width: 100%;
      padding: 12px 16px;
      border: 1px solid var(--border);
      border-radius: 8px;
      font-size: 14px;
      font-family: inherit;
      margin-top: 8px;
    }
    
    .text-input:focus {
      outline: none;
      border-color: var(--primary);
    }
    
    .status-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    
    .status-badge.enabled {
      background: #d1fae5;
      color: #065f46;
    }
    
    .status-badge.disabled {
      background: #fee2e2;
      color: #991b1b;
    }
    
    .status-badge.maintenance {
      background: #fef3c7;
      color: #92400e;
    }
    
    .btn {
      background: var(--primary);
      color: white;
      border: none;
      padding: 12px 24px;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s;
    }
    
    .btn:hover {
      background: #001f4a;
      transform: translateY(-1px);
    }
    
    .alert {
      padding: 16px;
      border-radius: 8px;
      margin-bottom: 24px;
      font-weight: 500;
    }
    
    .alert-success {
      background: #d1fae5;
      color: #065f46;
      border: 1px solid #a7f3d0;
    }
    
    .alert-error {
      background: #fee2e2;
      color: #991b1b;
      border: 1px solid #fca5a5;
    }
    
    .back-link {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      color: var(--primary);
      text-decoration: none;
      font-weight: 600;
      margin-bottom: 24px;
    }
    
    .back-link:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <?php
    $activePage = 'settings';
    include 'header.php';
  ?>

  <div class="container">
    <a href="home.php" class="back-link">
      <i class="fas fa-arrow-left"></i>
      Back to Dashboard
    </a>

    <div class="page-header">
      <h1><i class="fas fa-cog"></i> System Settings</h1>
      <p>Control voting and maintenance mode</p>
    </div>

    <?php if (isset($success)): ?>
      <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <?php echo $success; ?>
      </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
      <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo $error; ?>
      </div>
    <?php endif; ?>

    <form method="POST">
      <div class="settings-card">
        <div class="setting-group">
          <div class="setting-title">
            <i class="fas fa-vote-yea"></i>
            Voting Control
          </div>
          
          <div class="setting-item">
            <div class="setting-info">
              <div class="setting-label">Enable Voting</div>
              <div class="setting-desc">Allow students to cast their votes</div>
            </div>
            <label class="toggle-switch <?php echo $votingEnabled ? 'active' : ''; ?>">
              <input type="checkbox" name="voting_enabled" class="toggle-input" <?php echo $votingEnabled ? 'checked' : ''; ?>>
            </label>
          </div>
        </div>

        <div class="setting-group">
          <div class="setting-title">
            <i class="fas fa-tools"></i>
            Maintenance Mode
          </div>
          
          <div class="setting-item">
            <div class="setting-info">
              <div class="setting-label">Maintenance Mode</div>
              <div class="setting-desc">Show maintenance page to all users</div>
            </div>
            <label class="toggle-switch <?php echo $maintenanceMode ? 'active' : ''; ?>">
              <input type="checkbox" name="maintenance_mode" class="toggle-input" <?php echo $maintenanceMode ? 'checked' : ''; ?>>
            </label>
          </div>
          
          <div class="setting-item">
            <div class="setting-info">
              <div class="setting-label">Maintenance Message</div>
              <div class="setting-desc">Message shown to users during maintenance</div>
            </div>
            <div style="flex: 1; margin-left: 20px;">
              <textarea name="maintenance_message" class="text-input" rows="3" placeholder="Enter maintenance message..."><?php echo htmlspecialchars($maintenanceMessage); ?></textarea>
            </div>
          </div>
        </div>

        <div style="text-align: center; margin-top: 32px;">
          <button type="submit" class="btn">
            <i class="fas fa-save"></i>
            Save Settings
          </button>
        </div>
      </div>
    </form>

    <!-- Current Status -->
    <div class="settings-card">
      <div class="setting-title">
        <i class="fas fa-info-circle"></i>
        Current Status
      </div>
      
      <div class="setting-item">
        <div class="setting-info">
          <div class="setting-label">Voting Status</div>
          <div class="setting-desc">Current voting state</div>
        </div>
        <span class="status-badge <?php echo $votingEnabled ? 'enabled' : 'disabled'; ?>">
          <i class="fas fa-<?php echo $votingEnabled ? 'check' : 'times'; ?>"></i>
          <?php echo $votingEnabled ? 'Enabled' : 'Disabled'; ?>
        </span>
      </div>
      
      <div class="setting-item">
        <div class="setting-info">
          <div class="setting-label">System Status</div>
          <div class="setting-desc">Current system mode</div>
        </div>
        <span class="status-badge <?php echo $maintenanceMode ? 'maintenance' : 'enabled'; ?>">
          <i class="fas fa-<?php echo $maintenanceMode ? 'tools' : 'check-circle'; ?>"></i>
          <?php echo $maintenanceMode ? 'Maintenance' : 'Normal'; ?>
        </span>
      </div>
    </div>

    <!-- Danger Zone: Reset Voting -->
    <div class="settings-card" style="border: 2px solid #ef4444; background: #fef2f2;">
      <div class="setting-title" style="color: #dc2626;">
        <i class="fas fa-exclamation-triangle"></i>
        Danger Zone
      </div>
      
      <div style="background: white; border: 1px solid #fca5a5; border-radius: 8px; padding: 20px; margin-top: 16px;">
        <h3 style="margin: 0 0 12px; font-size: 18px; color: #dc2626; font-weight: 700;">
          <i class="fas fa-undo"></i> Reset All Voting Data
        </h3>
        <p style="margin: 0 0 16px; color: #991b1b; font-size: 14px; line-height: 1.6;">
          <strong>⚠️ Warning:</strong> This action will permanently delete all votes, reset voter statuses, and clear ballot records. This cannot be undone!
        </p>
        
        <ul style="margin: 0 0 16px; padding-left: 20px; color: #991b1b; font-size: 14px;">
          <li>All votes will be deleted</li>
          <li>All voter ballots will be cleared</li>
          <li>All voters will be reset to "Unvoted" status</li>
          <li>Vote counts will be reset to 0</li>
        </ul>
        
        <button type="button" onclick="showResetModal()" class="btn" style="background: #dc2626; color: white; border: none;">
          <i class="fas fa-trash-alt"></i>
          Reset All Voting Data
        </button>
      </div>
    </div>
  </div>

  <!-- Reset Confirmation Modal -->
  <div id="resetModal" class="modal-overlay" style="display: none;">
    <div class="modal-content">
      <div class="modal-header">
        <i class="fas fa-exclamation-triangle" style="color: #dc2626; font-size: 48px; margin-bottom: 16px;"></i>
        <h2 style="margin: 0 0 8px; color: #dc2626; font-size: 24px; font-weight: 700;">Confirm Reset</h2>
        <p style="margin: 0; color: #666; font-size: 14px;">This action cannot be undone!</p>
      </div>
      
      <form method="POST" id="resetForm">
        <input type="hidden" name="reset_voting" value="1">
        
        <div style="margin: 24px 0;">
          <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">
            Type <strong style="color: #dc2626;">RESET</strong> to confirm:
          </label>
          <input type="text" name="confirm_reset" id="confirmInput" 
                 style="width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px; font-family: monospace;"
                 placeholder="Type RESET here"
                 autocomplete="off"
                 required>
        </div>
        
        <div style="display: flex; gap: 12px; justify-content: flex-end;">
          <button type="button" onclick="closeResetModal()" class="btn" style="background: #6b7280; color: white; border: none;">
            <i class="fas fa-times"></i> Cancel
          </button>
          <button type="submit" id="confirmBtn" class="btn" style="background: #dc2626; color: white; border: none;" disabled>
            <i class="fas fa-check"></i> Confirm Reset
          </button>
        </div>
      </form>
    </div>
  </div>

  <style>
    .modal-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.7);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 10000;
      animation: fadeIn 0.3s ease;
    }
    
    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }
    
    .modal-content {
      background: white;
      border-radius: 16px;
      padding: 32px;
      max-width: 500px;
      width: 90%;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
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
    
    .modal-header {
      text-align: center;
      margin-bottom: 24px;
    }
  </style>

  <script>
    // Toggle switch functionality
    document.querySelectorAll('.toggle-input').forEach(input => {
      input.addEventListener('change', function() {
        const toggle = this.parentElement;
        if (this.checked) {
          toggle.classList.add('active');
        } else {
          toggle.classList.remove('active');
        }
      });
    });

    // Reset modal functions
    function showResetModal() {
      document.getElementById('resetModal').style.display = 'flex';
      document.body.style.overflow = 'hidden';
      document.getElementById('confirmInput').value = '';
      document.getElementById('confirmBtn').disabled = true;
    }

    function closeResetModal() {
      document.getElementById('resetModal').style.display = 'none';
      document.body.style.overflow = 'auto';
      document.getElementById('confirmInput').value = '';
    }

    // Enable confirm button only when "RESET" is typed
    document.getElementById('confirmInput')?.addEventListener('input', function() {
      const confirmBtn = document.getElementById('confirmBtn');
      if (this.value === 'RESET') {
        confirmBtn.disabled = false;
        confirmBtn.style.opacity = '1';
      } else {
        confirmBtn.disabled = true;
        confirmBtn.style.opacity = '0.5';
      }
    });

    // Close modal on escape key
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closeResetModal();
      }
    });

    // Close modal on overlay click
    document.getElementById('resetModal')?.addEventListener('click', function(e) {
      if (e.target === this) {
        closeResetModal();
      }
    });
  </script>
</body>
</html>

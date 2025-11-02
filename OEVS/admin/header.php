<?php
$active = isset($activePage) ? strtolower($activePage) : '';
?>
<style>
  :root {
    --primary-color: #002f6c;
    --accent-color: #0056b3;
    --white: #fff;
    --shadow: 0 4px 12px rgba(0,0,0,.1);
    --transition: all .3s ease;
    --font: 'Inter', sans-serif;
  }

  header {
    background: var(--white);
    box-shadow: var(--shadow);
    padding: 10px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    position: sticky;
    top: 0;
    z-index: 1000;
  }

  header, nav, .nav-item {
    overflow: visible !important;
    z-index: 9999 !important;
  }

  .logo-section { display: flex; align-items: center; gap: 10px; }
  .logo-section img { height: 40px; }
  .logo-section .title { font-weight: 700; font-size: 18px; color: var(--primary-color); line-height: 1.2; }

  nav { display: flex; align-items: center; gap: 25px; }
  .nav-item { position: relative; }

  .nav-item > a {
    text-decoration: none;
    color: var(--primary-color);
    font-weight: 600;
    padding: 8px 12px;
    border-radius: 6px;
    display: inline-block;
    transition: var(--transition);
  }

  .nav-item > a.active {
    background: transparent;
    color: var(--primary-color);
    box-shadow: none;
  }

  .nav-item > a:hover,
  .nav-item > a.active:hover {
    background: var(--primary-color);
    color: #fff;
  }

  .dropdown {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    background: var(--white);
    box-shadow: var(--shadow);
    border-radius: 6px;
    min-width: 200px;
    padding: 8px 0;
    z-index: 9999;
  }

  .dropdown a {
    display: block;
    padding: 10px 15px;
    text-decoration: none;
    color: var(--primary-color);
    font-weight: 500;
    transition: var(--transition);
    white-space: nowrap;
  }

  .dropdown a:hover { background: var(--accent-color); color: #fff; }
  .nav-item:hover > .dropdown { display: block; }

  /* ✅ FIXED: show submenu below instead of to the right */
  .submenu {
    display: none;
    position: absolute;
    top: 100%; /* now appears below */
    left: 0; /* aligns under Admin Actions */
    background: var(--white);
    box-shadow: var(--shadow);
    border-radius: 6px;
    min-width: 220px;
    padding: 8px 0;
    z-index: 9999;
  }

  .submenu a { padding: 10px 20px; }

  .has-submenu { position: relative; }
  .has-submenu > a { display: flex; justify-content: space-between; align-items: center; }
  .has-submenu > a i.fa-chevron-right { font-size: 12px; margin-left: 8px; transform: rotate(90deg); } /* arrow down */
  .has-submenu:hover > .submenu { display: block; }

  @media (max-width: 768px) {
    header { flex-direction: column; align-items: flex-start; }
    nav { flex-direction: column; width: 100%; gap: 0; }
    .nav-item { width: 100%; }
    .nav-item > a { width: 100%; box-sizing: border-box; }
    .dropdown, .submenu { position: relative; left: 0; box-shadow: none; }
  }

  html, body {
    overflow-x: hidden;
  }
</style>

<header>
  <div class="logo-section">
    <img src="images/au.png" alt="Logo">
    <div class="title">
      ONLINE ELECTION VOTING SYSTEM<br>
      <small>Phinma Araullo University</small>
    </div>
  </div>

  <nav>
    <div class="nav-item">
      <a href="home.php" class="<?php echo $active==='home'?'active':''; ?>">
        <i class="fas fa-home"></i> Home
      </a>
    </div>

    <div class="nav-item">
      <a href="#"><i class="fas fa-list-ul"></i> Menu</a>
      <div class="dropdown">
        <a href="candidates.php" class="<?php echo $active==='candidates'?'active':''; ?>">Candidates</a>
        <a href="voters.php" class="<?php echo $active==='voters'?'active':''; ?>">Voters</a>

        <div class="has-submenu">
          <a href="#">Admin Actions <i class="fa fa-chevron-right"></i></a>
          <div class="submenu">
            <a href="result.php"><i class="fa fa-table"></i> Election Result</a>
            <a href="winningresult.php"><i class="fa fa-trophy"></i> Final Result</a>
            <a href="canvassing_report.php"><i class="fa fa-table"></i> Vote Count Report</a>
            <a href="voter_verification.php"><i class="fa fa-id-badge"></i> Voter Verification</a>
            <a href="backupnreset.php"><i class="fa fa-database"></i> Backup and Reset</a>
            <a href="history.php"><i class="fa fa-clock-rotate-left"></i> History</a>
            <a href="dashboard.php"><i class="fa fa-chart-bar"></i> Analytics</a>
            <a href="settings.php" class="<?php echo $active==='settings'?'active':''; ?>"><i class="fa fa-cog"></i> Settings</a>
          </div>
        </div>
      </div>
    </div>

    <div class="nav-item">
      <a href="#"><i class="fas fa-user-circle"></i> Profile</a>
      <div class="dropdown">
        <a href="profile.php">View Profile</a>
      </div>
    </div>

    <div class="nav-item">
      <a href="logout.php" style="color:red;">
        <i class="fas fa-sign-out-alt"></i> Logout
      </a>
    </div>
  </nav>
</header>

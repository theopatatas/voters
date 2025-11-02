<?php
// election_officer/header.php (styled like admin header)
?>

<!-- ===== Header Assets ===== -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

<style>
  :root {
    --primary-color: #002f6c;
    --accent-color: #0056b3;
    --white: #fff;
    --shadow: 0 4px 12px rgba(0,0,0,.1);
    --transition: all .3s ease;
    --font: 'Inter', sans-serif;
  }

  header.site-header {
    background: var(--white);
    box-shadow: var(--shadow);
    padding: 10px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    font-family: var(--font);
  }

  header, nav, .nav-item {
    overflow: visible !important;
    z-index: 9999 !important;
  }

  .logo-section { display: flex; align-items: center; gap: 10px; }
  .logo-section img { height: 40px; }
  .logo-section .title { font-weight: 700; font-size: 18px; color: var(--primary-color); line-height: 1.2; }
  .logo-section .title small { font-weight: 600; font-size: 13px; color: var(--accent-color); }

  nav.main-nav { display: flex; align-items: center; gap: 25px; }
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

  .nav-item > a:hover {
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

  /* ✅ Submenu dropdown under Admin Actions */
  .submenu {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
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
  .has-submenu > a i.fa-chevron-right {
    font-size: 12px;
    margin-left: 8px;
    transform: rotate(90deg);
  }
  .has-submenu:hover > .submenu { display: block; }

  /* ===== Responsive ===== */
  .menu-toggle {
    display: none;
    background: transparent;
    border: none;
    cursor: pointer;
    padding: 8px;
    color: var(--primary-color);
    font-size: 22px;
    margin-left: auto;
  }

  @media (max-width: 768px) {
    header.site-header { flex-direction: column; align-items: flex-start; }
    .menu-toggle { display: block; align-self: flex-end; }
    nav.main-nav {
      flex-direction: column;
      width: 100%;
      gap: 0;
      display: none;
    }
    nav.main-nav.show { display: flex; }
    .nav-item { width: 100%; }
    .nav-item > a { width: 100%; box-sizing: border-box; }
    .dropdown, .submenu {
      position: relative;
      box-shadow: none;
      padding-left: 10px;
    }
  }
</style>

<header class="site-header">
  <div class="logo-section">
    <img src="images/au.png" alt="Logo">
    <div class="title">
      ONLINE ELECTION VOTING SYSTEM<br>
      <small>Phinma Araullo University</small>
    </div>
  </div>

  <button class="menu-toggle" id="menuToggle">
    <i class="fas fa-bars"></i>
  </button>

  <nav class="main-nav" id="mainNav">
    <div class="nav-item">
      <a href="home.php"><i class="fas fa-home"></i> Home</a>
    </div>

    <div class="nav-item">
      <a href="#"><i class="fas fa-list-ul"></i> Menu</a>
      <div class="dropdown">
        <a href="voters.php">Voters</a>
        <div class="has-submenu">
          <a href="#">Admin Actions <i class="fa fa-chevron-right"></i></a>
          <div class="submenu">
            <a href="canvassing_report.php"><i class="fa fa-table"></i> Vote Count Report</a>
            <a href="voter_verification.php"><i class="fa fa-id-badge"></i> Voter Verification</a>
            <a href="result.php"><i class="fa fa-table"></i> Election Result</a>
            <a href="dashboard.php"><i class="fa fa-chart-bar"></i> Analytics</a>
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

<script>
  // Mobile menu toggle
  const toggleBtn = document.getElementById('menuToggle');
  const navMenu = document.getElementById('mainNav');
  toggleBtn.addEventListener('click', () => {
    navMenu.classList.toggle('show');
    const icon = toggleBtn.querySelector('i');
    icon.classList.toggle('fa-bars');
    icon.classList.toggle('fa-xmark');
  });
</script>

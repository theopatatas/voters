<?php
// header.php
// Expects: $campusFilter, $showAll (bool), $hasVoted (bool)
$campusFilter = $campusFilter ?? null;
$showAll      = isset($showAll) ? (bool)$showAll : false;
$hasVoted     = isset($hasVoted) ? (bool)$hasVoted : false;
?>
<!-- Accent bar + sticky header + breathing gap -->
<style>
  :root{
    --brand:#1c3770; --accent:#3b2a97; --line:#e7edf6;
  }
  .accent{height:4px;background:linear-gradient(90deg,var(--accent),var(--brand));}
  header.headerbar{
    background:#fff;border-bottom:1px solid var(--line);position:sticky;top:0;z-index:20;
    padding-top:env(safe-area-inset-top, 0px);
    box-shadow:0 2px 10px rgba(12,27,64,.06);
  }
  @supports(padding: max(0px)){
    header.headerbar{ padding-top:max(8px, env(safe-area-inset-top)); }
  }
  .header-shell{max-width:none;margin:0;padding:0}
  .header-inner{
    display:flex;align-items:center;justify-content:space-between;
    padding:8px 12px 10px 12px; gap:10px;
    padding-left:calc(12px + env(safe-area-inset-left, 0px));
    padding-right:calc(12px + env(safe-area-inset-right, 0px));
  }
  .header-left{display:flex;align-items:center;gap:10px;min-width:0}
  .header-logo{height:32px;width:auto}
  .titles{min-width:0}
  .titles .t1{
    font-weight:800;font-size:18px;line-height:1.05;letter-spacing:.2px;color:var(--brand);text-transform:uppercase;
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:60vw
  }
  .titles .t2{
    margin-top:1px;font-weight:700;font-size:12.5px;color:var(--brand);opacity:.9;
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:60vw
  }
  .header-actions{
    display:flex;gap:8px;align-items:center;flex-wrap:nowrap;
    overflow-x:auto; -webkit-overflow-scrolling:touch; scrollbar-width:none;
    max-width:50vw;
  }
  .header-actions::-webkit-scrollbar{display:none}
  .btn{
    border-radius:8px;
    border:1px solid var(--line);
    background:#fff;
    display:inline-flex;
    align-items:center;
    gap:6px;
    font-weight:600;
    flex:0 0 auto;
    transition:all .2s ease;
  }
  .btn:hover{
    background:#f9fafb;
    transform:translateY(-1px);
    box-shadow:0 2px 8px rgba(0,0,0,0.08);
  }
  .btn i{font-size:12px}
  .btn span{font-size:12.5px}
  .btn.btn-sm{padding:6px 10px}
  .btn.primary{background:#1c3770;border-color:#1c3770;color:#fff}
  .btn.primary:hover{background:#0f2653;box-shadow:0 2px 8px rgba(28,55,112,0.3);}
  .btn[aria-disabled="true"]{opacity:.55;cursor:not-allowed;pointer-events:none;}
  .page-top-gap{height:14px}
  
  /* Mobile menu toggle */
  .menu-toggle{
    display:none;
    background:transparent;
    border:none;
    cursor:pointer;
    padding:8px;
    color:var(--brand);
    font-size:20px;
  }
  .header-actions.collapsed{
    display:none;
  }

  /* Tablet: optimize spacing */
  @media (max-width: 1024px){
    .header-inner{padding:8px 16px 10px;}
    .titles .t1{font-size:16px;max-width:70vw}
    .titles .t2{font-size:11.5px;max-width:70vw}
    .header-logo{height:28px;}
    .btn.btn-sm{padding:6px 10px;}
    .btn span{font-size:12px;}
  }

  /* Mobile: stack header cleanly */
  @media (max-width: 768px){
    .header-inner{
      flex-wrap:wrap;
      gap:10px;
      padding:10px 12px;
    }
    .header-left{
      width:100%;
      justify-content:space-between;
    }
    .header-logo{
      height:32px;
    }
    .titles{
      flex:1;
    }
    .titles .t1{
      font-size:15px;
      max-width:calc(100vw - 140px);
    }
    .titles .t2{
      font-size:11px;
    }
    .menu-toggle{
      display:flex;
      align-items:center;
      justify-content:center;
      width:40px;
      height:40px;
    }
    .header-actions{
      order:2;
      width:100%;
      max-width:100%;
      justify-content:center;
      gap:6px;
      flex-wrap:wrap;
      animation:slideDown .3s ease;
    }
    .header-actions.collapsed{
      display:none;
    }
    @keyframes slideDown {
      from { opacity:0; transform:translateY(-10px); }
      to { opacity:1; transform:translateY(0); }
    }
    .btn.btn-sm{
      padding:10px 14px;
      flex:1 1 auto;
      min-width:120px;
      justify-content:center;
    }
    .btn span{
      display:inline;
      font-size:13px;
    }
    .btn i{
      font-size:14px;
    }
  }

  /* Small Mobile: compact everything */
  @media (max-width: 480px){
    .header-inner{
      padding:8px 10px;
      gap:8px;
    }
    .header-logo{
      height:28px;
    }
    .titles .t1{
      font-size:13px;
      max-width:calc(100vw - 80px);
    }
    .titles .t2{
      display:none;
    }
    .header-actions{
      gap:4px;
    }
    .btn.btn-sm{
      padding:8px 10px;
      font-size:12px;
    }
    .btn span{
      font-size:11px;
    }
    .btn i{
      font-size:12px;
    }
  }
  
  /* Touch-friendly tap targets */
  @media (pointer: coarse) {
    .btn{
      min-height:44px;
      min-width:44px;
    }
  }
</style>

<div class="accent" aria-hidden="true"></div>

<header class="headerbar" role="banner">
  <div class="header-shell">
    <div class="header-inner">
      <div class="header-left">
        <img class="header-logo" src="pic/au.png" alt="AU logo" loading="lazy" decoding="async">
        <div class="titles">
          <div class="t1">ONLINE ELECTION VOTING SYSTEM</div>
          <div class="t2">Phinma Araullo University</div>
        </div>
        <button class="menu-toggle" id="menuToggle" aria-label="Toggle menu" aria-expanded="false">
          <i class="fas fa-bars"></i>
        </button>
      </div>

      <nav class="header-actions" id="headerActions" aria-label="Header actions">
        <!-- Home button -->
        <a class="btn btn-sm" href="home.php" title="Go to Home">
          <i class="fa-solid fa-house"></i>
          <span>Home</span>
        </a>

        <?php if ($showAll): ?>
          <a class="btn btn-sm" href="home.php" title="Show my campus only">
            <i class="fa-solid fa-filter"></i><span>My Campus (<?= htmlspecialchars($campusFilter ?: '—', ENT_QUOTES, 'UTF-8') ?>)</span>
          </a>
        <?php else: ?>
          <!-- <a class="btn btn-sm" href="home.php?all=1" title="Show all campuses">
            <i class="fa-solid fa-list-ul"></i><span>All Campuses</span>
          </a> -->
        <?php endif; ?>

        <!-- Profile button -->
        <a class="btn btn-sm" href="profile.php" title="View Profile">
          <i class="fa-solid fa-user"></i>
          <span>Profile</span>
        </a>

        <!-- Candidates button -->
        <a class="btn btn-sm" href="candidates.php" title="View Candidates">
          <i class="fa-solid fa-users"></i>
          <span>Candidates</span>
        </a>

        <!-- Start Voting button -->
        <a class="btn btn-sm primary"
           href="<?= $hasVoted ? '#' : 'start_voting.php' ?>"
           <?= $hasVoted ? 'aria-disabled="true" tabindex="-1"' : '' ?>
           onclick="return startVoting(event)">
          <i class="fa-solid fa-check-to-slot"></i>
          <span><?= $hasVoted ? 'Already Voted' : 'Start Voting' ?></span>
        </a>

        <a class="btn btn-sm" href="logout.php" title="Logout">
          <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
        </a>
      </nav>
    </div>
  </div>
</header>

<div class="page-top-gap" aria-hidden="true"></div>

<script>
  // Flags for header actions
  const OEVS = {
    hasVoted: <?= $hasVoted ? 'true' : 'false' ?>,
    showAll:  <?= $showAll  ? 'true' : 'false' ?>,
    campus:   <?= json_encode($campusFilter ?? '') ?>
  };

  function startVoting(e){
    if (OEVS.hasVoted){
      e.preventDefault();
      alert("You've already voted. The ballot is locked.");
      return false;
    }
    // Direct redirect to disclaimer page - no modal needed
    let url = "start_voting.php";
    if (!OEVS.showAll && OEVS.campus){
      const q = new URLSearchParams({ campus: OEVS.campus });
      url += "?" + q.toString();
    }
    window.location.href = url;
    e.preventDefault();
    return false;
  }

  // Mobile menu toggle
  (function(){
    const menuToggle = document.getElementById('menuToggle');
    const headerActions = document.getElementById('headerActions');
    
    if (menuToggle && headerActions) {
      // Initialize mobile menu as collapsed on small screens
      if (window.innerWidth <= 768) {
        headerActions.classList.add('collapsed');
      }
      
      menuToggle.addEventListener('click', function(e) {
        e.stopPropagation();
        const isCollapsed = headerActions.classList.contains('collapsed');
        const icon = this.querySelector('i');
        
        if (isCollapsed) {
          headerActions.classList.remove('collapsed');
          icon.classList.remove('fa-bars');
          icon.classList.add('fa-xmark');
          this.setAttribute('aria-expanded', 'true');
        } else {
          headerActions.classList.add('collapsed');
          icon.classList.remove('fa-xmark');
          icon.classList.add('fa-bars');
          this.setAttribute('aria-expanded', 'false');
        }
      });
      
      // Close menu when clicking outside
      document.addEventListener('click', function(e) {
        if (!e.target.closest('.header-inner') && !headerActions.classList.contains('collapsed')) {
          if (window.innerWidth <= 768) {
            headerActions.classList.add('collapsed');
            menuToggle.querySelector('i').classList.remove('fa-xmark');
            menuToggle.querySelector('i').classList.add('fa-bars');
            menuToggle.setAttribute('aria-expanded', 'false');
          }
        }
      });
      
      // Ensure menu is visible on desktop resize
      window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
          headerActions.classList.remove('collapsed');
          menuToggle.querySelector('i').classList.remove('fa-xmark');
          menuToggle.querySelector('i').classList.add('fa-bars');
          menuToggle.setAttribute('aria-expanded', 'false');
        }
      });
    }
  })();
</script>


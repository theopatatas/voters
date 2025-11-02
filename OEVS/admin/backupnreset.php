<?php
include('session.php');
include('dbcon.php');

// Collect backup files
$backupDir = __DIR__ . DIRECTORY_SEPARATOR . 'backup';
$files = is_dir($backupDir) ? glob($backupDir . DIRECTORY_SEPARATOR . '*.sql') : [];
function h($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Backup & Restore - Online Voting System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    :root{
      --primary:#002f6c;
      --accent:#0056b3;
      --bg:#f4f6f8;
      --white:#fff;
      --shadow:0 5px 15px rgba(0,0,0,.10);
      --muted:#6b7280;
    }
    *{box-sizing:border-box}
    body{margin:0;font-family:Inter,system-ui,Segoe UI,Roboto,Arial;background:var(--bg);color:#0b1324}

    .content{max-width:1000px;margin:24px auto;padding:0 16px}
    .section{background:var(--white);box-shadow:var(--shadow);border-radius:12px;padding:22px;margin-bottom:18px}
    .section h3{margin:0 0 14px}
    .lead{color:#111;font-weight:700;text-align:center;margin:6px 0 18px}
    .muted{color:var(--muted);font-size:13px}

    input[type="text"], select{
      width:100%;padding:10px 12px;border:1px solid #d0d7de;border-radius:8px;font-size:14px;outline:none
    }
    .btn{
      display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:8px;border:0;cursor:pointer;
      font-weight:700;text-decoration:none
    }
    .btn-primary{background:var(--primary);color:#fff}
    .btn-primary:hover{filter:brightness(.95)}
    .btn-warning{background:#f59e0b;color:#fff}
    .btn-warning:hover{filter:brightness(.95)}

    .file-list{margin-top:8px;border:1px solid #e5e7eb;border-radius:10px;padding:10px;background:#fafafa}
    .file-item{padding:8px 10px;border-bottom:1px dashed #e5e7eb;font-size:14px;display:flex;justify-content:space-between;gap:10px}
    .file-item:last-child{border-bottom:0}

    footer{color:#666;text-align:center;padding:20px 0}
  </style>
</head>
<body>

  <?php
    $activePage = 'backup';
    include 'header.php';
  ?>

  <div class="content">
    <h2 class="lead">Database Backup & Restore</h2>

    <!-- BACKUP SECTION -->
    <section class="section">
      <h3><i class="fa fa-database" style="margin-right:8px;color:var(--primary)"></i> Create Database Backup</h3>
      <p class="muted">This will export the current database and save it in the <code>/backup</code> folder.</p>

      <form method="post" action="backup_process.php" onsubmit="return confirm('Create a new database backup?');">
        <label for="custom_name" class="muted" style="display:block;margin-bottom:6px">Backup name</label>
        <input id="custom_name" name="custom_name" type="text" placeholder="e.g., oevs_backup_2025_10_25" required>
        <div style="margin-top:12px">
          <button type="submit" name="backup" class="btn btn-primary">
            <i class="fa fa-download"></i> Create Backup
          </button>
        </div>
      </form>
    </section>

    <!-- RESTORE SECTION -->
    <section class="section">
      <h3><i class="fa fa-rotate-left" style="margin-right:8px;color:var(--primary)"></i> Restore From Backup</h3>
      <p class="muted">Select a <code>.sql</code> backup file to restore your database.</p>

      <form method="post" action="restore_process.php"
            onsubmit="return confirm('Restore the selected backup? Current data will be overwritten.');">
        <label for="backup_file" class="muted" style="display:block;margin-bottom:6px">Backup file</label>
        <select id="backup_file" name="backup_file" required>
          <option value="">-- Select backup file --</option>
          <?php if ($files): ?>
            <?php foreach ($files as $f): $fileName = basename($f); ?>
              <option value="<?php echo h($fileName); ?>"><?php echo h($fileName); ?></option>
            <?php endforeach; ?>
          <?php endif; ?>
        </select>
        <div style="margin-top:12px">
          <button type="submit" name="restore" class="btn btn-warning">
            <i class="fa fa-rotate"></i> Restore Selected Backup
          </button>
        </div>
      </form>

      <!-- BACKUP FILE LIST -->
      <div class="file-list" style="margin-top:16px">
        <?php if (!$files): ?>
          <div class="file-item" style="color:#777">No backups found in /backup yet.</div>
        <?php else: ?>
          <?php foreach ($files as $f): $fileName = basename($f); ?>
            <div class="file-item">
              <span><i class="fa fa-file-lines" style="margin-right:8px"></i><?php echo h($fileName); ?></span>
              <span class="muted"><?php echo date('Y-m-d H:i', filemtime($f)); ?></span>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <footer>© 2025 Online Election Voting System</footer>
  </div>
</body>
</html>

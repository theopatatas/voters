<?php
include('session.php');
include('dbcon.php');

date_default_timezone_set('Asia/Manila');

// Create backup directory if not exists
$backupDir = __DIR__ . DIRECTORY_SEPARATOR . 'backup';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0777, true);
}

// Sanitize backup name
$custom_name = isset($_POST['custom_name']) ? trim($_POST['custom_name']) : '';
if (empty($custom_name)) {
    $_SESSION['flash_error'] = 'Please provide a backup name.';
    header("Location: backup.php");
    exit;
}

// Backup filename
$backupFile = $backupDir . DIRECTORY_SEPARATOR . $custom_name . "_" . date('Ymd_His') . ".sql";

// Database credentials
$host = DB_HOST;
$user = DB_USER;
$pass = DB_PASS;
$db   = DB_NAME;

// ✅ FULL PATH TO MYSQLDUMP (for XAMPP)
$mysqldumpPath = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';

// ✅ Build the command safely
$command = sprintf(
    '"%s" --user=%s --password=%s --host=%s %s > "%s"',
    $mysqldumpPath,
    escapeshellarg($user),
    escapeshellarg($pass),
    escapeshellarg($host),
    escapeshellarg($db),
    $backupFile
);

// Execute the command
exec($command, $output, $result);

// ✅ Verify file
if ($result === 0 && filesize($backupFile) > 0) {
    $_SESSION['flash_success'] = "✅ Backup created successfully: " . basename($backupFile);
} else {
    $_SESSION['flash_error'] = "❌ Backup failed or file empty. Please check MySQL credentials and path.";
}

// Redirect
header("Location: backupnreset.php");
exit;
?>

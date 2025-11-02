<?php
session_start();

// Check if user is logged in
if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

require __DIR__ . '/dbcon.php';

// Refresh user data from database to get latest changes from admin
try {
    $schoolId = $_SESSION['user']['school_id'] ?? $_SESSION['user']['SchoolID'] ?? null;
    $email = $_SESSION['user']['email'] ?? $_SESSION['user']['Email'] ?? null;
    
    if ($schoolId) {
        $stmt = $pdo->prepare("SELECT * FROM voters WHERE SchoolID = ? LIMIT 1");
        $stmt->execute([$schoolId]);
        $freshData = $stmt->fetch(PDO::FETCH_ASSOC);
    } elseif ($email) {
        $stmt = $pdo->prepare("SELECT * FROM voters WHERE Email = ? LIMIT 1");
        $stmt->execute([$email]);
        $freshData = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    if (!empty($freshData)) {
        $_SESSION['user'] = array_merge($_SESSION['user'], [
            'Status' => $freshData['Status'],
            'status' => $freshData['Status'],
            'Department' => $freshData['Department'],
            'dept' => $freshData['Department'],
            'Campus' => $freshData['Campus'],
            'campus' => $freshData['Campus'],
        ]);
    }
} catch (PDOException $e) {}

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

// Redirect to disclaimer page first
header('Location: voting_disclaimer.php');
exit;
?>
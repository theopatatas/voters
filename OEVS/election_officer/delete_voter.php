<?php
include('dbcon.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'error';
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$pc_date = $_POST['pc_date'] ?? '';
$pc_time = $_POST['pc_time'] ?? '';
$data_name = $_POST['data_name'] ?? '';
$user_name = $_POST['user_name'] ?? '';

if (!$id) {
    echo 'error';
    exit;
}

mysqli_begin_transaction($conn);

try {
    // Delete voter
    $stmt = mysqli_prepare($conn, "DELETE FROM voters WHERE VoterID = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    if (!$success) {
        throw new Exception('Delete failed');
    }
    
    // Log to history
    $stmt = mysqli_prepare($conn, "INSERT INTO history (`data`, `action`, `date`, `user`) VALUES (?, 'Deleted Voter', ?, ?)");
    $dateTime = $pc_date . ' ' . $pc_time;
    mysqli_stmt_bind_param($stmt, 'sss', $data_name, $dateTime, $user_name);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    mysqli_commit($conn);
    echo 'success';
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo 'error';
}

mysqli_close($conn);
?>
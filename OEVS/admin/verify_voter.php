<?php
include('dbcon.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'error';
    exit;
}

if (!isset($_POST['id'])) {
    echo 'invalid';
    exit;
}

$id = (int)$_POST['id'];

if (!$id) {
    echo 'invalid';
    exit;
}

// Update the Verified status using prepared statement
$stmt = mysqli_prepare($conn, "UPDATE voters SET Verified = 'Verified' WHERE VoterID = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
$result = mysqli_stmt_execute($stmt);

if ($result) {
    echo 'success';
} else {
    echo 'error';
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>

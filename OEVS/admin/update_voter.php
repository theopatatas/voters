<?php
include('session.php');
include('dbcon.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: voters.php');
    exit;
}

$voterId = isset($_POST['VoterID']) ? intval($_POST['VoterID']) : 0;
if (!$voterId) {
    header('Location: voters.php?error=invalid_id');
    exit;
}

// Get form data
$firstName = trim($_POST['FirstName'] ?? '');
$lastName = trim($_POST['LastName'] ?? '');
$middleName = trim($_POST['MiddleName'] ?? '');
$year = trim($_POST['Year'] ?? '');
$department = trim($_POST['Department'] ?? '');
$course = trim($_POST['Course'] ?? '');
$schoolId = trim($_POST['SchoolID'] ?? '');
$email = trim($_POST['Email'] ?? '');
$password = trim($_POST['Password'] ?? '');

// Validate required fields
if (!$firstName || !$lastName || !$year || !$department || !$course || !$schoolId || !$email) {
    header('Location: edit_voter.php?id=' . $voterId . '&error=missing_fields');
    exit;
}

// Build update query
$fields = [
    "FirstName = ?",
    "LastName = ?",
    "MiddleName = ?",
    "Year = ?",
    "Department = ?",
    "Course = ?",
    "SchoolID = ?",
    "Email = ?",
    "UserName = ?"
];

$params = [
    $firstName,
    $lastName,
    $middleName,
    $year,
    $department,
    $course,
    $schoolId,
    $email,
    $email // UserName same as Email
];

$types = "sssssssss";

// Add password if provided
if ($password) {
    $fields[] = "Password = ?";
    $params[] = $password; // No hashing - store as plain text
    $types .= "s";
}

// Add VoterID at the end for WHERE clause
$params[] = $voterId;
$types .= "i";

$sql = "UPDATE voters SET " . implode(", ", $fields) . " WHERE VoterID = ?";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    header('Location: edit_voter.php?id=' . $voterId . '&error=prepare_failed');
    exit;
}

// Bind parameters
mysqli_stmt_bind_param($stmt, $types, ...$params);

// Execute
if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    header('Location: voters.php?success=updated');
    exit;
} else {
    // For debugging - you can check your error logs
    error_log("Update failed: " . mysqli_error($conn));
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    header('Location: edit_voter.php?id=' . $voterId . '&error=update_failed');
    exit;
}
?>
<?php
// Start session
session_start();

require_once 'config.php';

// Ensure content-type is JSON
header('Content-Type: application/json');

// Get POSTed username and password
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if (!$username || !$password) {
    echo json_encode(['success'=>false, 'message'=>'Username and password are required']);
    exit;
}

// Fetch user from the database
$stmt = $pdo->prepare("SELECT * FROM users WHERE Username=?");
$stmt->execute([$username]);
$user = $stmt->fetch();

// Verify password
if ($user && password_verify($password, $user['Password'])) {

    // Set session variables (both lowercase and uppercase for compatibility)
    $_SESSION['logged_in'] = true;
    $_SESSION['UserID'] = $user['UserID'];
    $_SESSION['user_id'] = $user['UserID'];
    $_SESSION['FullName'] = $user['FullName'];
    $_SESSION['fullname'] = $user['FullName'];
    $_SESSION['role'] = $user['Role'];
    $_SESSION['Role'] = $user['Role'];

    // Determine redirect URL based on role
    $redirect = '';
    switch(strtolower($user['Role'])) {
        case 'admin':
            $redirect = 'admin/admin_dashboard.php';
            break;
        case 'teacher':
            $redirect = 'teacher/teacher_dashboard.php';
            break;
        case 'student':
            $redirect = 'student/student_dashboard.php';
            break;
        default:
            $redirect = 'index.html';
    }

    echo json_encode(['success'=>true, 'role'=>$user['Role'], 'redirect'=>$redirect, 'message'=>'Login successful']);
} else {
    echo json_encode(['success'=>false, 'message'=>'Invalid username or password']);
}

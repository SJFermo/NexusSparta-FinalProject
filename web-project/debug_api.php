<?php
/**
 * API DIAGNOSTIC TOOL
 * Save this as: debug_api.php
 * This simulates what teacher_api.php should be checking
 */

session_start();
header('Content-Type: application/json');

$diagnostic = [
    'step_1_session_started' => (session_status() === PHP_SESSION_ACTIVE),
    'step_2_session_empty' => empty($_SESSION),
    'step_3_session_contents' => $_SESSION,
];

// Common authentication patterns - check which one applies
$auth_checks = [];

// Pattern 1: Check for user_id and role
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    $auth_checks['pattern_1'] = [
        'type' => 'user_id + role',
        'user_id' => $_SESSION['user_id'],
        'role' => $_SESSION['role'],
        'is_teacher' => ($_SESSION['role'] === 'Teacher'),
        'passes' => (isset($_SESSION['user_id']) && $_SESSION['role'] === 'Teacher')
    ];
}

// Pattern 2: Check for teacher_id
if (isset($_SESSION['teacher_id'])) {
    $auth_checks['pattern_2'] = [
        'type' => 'teacher_id only',
        'teacher_id' => $_SESSION['teacher_id'],
        'passes' => true
    ];
}

// Pattern 3: Check for id and user_type
if (isset($_SESSION['id']) && isset($_SESSION['user_type'])) {
    $auth_checks['pattern_3'] = [
        'type' => 'id + user_type',
        'id' => $_SESSION['id'],
        'user_type' => $_SESSION['user_type'],
        'is_teacher' => (strtolower($_SESSION['user_type']) === 'teacher'),
        'passes' => (isset($_SESSION['id']) && strtolower($_SESSION['user_type']) === 'teacher')
    ];
}

// Pattern 4: Check logged_in flag
if (isset($_SESSION['logged_in'])) {
    $auth_checks['pattern_4'] = [
        'type' => 'logged_in flag',
        'logged_in' => $_SESSION['logged_in'],
        'role' => $_SESSION['role'] ?? 'NOT SET',
        'passes' => ($_SESSION['logged_in'] === true)
    ];
}

$diagnostic['authentication_patterns'] = $auth_checks;
$diagnostic['recommended_fix'] = count($auth_checks) > 0 
    ? 'Session data found - check pattern that matches your system'
    : 'NO SESSION DATA - User may not be properly logged in';

// Try to include database config to test connection
$diagnostic['database_check'] = [
    'config_file_exists' => file_exists('db_config.php') || file_exists('config.php'),
];

echo json_encode($diagnostic, JSON_PRETTY_PRINT);
?>
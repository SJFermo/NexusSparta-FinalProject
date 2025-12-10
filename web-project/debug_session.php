<?php
/**
 * SESSION DIAGNOSTIC TOOL
 * Save this as: debug_session.php
 * Access it in your browser after logging in
 * This will show you exactly what's in your session
 */

session_start();

header('Content-Type: application/json');

// Collect all diagnostic information
$diagnostic = [
    'session_status' => [
        'session_started' => (session_status() === PHP_SESSION_ACTIVE),
        'session_id' => session_id(),
        'session_name' => session_name()
    ],
    'session_data' => $_SESSION,
    'session_keys' => array_keys($_SESSION),
    'cookies' => [
        'session_cookie_exists' => isset($_COOKIE[session_name()]),
        'all_cookies' => array_keys($_COOKIE)
    ],
    'server_info' => [
        'php_version' => PHP_VERSION,
        'current_time' => date('Y-m-d H:i:s'),
        'script_name' => $_SERVER['SCRIPT_NAME']
    ],
    'request_info' => [
        'method' => $_SERVER['REQUEST_METHOD'],
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'N/A',
        'referer' => $_SERVER['HTTP_REFERER'] ?? 'N/A'
    ]
];

// Check common session variables
$diagnostic['session_checks'] = [
    'has_user_id' => isset($_SESSION['user_id']),
    'has_teacher_id' => isset($_SESSION['teacher_id']),
    'has_id' => isset($_SESSION['id']),
    'has_role' => isset($_SESSION['role']),
    'has_user_role' => isset($_SESSION['user_role']),
    'has_user_type' => isset($_SESSION['user_type']),
    'role_value' => $_SESSION['role'] ?? 'NOT SET',
    'user_type_value' => $_SESSION['user_type'] ?? 'NOT SET'
];

echo json_encode($diagnostic, JSON_PRETTY_PRINT);
?>
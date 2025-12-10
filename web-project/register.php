<?php
// register.php - Student registration
require_once 'config.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

// Validate input
$required = ['fullname', 'username', 'password', 'role'];
foreach ($required as $field) {
    if (empty($data[$field])) {
        echo json_encode(['success'=>false,'message'=>"Field $field is required"]);
        exit;
    }
}

$fullname = trim($data['fullname']);
$username = trim($data['username']);
$password = $data['password'];
$role = $data['role']; // Student, Teacher, Admin
$srcode = $data['srcode'] ?? null;

// Students require SR-Code
if ($role === 'Student') {
    if (!$srcode || !preg_match('/^\d{2}-\d{5}$/', $srcode)) {
        echo json_encode(['success'=>false,'message'=>'Valid SR-Code required (NN-NNNNN)']);
        exit;
    }
    if (strpos($fullname, ',') === false) {
        echo json_encode(['success'=>false,'message'=>'Full Name must be LASTNAME, FIRSTNAME']);
        exit;
    }
}

// Check username exists
$stmt = $pdo->prepare("SELECT * FROM users WHERE Username=?");
$stmt->execute([$username]);
if ($stmt->fetch()) {
    echo json_encode(['success'=>false,'message'=>'Username already taken']);
    exit;
}

// Check SR-Code for students
if ($role==='Student') {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE SRCode=?");
    $stmt->execute([$srcode]);
    if ($stmt->fetch()) {
        echo json_encode(['success'=>false,'message'=>'SR-Code already registered']);
        exit;
    }
}

// Insert user
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (FullName, Username, Password, Role, SRCode, CreatedAt) VALUES (?, ?, ?, ?, ?, NOW())");
$stmt->execute([$fullname, $username, $hash, $role, $role==='Student'?$srcode:null]);
$userId = $pdo->lastInsertId();

// Insert into role-specific tables
if ($role==='Student') {
    $stmt = $pdo->prepare("INSERT INTO students (UserID, FullName, SR_Code) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $fullname, $srcode]);
} elseif ($role==='Teacher') {
    $stmt = $pdo->prepare("INSERT INTO teachers (UserID, FullName) VALUES (?, ?)");
    $stmt->execute([$userId, $fullname]);
}

echo json_encode(['success'=>true,'message'=>'Registration successful']);
?>

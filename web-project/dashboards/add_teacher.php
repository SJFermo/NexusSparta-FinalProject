<?php
session_start();
require_once '../config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    echo json_encode(['status'=>'error','message'=>'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$fullname = strtoupper(trim($data['fullname']));
$username = trim($data['username']);
$password = trim($data['password']);
$role = 'Teacher';

// Check username exists
$stmt = $conn->prepare("SELECT id FROM users WHERE username=?");
$stmt->bind_param("s",$username);
$stmt->execute();
$stmt->store_result();
if($stmt->num_rows>0){
    echo json_encode(['status'=>'error','message'=>'Username already exists']);
    exit;
}

// Insert teacher
$hashed = password_hash($password,PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (fullname,username,password,role,sr_code) VALUES (?,?,?,?,NULL)");
$stmt->bind_param("ssss",$fullname,$username,$hashed,$role);
if($stmt->execute()){
    echo json_encode(['status'=>'success','message'=>'Teacher account created']);
}else{
    echo json_encode(['status'=>'error','message'=>'Failed to create account']);
}
?>

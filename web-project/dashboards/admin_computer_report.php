<?php
session_start();
require_once '../config.php';



// Security check
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Access Denied']);
    exit;
}

// Fetch computers from database
try {
    $stmt = $pdo->prepare("SELECT id AS ComputerID, status AS Status, updated_at AS LastUpdated FROM computers ORDER BY id ASC");
    $stmt->execute();
    $computers = $stmt->fetchAll(PDO::FETCH_ASSOC);


    header('Content-Type: application/json');
    echo json_encode($computers);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: '.$e->getMessage()]);
}
?>

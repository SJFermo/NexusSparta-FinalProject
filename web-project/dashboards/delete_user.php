<?php
session_start();
require_once "../config.php";
require_once "../check_session.php";

if ($_SESSION['role'] !== 'Admin') {
    die("Access Denied");
}

$id = $_GET['id'] ?? 0;

$pdo->beginTransaction();
try {
    // Delete from users (ON DELETE CASCADE will remove student/teacher/admin entries)
    $stmt = $pdo->prepare("DELETE FROM users WHERE UserID=?");
    $stmt->execute([$id]);

    $pdo->commit();
    header("Location: users.php?success=User deleted successfully");
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    die("Failed to delete user: " . $e->getMessage());
}

<?php
session_start();
require_once "../config.php";
require_once "../check_session.php";

if ($_SESSION['role'] !== 'Admin') {
    die("Access Denied");
}

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM users WHERE UserID = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) die("User not found");

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = $_POST['fullname'] ?? '';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'Student';

    if (!$fullname || !$username) {
        $error = "Fullname and Username are required!";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE Username = ? AND UserID != ?");
        $stmt->execute([$username, $id]);
        if ($stmt->rowCount() > 0) {
            $error = "Username already exists!";
        } else {
            $pdo->beginTransaction();
            try {
                if ($password) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET FullName=?, Username=?, Password=?, Role=? WHERE UserID=?");
                    $stmt->execute([$fullname, $username, $hash, $role, $id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET FullName=?, Username=?, Role=? WHERE UserID=?");
                    $stmt->execute([$fullname, $username, $role, $id]);
                }

                // Sync FullName in related table
                if ($role === 'Student') {
                    $stmt = $pdo->prepare("UPDATE students SET FullName=? WHERE UserID=?");
                    $stmt->execute([$fullname, $id]);
                } elseif ($role === 'Teacher') {
                    $stmt = $pdo->prepare("UPDATE teachers SET FullName=? WHERE UserID=?");
                    $stmt->execute([$fullname, $id]);
                }

                $pdo->commit();
                header("Location: users.php?success=User updated successfully");
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Failed to update user: " . $e->getMessage();
            }
        }
    }
}
?>

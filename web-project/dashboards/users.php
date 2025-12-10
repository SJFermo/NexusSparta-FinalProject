<?php
session_start();
require_once "../config.php";
require_once "../check_session.php";

if ($_SESSION['role'] !== 'Admin') {
    die("Access Denied");
}

// Fetch all users
$stmt = $pdo->query("SELECT * FROM users ORDER BY Role, FullName");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$success = $_GET['success'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Users Management</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        table {width: 100%; border-collapse: collapse; margin-top: 20px;}
        th, td {padding: 10px; border: 1px solid #ccc; text-align: left;}
        th {background-color: #f4f4f4;}
        .btn {padding: 5px 10px; text-decoration: none; border-radius: 4px;}
        .btn-edit {background-color: #4CAF50; color: white;}
        .btn-delete {background-color: #f44336; color: white;}
        .btn-add {background-color: #008CBA; color: white; margin-top: 10px; display: inline-block;}
        .alert {padding: 10px; background-color: #4CAF50; color: white; margin-top: 10px;}
    </style>
</head>
<body>
    <h1>Users Management</h1>

    <?php if($success): ?>
        <div class="alert"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <a href="add_user.php" class="btn btn-add">+ Add New User</a>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Username</th>
                <th>Role</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if($users): ?>
            <?php foreach($users as $user): ?>
                <tr>
                    <td><?= $user['UserID'] ?></td>
                    <td><?= htmlspecialchars($user['FullName']) ?></td>
                    <td><?= htmlspecialchars($user['Username']) ?></td>
                    <td><?= $user['Role'] ?></td>
                    <td><?= $user['CreatedAt'] ?></td>
                    <td>
                        <a href="edit_user.php?id=<?= $user['UserID'] ?>" class="btn btn-edit">Edit</a>
                        <a href="delete_user.php?id=<?= $user['UserID'] ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this user?');">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="6">No users found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</body>
</html>

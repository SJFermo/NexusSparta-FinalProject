<?php
require_once 'config.php';

// Admin credentials
$username = 'admin';
$password = 'admin123';  // Change this to your desired password
$fullname = 'System Administrator';
$role = 'Admin';

// Hash the password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

try {
    // Check if admin already exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE Username = ?");
    $stmt->execute([$username]);
    
    if ($stmt->fetch()) {
        echo "Admin user already exists!<br>";
        echo "Updating password...<br>";
        
        // Update existing admin
        $stmt = $pdo->prepare("UPDATE users SET Password = ?, FullName = ?, Role = ? WHERE Username = ?");
        $stmt->execute([$hashedPassword, $fullname, $role, $username]);
        echo "Admin password updated successfully!<br>";
    } else {
        // Insert new admin
        $stmt = $pdo->prepare("INSERT INTO users (Username, Password, FullName, Role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $hashedPassword, $fullname, $role]);
        echo "Admin user created successfully!<br>";
    }
    
    echo "<br><strong>Login Credentials:</strong><br>";
    echo "Username: <strong>$username</strong><br>";
    echo "Password: <strong>$password</strong><br>";
    echo "<br><a href='index.html'>Go to Login Page</a>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
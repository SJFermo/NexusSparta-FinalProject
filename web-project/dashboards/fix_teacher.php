<?php
/**
 * TEACHER DATABASE FIX TOOL
 * Save this as: fix_teacher.php
 * Run it once in your browser: http://localhost/fix_teacher.php
 */

session_start();

// Database connection - UPDATE THESE WITH YOUR DETAILS
$host = 'localhost';
$dbname = 'websys_db';  // CHANGE THIS to your database name
$username = 'root';             // Usually 'root' for localhost
$password = '';                 // Usually empty for localhost

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Teacher Database Fix Tool</h2>";
    echo "<style>body{font-family:Arial;padding:20px;} .success{color:green;} .error{color:red;} .info{color:blue;} pre{background:#f4f4f4;padding:10px;}</style>";
    
    // Step 1: Check session data
    echo "<h3>Step 1: Current Session Data</h3>";
    echo "<pre>" . print_r($_SESSION, true) . "</pre>";
    
    // Step 2: Check if teachers table exists
    echo "<h3>Step 2: Checking Teachers Table</h3>";
    $tables = $pdo->query("SHOW TABLES LIKE '%teacher%'")->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($tables)) {
        echo "<p class='error'>❌ No teachers table found!</p>";
        echo "<p>Creating teachers table...</p>";
        
        // Create teachers table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS teachers (
                TeacherID INT PRIMARY KEY AUTO_INCREMENT,
                Username VARCHAR(100) NOT NULL UNIQUE,
                Password VARCHAR(255) NOT NULL,
                FirstName VARCHAR(100),
                LastName VARCHAR(100),
                Email VARCHAR(100),
                Status ENUM('Active', 'Inactive') DEFAULT 'Active',
                CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        echo "<p class='success'>✅ Teachers table created!</p>";
    } else {
        echo "<p class='success'>✅ Found table: " . implode(', ', $tables) . "</p>";
        
        // Get table structure
        $tableName = $tables[0];
        $columns = $pdo->query("DESCRIBE $tableName")->fetchAll(PDO::FETCH_ASSOC);
        echo "<p class='info'>Table columns:</p><pre>";
        foreach ($columns as $col) {
            echo $col['Field'] . " (" . $col['Type'] . ")\n";
        }
        echo "</pre>";
        
        // Show existing teachers
        $teachers = $pdo->query("SELECT * FROM $tableName")->fetchAll(PDO::FETCH_ASSOC);
        echo "<p class='info'>Existing teachers: " . count($teachers) . "</p>";
        if (!empty($teachers)) {
            echo "<pre>" . print_r($teachers, true) . "</pre>";
        }
    }
    
    // Step 3: Add/Update teacher account
    echo "<h3>Step 3: Fix Teacher Account</h3>";
    
    // Default test teacher credentials
    $testUsername = 'teacher1';
    $testPassword = password_hash('password123', PASSWORD_DEFAULT);
    $testEmail = 'teacher1@test.com';
    
    // Check if teacher exists
    $stmt = $pdo->prepare("SELECT * FROM teachers WHERE Username = ?");
    $stmt->execute([$testUsername]);
    $existing = $stmt->fetch();
    
    if (!$existing) {
        // Insert new teacher
        $pdo->prepare("
            INSERT INTO teachers (Username, Password, FirstName, LastName, Email, Status)
            VALUES (?, ?, 'Test', 'Teacher', ?, 'Active')
        ")->execute([$testUsername, $testPassword, $testEmail]);
        
        $teacherId = $pdo->lastInsertId();
        echo "<p class='success'>✅ Created new teacher account!</p>";
        echo "<p><strong>Username:</strong> $testUsername</p>";
        echo "<p><strong>Password:</strong> password123</p>";
        echo "<p><strong>TeacherID:</strong> $teacherId</p>";
    } else {
        echo "<p class='success'>✅ Teacher account already exists</p>";
        echo "<pre>" . print_r($existing, true) . "</pre>";
    }
    
    // Step 4: Fix session if logged in
    echo "<h3>Step 4: Session Fix</h3>";
    if (!empty($_SESSION)) {
        // Get the teacher record
        $stmt = $pdo->prepare("SELECT * FROM teachers WHERE Username = ? LIMIT 1");
        $stmt->execute([$testUsername]);
        $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($teacher) {
            $_SESSION['teacher_id'] = $teacher['TeacherID'];
            $_SESSION['user_id'] = $teacher['TeacherID'];
            $_SESSION['username'] = $teacher['Username'];
            $_SESSION['role'] = 'Teacher';
            $_SESSION['logged_in'] = true;
            
            echo "<p class='success'>✅ Session updated with teacher data!</p>";
            echo "<pre>" . print_r($_SESSION, true) . "</pre>";
        }
    } else {
        echo "<p class='info'>ℹ️ No active session. Please login first.</p>";
    }
    
    // Step 5: Test API connection
    echo "<h3>Step 5: Next Steps</h3>";
    echo "<ol>";
    echo "<li>Login with username: <strong>$testUsername</strong> and password: <strong>password123</strong></li>";
    echo "<li>Go to your dashboard: <a href='teacher_dashboard.php'>teacher_dashboard.php</a></li>";
    echo "<li>Try creating a session - labs should now appear!</li>";
    echo "</ol>";
    
    echo "<p class='info'>If labs still don't appear, check your teacher_api.php file to ensure it's checking for the correct session variables.</p>";
    
} catch (PDOException $e) {
    echo "<p class='error'>❌ Database Error: " . $e->getMessage() . "</p>";
    echo "<p>Please update the database credentials at the top of this file:</p>";
    echo "<pre>
\$host = 'localhost';
\$dbname = 'YOUR_DATABASE_NAME';  // Change this!
\$username = 'root';
\$password = '';
</pre>";
}
?>
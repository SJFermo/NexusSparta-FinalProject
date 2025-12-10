<?php
session_start();
require_once '../config.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

// Get the action from the request
$action = isset($_GET['action']) ? $_GET['action'] : '';

try {
    switch ($action) {
        
        // ==========================================
        // GET DASHBOARD STATISTICS
        // ==========================================
        case 'get_stats':
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
            $total_users = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'Teacher'");
            $total_teachers = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'Student'");
            $total_students = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM computer_labs");
            $total_labs = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            echo json_encode([
                'total_users' => (int)$total_users,
                'total_teachers' => (int)$total_teachers,
                'total_students' => (int)$total_students,
                'total_labs' => (int)$total_labs
            ]);
            break;
        
        // ==========================================
        // GET COMPUTER REPORTS
        // ==========================================
        case 'get_reports':
            $status = isset($_GET['status']) ? $_GET['status'] : 'all';
            
            $query = "SELECT 
                        r.id,
                        r.computer_id,
                        r.issue,
                        r.status,
                        r.date_reported,
                        c.lab_name,
                        CONCAT(u.fullname) as reporter_name
                      FROM computer_reports r
                      LEFT JOIN computers c ON r.computer_id = c.id
                      LEFT JOIN users u ON r.reported_by = u.id";
            
            if ($status !== 'all') {
                $query .= " WHERE r.status = :status";
            }
            
            $query .= " ORDER BY r.date_reported DESC";
            
            $stmt = $pdo->prepare($query);
            
            if ($status !== 'all') {
                $stmt->bindParam(':status', $status);
            }
            
            $stmt->execute();
            $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode($reports);
            break;
        
        // ==========================================
        // GET USERS
        // ==========================================
        case 'get_users':
            $filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
            
            $query = "SELECT id, fullname, username, role FROM users WHERE 1=1";
            
            if ($filter === 'teachers') {
                $query .= " AND role = 'Teacher'";
            } elseif ($filter === 'students') {
                $query .= " AND role = 'Student'";
            }
            
            $query .= " ORDER BY fullname ASC";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute();
            
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode($users);
            break;
        
        // ==========================================
        // GET SESSIONS
        // ==========================================
        case 'get_sessions':
            $lab = isset($_GET['lab']) ? $_GET['lab'] : '';
            $subject = isset($_GET['subject']) ? $_GET['subject'] : '';
            $date = isset($_GET['date']) ? $_GET['date'] : '';
            
            $query = "SELECT 
                        s.id,
                        s.subject,
                        s.date,
                        s.time,
                        s.status,
                        l.name as lab_name,
                        u.fullname as teacher_name
                      FROM sessions s
                      LEFT JOIN computer_labs l ON s.lab_id = l.id
                      LEFT JOIN users u ON s.teacher_id = u.id
                      WHERE 1=1";
            
            $params = [];
            
            if (!empty($lab)) {
                $query .= " AND l.name = :lab";
                $params[':lab'] = $lab;
            }
            
            if (!empty($subject)) {
                $query .= " AND s.subject = :subject";
                $params[':subject'] = $subject;
            }
            
            if (!empty($date)) {
                $query .= " AND s.date = :date";
                $params[':date'] = $date;
            }
            
            $query .= " ORDER BY s.date DESC, s.time DESC";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            
            $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode($sessions);
            break;
        
        // ==========================================
        // GET COMPUTERS
        // ==========================================
        case 'get_computers':
            $query = "SELECT 
                        c.id,
                        c.status,
                        c.last_maintenance,
                        l.name as lab_name
                      FROM computers c
                      LEFT JOIN computer_labs l ON c.lab_id = l.id
                      ORDER BY l.name ASC, c.id ASC";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute();
            
            $computers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode($computers);
            break;
        
        // ==========================================
        // ADD TEACHER
        // ==========================================
        case 'add_teacher':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
                break;
            }
            
            $fullname = $_POST['fullname'] ?? '';
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            
            if (empty($fullname) || empty($username) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'All fields are required']);
                break;
            }
            
            // Check if username exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => false, 'message' => 'Username already exists']);
                break;
            }
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert teacher
            $stmt = $pdo->prepare("INSERT INTO users (fullname, username, password, role) VALUES (:fullname, :username, :password, 'Teacher')");
            $stmt->bindParam(':fullname', $fullname);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':password', $hashed_password);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Teacher added successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add teacher']);
            }
            break;
        
        // ==========================================
        // DELETE USER
        // ==========================================
        case 'delete_user':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
                break;
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $user_id = $data['user_id'] ?? 0;
            
            if (empty($user_id)) {
                echo json_encode(['success' => false, 'message' => 'User ID is required']);
                break;
            }
            
            // Check if user exists
            $stmt = $pdo->prepare("SELECT role FROM users WHERE id = :id");
            $stmt->bindParam(':id', $user_id);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                echo json_encode(['success' => false, 'message' => 'User not found']);
                break;
            }
            
            // Prevent deleting admin
            if ($user['role'] === 'Admin') {
                echo json_encode(['success' => false, 'message' => 'Cannot delete admin users']);
                break;
            }
            
            // Delete user
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
            $stmt->bindParam(':id', $user_id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete user']);
            }
            break;
        
        // ==========================================
        // UPDATE REPORT STATUS
        // ==========================================
        case 'update_report':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
                break;
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $report_id = $data['report_id'] ?? 0;
            $new_status = $data['status'] ?? '';
            
            if (empty($report_id) || empty($new_status)) {
                echo json_encode(['success' => false, 'message' => 'Report ID and status are required']);
                break;
            }
            
            $stmt = $pdo->prepare("UPDATE computer_reports SET status = :status WHERE id = :id");
            $stmt->bindParam(':status', $new_status);
            $stmt->bindParam(':id', $report_id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Report status updated']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update report']);
            }
            break;
        
        // ==========================================
        // DEFAULT - INVALID ACTION
        // ==========================================
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
            break;
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
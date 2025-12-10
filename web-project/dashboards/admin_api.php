<?php
session_start();
require_once '../config.php';

// Check admin session
if (!isset($_SESSION['logged_in'], $_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');
$action = $_GET['action'] ?? '';

try {
    switch ($action) {

        case 'get_statistics':
            $stats = [];
            $stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
            $stats['total_teachers'] = $pdo->query("SELECT COUNT(*) FROM users WHERE Role='Teacher'")->fetchColumn();
            $stats['total_students'] = $pdo->query("SELECT COUNT(*) FROM users WHERE Role='Student'")->fetchColumn();
            $stats['total_labs'] = $pdo->query("SELECT COUNT(*) FROM computer_labs")->fetchColumn();
            echo json_encode($stats);
            break;

        case 'get_all_users':
            $stmt = $pdo->query("SELECT UserID, Username, FullName, Role FROM users ORDER BY FullName");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'get_labs':
            $stmt = $pdo->query("
                SELECT l.*, COUNT(c.ComputerID) AS computer_count
                FROM computer_labs l
                LEFT JOIN computers c ON l.LabID = c.LabID
                GROUP BY l.LabID
                ORDER BY l.LabName
            ");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'get_computers':
            $stmt = $pdo->query("
                SELECT c.ComputerID, c.PC_Name, c.Status, l.LabName
                FROM computers c
                JOIN computer_labs l ON c.LabID = l.LabID
                ORDER BY l.LabName, c.PC_Name
            ");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'get_all_sessions':
            $stmt = $pdo->query("
                SELECT s.SessionID, s.Date, s.StartTime, s.EndTime, s.Subject,
                       u.FullName AS TeacherName, l.LabName
                FROM sessions s
                JOIN teachers t ON s.TeacherID = t.TeacherID
                JOIN users u ON t.UserID = u.UserID
                JOIN computer_labs l ON s.LabID = l.LabID
                ORDER BY s.Date DESC, s.StartTime DESC
            ");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'get_teacher_sessions_count':
            $stmt = $pdo->query("
                SELECT u.FullName, COUNT(s.SessionID) AS session_count
                FROM users u
                JOIN teachers t ON u.UserID = t.UserID
                LEFT JOIN sessions s ON t.TeacherID = s.TeacherID
                WHERE u.Role = 'Teacher'
                GROUP BY u.UserID
                ORDER BY session_count DESC
            ");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'get_all_reports':
            $stmt = $pdo->query("
                SELECT cr.ReportID, cr.IssueType, cr.Description, cr.Status, cr.ReportDate, cr.ResolvedDate, cr.AdminNotes,
                       c.ComputerID, c.PC_Name, l.LabName, u.FullName AS TeacherName
                FROM computer_reports cr
                JOIN computers c ON cr.ComputerID = c.ComputerID
                JOIN computer_labs l ON c.LabID = l.LabID
                JOIN teachers t ON cr.TeacherID = t.TeacherID
                JOIN users u ON t.UserID = u.UserID
                ORDER BY FIELD(cr.Status, 'Pending', 'In Progress', 'Resolved', 'Closed'), cr.ReportDate DESC
            ");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'resolve_report':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['success'=>false, 'message'=>'Method not allowed']);
                exit;
            }
            $reportID = $_POST['report_id'] ?? null;
            $notes = $_POST['notes'] ?? '';
            if (!$reportID) { echo json_encode(['success'=>false, 'message'=>'Report ID required']); exit; }
            $stmt = $pdo->prepare("UPDATE computer_reports SET Status='Resolved', ResolvedDate=NOW(), AdminNotes=? WHERE ReportID=?");
            echo json_encode($stmt->execute([$notes, $reportID])
                ? ['success'=>true,'message'=>'Report resolved successfully']
                : ['success'=>false,'message'=>'Failed to resolve report']);
            break;

        case 'add_teacher':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['success'=>false,'message'=>'Method not allowed']);
                exit;
            }
            $data = json_decode(file_get_contents('php://input'), true);
            $fullname = trim($data['fullname'] ?? '');
            $username = trim($data['username'] ?? '');
            $password = trim($data['password'] ?? '');
            if (!$fullname || !$username || !$password) { echo json_encode(['success'=>false,'message'=>'All fields are required']); exit; }
            if ($pdo->prepare("SELECT COUNT(*) FROM users WHERE Username=?")->execute([$username]) && $pdo->prepare("SELECT COUNT(*) FROM users WHERE Username=?")->fetchColumn() > 0) {
                echo json_encode(['success'=>false,'message'=>'Username already exists']); exit;
            }
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (FullName, Username, Password, Role) VALUES (?, ?, ?, 'Teacher')");
            echo json_encode($stmt->execute([$fullname, $username, $hashedPassword])
                ? ['success'=>true,'message'=>'Teacher account created successfully']
                : ['success'=>false,'message'=>'Failed to create account']);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error'=>'Invalid action']);
            break;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error'=>$e->getMessage()]);
}
?>

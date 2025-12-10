<?php
session_start();
require_once '../config.php';

if ($_SESSION["role"] !== "Admin") {
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

header("Content-Type: application/json");

$action = $_REQUEST['action'] ?? '';

try {

    // GET ALL USERS
    if ($action === "get_all") {
        $stmt = $pdo->query("SELECT * FROM users ORDER BY UserID ASC");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    // GET SINGLE USER
    if ($action === "get") {
        $id = $_GET['id'];
        $stmt = $pdo->prepare("SELECT * FROM users WHERE UserID=?");
        $stmt->execute([$id]);
        echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
        exit;
    }

    // CREATE OR UPDATE
    if ($_SERVER["REQUEST_METHOD"] === "POST" && empty($_POST["action"])) {
        $UserID = $_POST["UserID"] ?? "";
        $FullName = $_POST["FullName"];
        $Username = $_POST["Username"];
        $Role = $_POST["Role"];
        $Password = $_POST["Password"];

        if ($UserID == "") {
            // INSERT
            $hash = password_hash($Password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (FullName, Username, Password, Role) VALUES (?,?,?,?)");
            $stmt->execute([$FullName, $Username, $hash, $Role]);

            echo json_encode(["message" => "User added successfully"]);
        } else {
            // UPDATE
            if ($Password != "") {
                $hash = password_hash($Password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE users SET FullName=?, Username=?, Password=?, Role=? WHERE UserID=?");
                $stmt->execute([$FullName, $Username, $hash, $Role, $UserID]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET FullName=?, Username=?, Role=? WHERE UserID=?");
                $stmt->execute([$FullName, $Username, $Role, $UserID]);
            }

            echo json_encode(["message" => "User updated successfully"]);
        }

        exit;
    }

    // DELETE USER
    if ($action === "delete") {
        $data = json_decode(file_get_contents("php://input"), true);
        $id = $data["UserID"];

        $stmt = $pdo->prepare("DELETE FROM users WHERE UserID=?");
        $stmt->execute([$id]);

        echo json_encode(["message" => "User deleted"]);
        exit;
    }

} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}

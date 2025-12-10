<?php
session_start();
require_once "../config.php";

header('Content-Type: application/json');

if(!isset($_SESSION['logged_in']) || $_SESSION['role']!=='Admin'){
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}

$action=$_REQUEST['action']??'';

try{
    switch($action){
        case 'get_user':
            $id=intval($_GET['id']);
            $stmt=$pdo->prepare("SELECT UserID, FullName, Username, Role FROM users WHERE UserID=?");
            $stmt->execute([$id]);
            echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
            break;

        case 'save_user':
            $id=intval($_POST['UserID']??0);
            $FullName=$_POST['FullName'];
            $Username=$_POST['Username'];
            $Role=$_POST['Role'];
            $Password=$_POST['Password']??'';

            if($id>0){ // Edit
                if(!empty($Password)){
                    $hashed=password_hash($Password,PASSWORD_DEFAULT);
                    $stmt=$pdo->prepare("UPDATE users SET FullName=?, Username=?, Role=?, Password=? WHERE UserID=?");
                    $stmt->execute([$FullName,$Username,$Role,$hashed,$id]);
                }else{
                    $stmt=$pdo->prepare("UPDATE users SET FullName=?, Username=?, Role=? WHERE UserID=?");
                    $stmt->execute([$FullName,$Username,$Role,$id]);
                }
                echo json_encode(['success'=>true,'message'=>'User updated successfully']);
            }else{ // Add
                $hashed=password_hash($Password,PASSWORD_DEFAULT);
                $stmt=$pdo->prepare("INSERT INTO users(FullName,Username,Password,Role) VALUES(?,?,?,?)");
                $stmt->execute([$FullName,$Username,$hashed,$Role]);
                echo json_encode(['success'=>true,'message'=>'User added successfully']);
            }
            break;

        case 'delete_user':
            $id=intval($_GET['id']);
            if($id==$_SESSION['user_id']){
                echo json_encode(['success'=>false,'message'=>'You cannot delete your own account']);
                exit;
            }
            $stmt=$pdo->prepare("DELETE FROM users WHERE UserID=?");
            $stmt->execute([$id]);
            echo json_encode(['success'=>true,'message'=>'User deleted successfully']);
            break;

        default:
            echo json_encode(['success'=>false,'message'=>'Invalid action']);
    }
}catch(Exception $e){
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}

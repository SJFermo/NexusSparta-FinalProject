<?php 
session_start();
require_once '../config.php';

// Security check
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.html');
    exit;
}
if ($_SESSION['role'] !== 'Admin') {
    die('Access Denied: Admin privileges required');
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

/* =====================================================
   CSRF TOKEN
===================================================== */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/* =====================================================
   LOGGING FUNCTION
===================================================== */
function logActivity($pdo, $action, $details) {
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (UserID, Action, Details, Timestamp) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$_SESSION['user_id'] ?? 0, $action, $details]);
    } catch (Exception $e) {
        error_log("Logging failed: " . $e->getMessage());
    }
}

/* =====================================================
   AJAX HANDLING
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    // CSRF validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['success' => false, 'message' => 'Invalid security token']);
        exit;
    }

    // ---------- GET USERS ----------
    if ($_POST['action'] === 'get_users') {
        $filter = $_POST['filter'] ?? 'teachers';
        $allowed = ['teachers','students','all'];
        if (!in_array($filter,$allowed)) $filter='teachers';

        if ($filter==='teachers') $stmt=$pdo->query("SELECT UserID,FullName,Username,Role FROM users WHERE Role='Teacher'");
        elseif ($filter==='students') $stmt=$pdo->query("SELECT UserID,FullName,Username,SRCode,Role FROM users WHERE Role='Student'");
        else $stmt=$pdo->query("SELECT UserID,FullName,Username,SRCode,Role FROM users");

        echo json_encode(['success'=>true,'data'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    // ---------- ADD TEACHER ----------
    if ($_POST['action']==='add_teacher') {
        $fullname=strtoupper(trim($_POST['fullname']??''));
        $username=strtolower(trim($_POST['username']??''));
        $password=trim($_POST['password']??'');

        if (!$fullname || !$username || !$password) {
            echo json_encode(['success'=>false,'message'=>'All fields required']); exit;
        }
        if (!preg_match('/^[a-z0-9_]{3,20}$/',$username)) {
            echo json_encode(['success'=>false,'message'=>'Invalid username']); exit;
        }
        if (strlen($password)<8) {
            echo json_encode(['success'=>false,'message'=>'Password too short']); exit;
        }
        $stmt=$pdo->prepare("SELECT COUNT(*) FROM users WHERE Username=?"); $stmt->execute([$username]);
        if ($stmt->fetchColumn()>0) { echo json_encode(['success'=>false,'message'=>'Username exists']); exit; }

        $hashed=password_hash($password,PASSWORD_DEFAULT);

        $pdo->beginTransaction();
        try {
            $stmt=$pdo->prepare("INSERT INTO users (FullName,Username,Password,Role) VALUES (?,?,?, 'Teacher')");
            $stmt->execute([$fullname,$username,$hashed]);
            $uid=$pdo->lastInsertId();
            $stmt=$pdo->prepare("INSERT INTO teachers (UserID,FullName) VALUES (?,?)"); $stmt->execute([$uid,$fullname]);
            $pdo->commit();
            logActivity($pdo,'ADD_TEACHER',"Created teacher $username");
            echo json_encode(['success'=>true,'temp_pass'=>$password,'message'=>'Teacher added']);
        } catch(Exception $e){ $pdo->rollBack(); echo json_encode(['success'=>false,'message'=>'Failed']); }
        exit;
    }

    // ---------- RESET PASSWORD ----------
    if ($_POST['action']==='reset_user_password') {
        $userId=intval($_POST['user_id']??0);
        if ($userId<=0){ echo json_encode(['success'=>false,'message'=>'Invalid user']); exit;}
        $temp=bin2hex(random_bytes(6));
        $stmt=$pdo->prepare("UPDATE users SET Password=? WHERE UserID=?");
        if ($stmt->execute([password_hash($temp,PASSWORD_DEFAULT),$userId])){
            logActivity($pdo,'RESET_PASSWORD',"Reset UserID:$userId");
            echo json_encode(['success'=>true,'temp_pass'=>$temp]);
        } else echo json_encode(['success'=>false,'message'=>'Failed']);
        exit;
    }

    // ---------- DELETE USER ----------
    if ($_POST['action']==='delete_user'){
        $userId=intval($_POST['user_id']??0); if($userId<=0){echo json_encode(['success'=>false,'message'=>'Invalid user']);exit;}
        $stmt=$pdo->prepare("SELECT Username FROM users WHERE UserID=?");$stmt->execute([$userId]);$username=$stmt->fetchColumn();
        $stmt=$pdo->prepare("DELETE FROM users WHERE UserID=?");
        if($stmt->execute([$userId])){ logActivity($pdo,'DELETE_USER',"Deleted $username"); echo json_encode(['success'=>true]);}
        else echo json_encode(['success'=>false,'message'=>'Failed']);
        exit;
    }

    // ---------- GET SESSIONS ----------
    if ($_POST['action']==='get_sessions'){
        $lab=$_POST['filter_lab']??''; $subject=$_POST['filter_subject']??''; $date=$_POST['filter_date']??'';
        $q="SELECT s.SessionID,u.FullName as UserName,s.LabID,l.LabName,s.Date,s.StartTime,s.EndTime,s.Subject,s.Status
            FROM sessions s
            LEFT JOIN teachers t ON s.TeacherID=t.TeacherID
            LEFT JOIN users u ON t.UserID=u.UserID
            LEFT JOIN computer_labs l ON s.LabID=l.LabID WHERE 1=1";
        $params=[];
        if($lab){$q.=" AND l.LabName=?";$params[]=$lab;}
        if($subject){$q.=" AND s.Subject=?";$params[]=$subject;}
        if($date){$q.=" AND s.Date=?";$params[]=$date;}
        $q.=" ORDER BY s.Date DESC,s.StartTime DESC LIMIT 100";
        $stmt=$pdo->prepare($q);$stmt->execute($params);
        echo json_encode(['success'=>true,'data'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    // ---------- GET REPORTS ----------
    if ($_POST['action']==='get_reports'){
        $status=$_POST['filter_status']??'all';
        $q="SELECT ci.IssueID,ci.Description,ci.Status,ci.DateReported,t.FullName AS TeacherName,c.PC_Name AS ComputerName,l.LabName
            FROM computer_issues ci
            LEFT JOIN teachers t ON ci.TeacherID=t.TeacherID
            LEFT JOIN computers c ON ci.ComputerID=c.ComputerID
            LEFT JOIN computer_labs l ON c.LabID=l.LabID";
        $params=[];
        if($status!=='all'){$q.=" WHERE ci.Status=?";$params[]=$status;}
        $q.=" ORDER BY ci.DateReported DESC";
        $stmt=$pdo->prepare($q);$stmt->execute($params);
        echo json_encode(['success'=>true,'data'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    // ---------- DASHBOARD STATS ----------
    if($_POST['action']==='get_stats'){
        $stats=[];
        $stats['totalUsers']=$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $stats['totalTeachers']=$pdo->query("SELECT COUNT(*) FROM users WHERE Role='Teacher'")->fetchColumn();
        $stats['totalStudents']=$pdo->query("SELECT COUNT(*) FROM users WHERE Role='Student'")->fetchColumn();
        $stats['totalLabs']=$pdo->query("SELECT COUNT(*) FROM computer_labs")->fetchColumn();
        echo json_encode(['success'=>true,'stats'=>$stats]);
        exit;
    }

    echo json_encode(['success'=>false,'message'=>'Invalid action']);
    exit;
}

$csrfToken=generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<link rel="stylesheet" href="admin.css">
<script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
</head>
<body>
<nav class="navbar">
    <h2><i class='bx bxs-dashboard'></i> Nexus Sparta</h2>
    <div class="user-info">
        <div class="user-details">
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['fullname']); ?></div>
            <span class="user-role"><?php echo htmlspecialchars($_SESSION['role']); ?></span>
        </div>
        <button class="logout-btn" onclick="logout()"><i class='bx bx-log-out'></i> Logout</button>
    </div>
</nav>

<div class="container">
    <div class="dashboard-header">
        <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['fullname']); ?>! 👋</h1>
        <p>Manage your computer laboratory system from this dashboard</p>
    </div>

    <!-- DASHBOARD CARDS -->
    <div class="stats-grid">
        <div class="stat-card"><i class='bx bxs-user'></i><h3 id="totalUsers">0</h3><p>Total Users</p></div>
        <div class="stat-card"><i class='bx bxs-school'></i><h3 id="totalTeachers">0</h3><p>Teachers</p></div>
        <div class="stat-card"><i class='bx bxs-graduation'></i><h3 id="totalStudents">0</h3><p>Students</p></div>
        <div class="stat-card"><i class='bx bxs-desktop'></i><h3 id="totalLabs">0</h3><p>Computer Labs</p></div>
    </div>

    <!-- QUICK ACTIONS -->
    <h2 class="section-title">Quick Actions</h2>
    <div class="actions-grid">
        <div class="action-card" onclick="showSection('users')"><i class='bx bxs-user-account'></i><h3>Manage Users</h3></div>
        <a href="manage_labs.php" class="action-card"><i class='bx bxs-building'></i><h3>Manage Labs</h3></a>
        <div class="action-card" onclick="showSection('sessions')"><i class='bx bxs-calendar'></i><h3>View Sessions</h3></div>
        <div class="action-card" onclick="showSection('reports')"><i class='bx bxs-report'></i><h3>Reports</h3></div>
    </div>

    <!-- USERS -->
    <div id="usersSection" class="content-section" style="display:none;">
        <h2><i class='bx bxs-user-account'></i> System Users</h2>
        <div class="user-controls">
            <button class="btn btn-add" onclick="openAddTeacherModal()">+ Add Teacher</button>
            <select id="filterSelect" onchange="loadUsers(this.value)">
                <option value="teachers">View Teachers</option>
                <option value="students">View Students</option>
                <option value="all">View All</option>
            </select>
        </div>
        <div id="usersTable"></div>
    </div>

    <!-- SESSIONS -->
    <div id="sessionsSection" class="content-section" style="display:none;">
        <h2><i class='bx bxs-calendar'></i> All Sessions</h2>
        <div class="user-controls">
            <select id="filterLab" onchange="loadSessions()">
                <option value="">All Laboratories</option>
                <option value="Computer Lab 1">Computer Lab 1</option>
                <option value="Computer Lab 2">Computer Lab 2</option>
                <option value="Computer Lab 3">Computer Lab 3</option>
                <option value="Computer Lab 4">Computer Lab 4</option>
                <option value="Computer Lab 5">Computer Lab 5</option>
            </select>
            
            <select id="filterSubject" onchange="loadSessions()">
                <option value="">All Subjects</option>
                <option value="SAD">SAD</option>
                <option value="Web System and Technologies">Web System and Technologies</option>
                <option value="Computer Networking">Computer Networking</option>
            </select>
            
            <input type="date" id="filterDate" onchange="loadSessions()">
            <button class="btn btn-reset" onclick="resetSessionFilters()">Reset Filters</button>
        </div>
        <div id="sessionsTable"></div>
    </div>

    <!-- REPORTS -->
    <div id="reportsSection" class="content-section" style="display:none;">
        <h2><i class='bx bxs-report'></i> Computer Reports</h2>

        <div class="report-filters">
            <select id="filterReportStatus" onchange="loadReports()">
                <option value="all">All Reports</option>
                <option value="Pending">Pending</option>
                <option value="In Progress">In Progress</option>
                <option value="Resolved">Resolved</option>
                <option value="Closed">Closed</option>
            </select>

            <select id="filterReportLab" onchange="loadReports()">
                <option value="">All Labs</option>
                <option value="Computer Lab 1">Computer Lab 1</option>
                <option value="Computer Lab 2">Computer Lab 2</option>
                <option value="Computer Lab 3">Computer Lab 3</option>
                <option value="Computer Lab 4">Computer Lab 4</option>
                <option value="Computer Lab 5">Computer Lab 5</option>
            </select>

            <button class="btn btn-reset" onclick="resetReportFilters()">Reset Filters</button>
        </div>

        <div id="reportsContent"></div>
    </div>

</div>

<!-- MODALS AND ALERTS -->
<div id="addTeacherModal" class="modal">
    <div class="modal-content">
        <h2>Add Teacher Account</h2>
        <form id="addTeacherForm">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <label>Full Name</label>
            <input type="text" name="fullname" required>
            <label>Username</label>
            <input type="text" name="username" required>
            <label>Password</label>
            <input type="password" name="password" required>
            <div class="modal-actions">
                <button type="button" class="btn btn-cancel" onclick="closeAddTeacherModal()">Cancel</button>
                <button type="submit" class="btn btn-save">Add Teacher</button>
            </div>
        </form>
    </div>
</div>

<div id="confirmModal" class="modal">
    <div class="modal-content">
        <h2>Are you sure?</h2>
        <p id="confirmMessage"></p>
        <div class="modal-actions">
            <button class="btn btn-cancel" onclick="closeConfirmModal()">Cancel</button>
            <button id="confirmYesBtn" class="btn btn-delete">Yes, Proceed</button>
        </div>
    </div>
</div>

<div id="alertBox" class="alert-box"></div>

<script>
// ---------- UI ----------
function showSection(sec){
    document.querySelectorAll('.content-section').forEach(s=>s.style.display='none');
    document.getElementById(sec+'Section').style.display='block';
    if(sec==='users') loadUsers('teachers');
    if(sec==='sessions') loadSessions();
    if(sec==='reports') loadReports();
}
function logout(){window.location.href="../logout.php";}
function showAlert(msg,type='success'){
    const a=document.getElementById("alertBox"); a.innerText=msg;a.className='alert-box '+type;a.style.display='block';
    setTimeout(()=>a.style.display='none',2500);
}

// ---------- USERS ----------
function openAddTeacherModal(){document.getElementById("addTeacherModal").style.display='block';}
function closeAddTeacherModal(){document.getElementById("addTeacherModal").style.display='none';}

document.getElementById("addTeacherForm").addEventListener("submit",function(e){
    e.preventDefault();
    let fd=new FormData(this); fd.append('action','add_teacher');
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{
        if(res.success){closeAddTeacherModal();showAlert("Teacher added! Temp Pass:"+res.temp_pass);loadUsers('teachers');}
        else showAlert(res.message,'error');
    });
});

function loadUsers(filter='teachers'){
    let fd=new FormData(); fd.append('action','get_users'); fd.append('filter',filter); fd.append('csrf_token','<?php echo $csrfToken; ?>');
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{
        if(!res.success) return;
        let html=`<table class="data-table"><tr><th>Full Name</th><th>Username</th><th>Role</th><th>Actions</th></tr>`;
        res.data.forEach(u=>{html+=`<tr><td>${u.FullName}</td><td>${u.Username}</td><td>${u.Role}</td>
        <td><button class="btn-small" onclick="resetPassword(${u.UserID})">Reset</button>
        <button class="btn-small btn-delete" onclick="deleteUser(${u.UserID})">Delete</button></td></tr>`;});
        html+="</table>";
        document.getElementById("usersTable").innerHTML=html;
    });
}

function resetPassword(id){openConfirmModal("Reset password?",()=>{let fd=new FormData();fd.append('action','reset_user_password');fd.append('user_id',id);fd.append('csrf_token','<?php echo $csrfToken; ?>'); fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{if(res.success) showAlert("Temp password: "+res.temp_pass); else showAlert(res.message,'error');});});}
function deleteUser(id){openConfirmModal("Delete user?",()=>{let fd=new FormData();fd.append('action','delete_user');fd.append('user_id',id);fd.append('csrf_token','<?php echo $csrfToken; ?>');fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{if(res.success){showAlert("Deleted");loadUsers('teachers');}else showAlert(res.message,'error');});});}

// ---------- CONFIRM MODAL ----------
function openConfirmModal(msg,callback){document.getElementById('confirmMessage').innerText=msg;document.getElementById('confirmModal').style.display='block';document.getElementById('confirmYesBtn').onclick=function(){callback();closeConfirmModal();};}
function closeConfirmModal(){document.getElementById('confirmModal').style.display='none';}

// ---------- SESSIONS ----------
function loadSessions(){
    let lab=document.getElementById('filterLab').value;
    let subject=document.getElementById('filterSubject').value;
    let date=document.getElementById('filterDate').value;
    let fd=new FormData(); fd.append('action','get_sessions'); fd.append('filter_lab',lab); fd.append('filter_subject',subject); fd.append('filter_date',date); fd.append('csrf_token','<?php echo $csrfToken; ?>');
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{
        if(!res.success)return;
        let html='<table class="data-table"><tr><th>Teacher</th><th>Lab</th><th>Subject</th><th>Date</th><th>Time</th><th>Status</th></tr>';
        res.data.forEach(s=>{html+=`<tr><td>${s.UserName}</td><td>${s.LabName}</td><td>${s.Subject}</td><td>${s.Date}</td><td>${s.StartTime}-${s.EndTime}</td><td>${s.Status}</td></tr>`;});
        html+='</table>'; document.getElementById('sessionsTable').innerHTML=html;
    });
}
function resetSessionFilters(){document.getElementById('filterLab').value='';document.getElementById('filterSubject').value='';document.getElementById('filterDate').value='';loadSessions();}

// ---------- REPORTS ----------
function loadReports(){
    let status=document.getElementById('filterReportStatus').value;
    let lab=document.getElementById('filterReportLab').value;
    let fd=new FormData(); fd.append('action','get_reports'); fd.append('filter_status',status); fd.append('csrf_token','<?php echo $csrfToken; ?>');
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{
        if(!res.success) return;
        let html='';
        res.data.forEach(rpt=>{if(lab && rpt.LabName!==lab) return;
            html+=`<div class="report-card"><h3>${rpt.ComputerName} - ${rpt.LabName}</h3><p>${rpt.Description}</p>
            <span>Status: ${rpt.Status}</span><span>Reported by: ${rpt.TeacherName}</span><span>Date: ${rpt.DateReported}</span></div>`;
        });
        if(!html) html="<p>No reports found.</p>"; document.getElementById('reportsContent').innerHTML=html;
    });
}
function resetReportFilters(){document.getElementById('filterReportStatus').value='all';document.getElementById('filterReportLab').value='';loadReports();}

// ---------- DASHBOARD STATS ----------
function loadStats(){
    let fd=new FormData(); fd.append('action','get_stats'); fd.append('csrf_token','<?php echo $csrfToken; ?>');
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{
        if(res.success){
            document.getElementById('totalUsers').innerText=res.stats.totalUsers;
            document.getElementById('totalTeachers').innerText=res.stats.totalTeachers;
            document.getElementById('totalStudents').innerText=res.stats.totalStudents;
            document.getElementById('totalLabs').innerText=res.stats.totalLabs;
        }
    });
}
loadStats();
</script>
</body>
</html>

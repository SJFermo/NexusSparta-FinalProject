<?php
session_start();
require_once '../config.php';
require_once '../check_session.php';

// Only Admin can access
if ($_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Users</title>
    <link rel="stylesheet" href="../style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <h1>Manage Users</h1>

    <button id="addUserBtn">➕ Add User</button>

    <table border="1" width="100%" id="usersTable" style="margin-top:20px;">
        <thead>
            <tr>
                <th>UserID</th>
                <th>Full Name</th>
                <th>Username</th>
                <th>Role</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>

    <!-- Modal -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>

            <h2 id="modalTitle">Add User</h2>

            <form id="userForm">
                <input type="hidden" name="UserID" id="UserID">

                <label>Full Name:</label>
                <input type="text" name="FullName" id="FullName" required>

                <label>Username:</label>
                <input type="text" name="Username" id="Username" required>

                <label>Password (leave blank if not changing):</label>
                <input type="password" name="Password" id="Password">

                <label>Role:</label>
                <select name="Role" id="Role" required>
                    <option value="Student">Student</option>
                    <option value="Teacher">Teacher</option>
                    <option value="Admin">Admin</option>
                </select>

                <button type="submit" id="saveUserBtn">Save</button>
            </form>
        </div>
    </div>

<script>
// Load all users
function loadUsers() {
    fetch("manage_users_api.php?action=get_all")
    .then(res => res.json())
    .then(data => {
        let tbody = document.querySelector("#usersTable tbody");
        tbody.innerHTML = "";

        data.forEach(user => {
            tbody.innerHTML += `
                <tr>
                    <td>${user.UserID}</td>
                    <td>${user.FullName}</td>
                    <td>${user.Username}</td>
                    <td>${user.Role}</td>
                    <td>${user.CreatedAt}</td>
                    <td>
                        <button onclick="editUser(${user.UserID})">Edit</button>
                        <button onclick="deleteUser(${user.UserID})" style="color:red;">Delete</button>
                    </td>
                </tr>
            `;
        });
    });
}

loadUsers();

// Modal behavior
let modal = document.getElementById("userModal");
let addBtn = document.getElementById("addUserBtn");
let closeBtn = document.querySelector(".close");

addBtn.onclick = () => {
    modal.style.display = "block";
    document.getElementById("userForm").reset();
    document.getElementById("UserID").value = "";
    document.getElementById("modalTitle").innerText = "Add User";
}

closeBtn.onclick = () => { modal.style.display = "none"; }

// EDIT USER
function editUser(id) {
    fetch("manage_users_api.php?action=get&id=" + id)
    .then(res => res.json())
    .then(user => {
        modal.style.display = "block";
        document.getElementById("modalTitle").innerText = "Edit User";
        document.getElementById("UserID").value = user.UserID;
        document.getElementById("FullName").value = user.FullName;
        document.getElementById("Username").value = user.Username;
        document.getElementById("Role").value = user.Role;
    });
}

// DELETE USER
function deleteUser(id) {
    Swal.fire({
        title: "Delete this user?",
        icon: "warning",
        showCancelButton: true
    }).then((result) => {
        if (result.isConfirmed) {
            fetch("manage_users_api.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ action: "delete", UserID: id })
            })
            .then(res => res.json())
            .then(response => {
                Swal.fire("Deleted!", "", "success");
                loadUsers();
            });
        }
    });
}

// SUBMIT FORM (Add & Edit)
document.getElementById("userForm").onsubmit = function(e) {
    e.preventDefault();

    let formData = new FormData(this);

    fetch("manage_users_api.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(response => {
        Swal.fire(response.message, "", "success");
        modal.style.display = "none";
        loadUsers();
    });
}
</script>

<style>
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:#00000088;}
.modal-content{background:white;padding:20px;width:400px;margin:10% auto;border-radius:4px;}
.close{float:right;font-size:25px;cursor:pointer;}
</style>

</body>
</html>

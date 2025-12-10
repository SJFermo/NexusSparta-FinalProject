/* =====================================================
   ADMIN DASHBOARD JAVASCRIPT
   Modular, clean, and fully handles Users, Sessions, Reports, Stats
===================================================== */

const csrfToken = document.querySelector('input[name="csrf_token"]').value;

/* =====================================================
   UTILITY FUNCTIONS
===================================================== */
function showAlert(message, type = "success") {
    const alertBox = document.getElementById("alertBox");
    alertBox.innerText = message;
    alertBox.className = "alert-box " + type;
    alertBox.style.display = "block";
    setTimeout(() => { alertBox.style.display = "none"; }, 2500);
}

function fetchPost(action, data = {}) {
    data.csrf_token = csrfToken;
    data.action = action;
    const formData = new FormData();
    for (const key in data) formData.append(key, data[key]);
    return fetch("", { method: "POST", body: formData }).then(r => r.json());
}

/* =====================================================
   SECTION NAVIGATION
===================================================== */
function showSection(section) {
    document.querySelectorAll('.content-section').forEach(s => s.style.display = "none");
    const sec = document.getElementById(section + "Section");
    if (sec) sec.style.display = "block";

    // Auto-load section content
    if (section === "users") Users.load("teachers");
    if (section === "sessions") Sessions.load();
    if (section === "reports") Reports.filter("all");
}

/* =====================================================
   LOGOUT
===================================================== */
function logout() { window.location.href = "../logout.php"; }

/* =====================================================
   USERS MODULE
===================================================== */
const Users = (() => {

    function load(filter = "teachers") {
        fetchPost("get_users", { filter }).then(res => {
            if (!res.success) return;
            const tableHTML = `
                <table class="data-table">
                    <tr>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                    ${res.data.map(u => `
                        <tr>
                            <td>${u.FullName}</td>
                            <td>${u.Username}</td>
                            <td>${u.Role}</td>
                            <td>
                                <button class="btn-small" onclick="Users.resetPassword(${u.UserID})">Reset Password</button>
                                <button class="btn-small btn-delete" onclick="Users.delete(${u.UserID})">Delete</button>
                            </td>
                        </tr>
                    `).join('')}
                </table>`;
            document.getElementById("usersTable").innerHTML = tableHTML;
        });
    }

    function resetPassword(userId) {
        Modals.confirm("Reset password for this user?", () => {
            fetchPost("reset_user_password", { user_id: userId }).then(res => {
                if (res.success) showAlert("New Password: " + res.temp_pass);
                else showAlert(res.message, "error");
            });
        });
    }

    function deleteUser(userId) {
        Modals.confirm("Delete this user permanently?", () => {
            fetchPost("delete_user", { user_id: userId }).then(res => {
                if (res.success) { showAlert("User deleted!"); load("all"); }
                else showAlert(res.message, "error");
            });
        });
    }

    function openAddModal() { document.getElementById("addTeacherModal").style.display = "block"; }
    function closeAddModal() { document.getElementById("addTeacherModal").style.display = "none"; }

    document.getElementById("addTeacherForm").addEventListener("submit", function (e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append("action", "add_teacher");
        fetch("", { method: "POST", body: formData })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    closeAddModal();
                    showAlert("Teacher added! Temp Password: " + res.temp_pass);
                    load("teachers");
                } else showAlert(res.message, "error");
            });
    });

    return { load, resetPassword, delete: deleteUser, openAddModal, closeAddModal };
})();

/* =====================================================
   SESSIONS MODULE
===================================================== */
const Sessions = (() => {
    function load() {
        const lab = document.getElementById("filterLab").value;
        const subject = document.getElementById("filterSubject").value;
        const date = document.getElementById("filterDate").value;

        fetchPost("get_sessions", { filter_lab: lab, filter_subject: subject, filter_date: date })
            .then(res => {
                if (!res.success) return;
                const tableHTML = `
                    <table class="data-table">
                        <tr>
                            <th>Teacher</th><th>Lab</th><th>Date</th><th>Subject</th>
                            <th>Start</th><th>End</th><th>Status</th>
                        </tr>
                        ${res.data.map(s => `
                            <tr>
                                <td>${s.UserName}</td>
                                <td>${s.LabName}</td>
                                <td>${s.Date}</td>
                                <td>${s.Subject}</td>
                                <td>${s.StartTime}</td>
                                <td>${s.EndTime}</td>
                                <td>${s.Status}</td>
                            </tr>
                        `).join('')}
                    </table>`;
                document.getElementById("sessionsTable").innerHTML = tableHTML;
            });
    }

    function resetFilters() {
        document.getElementById("filterLab").value = "";
        document.getElementById("filterSubject").value = "";
        document.getElementById("filterDate").value = "";
        load();
    }

    return { load, resetFilters };
})();

/* =====================================================
   REPORTS MODULE
===================================================== */
const Reports = (() => {
    function filter(status) {
        document.querySelectorAll(".filter-btn").forEach(btn => btn.classList.remove("active"));
        event.target.classList.add("active");

        fetchPost("get_reports", { filter_status: status })
            .then(res => {
                if (!res.success) return;
                const html = res.data.map(r => `
                    <div class="report-card">
                        <h3>${r.ComputerName} - ${r.LabName}</h3>
                        <p>${r.Description}</p>
                        <span>Status: ${r.Status}</span>
                        <span>Reported by: ${r.TeacherName}</span>
                    </div>
                `).join('');
                document.getElementById("reportsContent").innerHTML = html;
            });
    }

    return { filter };
})();

/* =====================================================
   MODALS MODULE
===================================================== */
const Modals = (() => {
    function confirm(message, yesCallback) {
        const modal = document.getElementById("confirmModal");
        document.getElementById("confirmMessage").innerText = message;
        modal.style.display = "flex";
        document.getElementById("confirmYesBtn").onclick = () => {
            yesCallback();
            modal.style.display = "none";
        };
    }
    return { confirm };
})();

/* =====================================================
   DASHBOARD STATS
===================================================== */
function loadStats() {
    fetchPost("get_stats").then(res => {
        if (!res.success) return;
        document.getElementById("totalUsers").innerText = res.stats.totalUsers;
        document.getElementById("totalTeachers").innerText = res.stats.totalTeachers;
        document.getElementById("totalStudents").innerText = res.stats.totalStudents;
        document.getElementById("totalLabs").innerText = res.stats.totalLabs;
    });
}

/* =====================================================
   INITIAL LOAD
===================================================== */
loadStats();

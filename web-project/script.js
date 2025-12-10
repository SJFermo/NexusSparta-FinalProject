// script.js

document.addEventListener('DOMContentLoaded', function() {

    // ====== LOGIN ======
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const usernameEl = document.getElementById('login-username');
            const passwordEl = document.getElementById('login-password');

            if (!usernameEl || !passwordEl) {
                alert('Form elements not found');
                return;
            }

            const username = usernameEl.value.trim();
            const password = passwordEl.value.trim();

            if (!username || !password) {
                alert('Please enter username and password');
                return;
            }

            fetch('login.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `username=${encodeURIComponent(username)}&password=${encodeURIComponent(password)}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    console.log('Login success', data);
                    // Redirect by role
                    if (data.role === 'Admin') window.location = 'dashboards/admin_dashboard.php';
                    else if (data.role === 'Teacher') window.location = 'dashboards/teacher_dashboard.php';
                    else window.location = 'dashboards/student_dashboard.php';
                } else {
                    alert('Login failed: ' + data.message);
                }
            })
            .catch(err => {
                console.error('Login error:', err);
                alert('An error occurred. Please try again.');
            });
        });
    }

    // ====== REGISTRATION ======
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const fullnameEl = document.getElementById('register-fullname');
            const usernameEl = document.getElementById('register-username');
            const passwordEl = document.getElementById('register-password');
            const srcodeEl = document.getElementById('register-srcode');

            if (!fullnameEl || !usernameEl || !passwordEl) {
                alert('Form elements not found');
                return;
            }

            const fullname = fullnameEl.value.trim();
            const username = usernameEl.value.trim();
            const password = passwordEl.value.trim();
            const srcode = srcodeEl ? srcodeEl.value.trim() : null;

            if (!fullname || !username || !password) {
                alert('Please fill all required fields');
                return;
            }

            const role = 'Student'; // registration form only allows students

            const data = { fullname, username, password, role };
            if (srcode) data.srcode = srcode;

            fetch('register.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('Registration successful! You can now log in.');
                    registerForm.reset();
                    // Switch to login form instead of redirecting
                    document.querySelector('.container').classList.remove('active');
                } else {
                    alert('Registration failed: ' + data.message);
                }
            })
            .catch(err => {
                console.error('Registration error:', err);
                alert('An error occurred. Please try again.');
            });
        });
    }

    // ====== TOGGLE BETWEEN LOGIN AND REGISTER ======
    const registerBtn = document.querySelector('.register-btn');
    const loginBtn = document.querySelector('.login-btn');
    const container = document.querySelector('.container');

    if (registerBtn) {
        registerBtn.addEventListener('click', function() {
            container.classList.add('active');
        });
    }

    if (loginBtn) {
        loginBtn.addEventListener('click', function() {
            container.classList.remove('active');
        });
    }

});
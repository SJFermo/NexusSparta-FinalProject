<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Computer Reports</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        select { margin-right: 10px; }
        .filter-container { margin-bottom: 10px; }
    </style>
</head>
<body>
    <h1>Admin Computer Reports</h1>

    <div class="filter-container">
        <label>Status:
            <select id="statusFilter">
                <option value="">All</option>
                <option value="Pending">Pending</option>
                <option value="In Progress">In Progress</option>
                <option value="Resolved">Resolved</option>
                <option value="Closed">Closed</option>
            </select>
        </label>

        <label>Lab:
            <select id="labFilter">
                <option value="">All</option>
            </select>
        </label>

        <label>Teacher:
            <select id="teacherFilter">
                <option value="">All</option>
            </select>
        </label>

        <button id="applyFilter">Apply Filter</button>
    </div>

    <table>
        <thead>
            <tr>
                <th>Report ID</th>
                <th>Computer</th>
                <th>Lab</th>
                <th>Teacher</th>
                <th>Issue Type</th>
                <th>Description</th>
                <th>Status</th>
                <th>Reported Date</th>
                <th>Resolved Date</th>
                <th>Admin Notes</th>
            </tr>
        </thead>
        <tbody id="reportTableBody">
            <tr><td colspan="10">Loading...</td></tr>
        </tbody>
    </table>

    <script>
        const statusFilter = document.getElementById('statusFilter');
        const labFilter = document.getElementById('labFilter');
        const teacherFilter = document.getElementById('teacherFilter');
        const applyFilterBtn = document.getElementById('applyFilter');
        const reportTableBody = document.getElementById('reportTableBody');

        // Load Labs and Teachers for filters
        async function loadFilters() {
            // Load labs
            let labsResp = await fetch('../api/get_labs.php'); // you need a PHP file to return labs as JSON
            let labsData = await labsResp.json();
            labsData.forEach(lab => {
                let option = document.createElement('option');
                option.value = lab.LabID;
                option.textContent = lab.LabName;
                labFilter.appendChild(option);
            });

            // Load teachers
            let teachersResp = await fetch('../api/get_teachers.php'); // you need a PHP file to return teachers as JSON
            let teachersData = await teachersResp.json();
            teachersData.forEach(teacher => {
                let option = document.createElement('option');
                option.value = teacher.TeacherID;
                option.textContent = teacher.FullName;
                teacherFilter.appendChild(option);
            });
        }

        async function loadReports() {
            reportTableBody.innerHTML = '<tr><td colspan="10">Loading...</td></tr>';

            const params = new URLSearchParams();
            if (statusFilter.value) params.append('status', statusFilter.value);
            if (labFilter.value) params.append('lab', labFilter.value);
            if (teacherFilter.value) params.append('teacher', teacherFilter.value);

            let resp = await fetch(`admin_report.php?${params.toString()}`);
            let data = await resp.json();

            if (!data.success) {
                reportTableBody.innerHTML = `<tr><td colspan="10">Error: ${data.error}</td></tr>`;
                return;
            }

            if (data.data.length === 0) {
                reportTableBody.innerHTML = '<tr><td colspan="10">No reports found.</td></tr>';
                return;
            }

            reportTableBody.innerHTML = '';
            data.data.forEach(report => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${report.ReportID}</td>
                    <td>${report.PC_Name}</td>
                    <td>${report.LabName}</td>
                    <td>${report.TeacherName}</td>
                    <td>${report.IssueType}</td>
                    <td>${report.Description}</td>
                    <td>${report.Status}</td>
                    <td>${report.ReportDate}</td>
                    <td>${report.ResolvedDate || '-'}</td>
                    <td>${report.AdminNotes || '-'}</td>
                `;
                reportTableBody.appendChild(row);
            });
        }

        applyFilterBtn.addEventListener('click', loadReports);

        // Initial load
        loadFilters().then(loadReports);
    </script>
</body>
</html>

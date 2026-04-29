<?php
require 'db.php';

// 1. JOIN Query to display employee data combined with department and position names
$sql_all = "SELECT e.employee_id, e.name, e.email, e.salary, d.department_name, p.position_name 
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.department_id
            LEFT JOIN positions p ON e.position_id = p.position_id
            ORDER BY e.employee_id DESC";
$result_all = $conn->query($sql_all);

// 2. SUBQUERY to get employees whose salary is above the average salary
$sql_above_avg = "SELECT name, salary FROM employees WHERE salary > (SELECT AVG(salary) FROM employees)";
$result_above_avg = $conn->query($sql_above_avg);

// 3. Fetch all employees into JS array for Frontend logic simulation
$employees_array = [];
$result_for_js = $conn->query($sql_all);
if ($result_for_js && $result_for_js->num_rows > 0) {
    while($row = $result_for_js->fetch_assoc()) {
        $employees_array[] = [
            'id' => (int)$row['employee_id'],
            'name' => $row['name'],
            'salary' => (float)$row['salary']
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="card-title mb-4">Employee Management System</h2>
            <a href="add.php" class="btn btn-primary mb-3">Add New Employee</a>
            
            <h4 class="mt-2 mb-3">All Employees</h4>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Position</th>
                            <th>Salary</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result_all && $result_all->num_rows > 0): ?>
                            <?php while($row = $result_all->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['employee_id']); ?></td>
                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td>
                                        <?php if ($row['department_name']): ?>
                                            <span class="badge bg-info text-dark"><?php echo htmlspecialchars($row['department_name']); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($row['position_name']): ?>
                                            <span class="badge bg-warning text-dark"><?php echo htmlspecialchars($row['position_name']); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>$<?php echo number_format($row['salary'], 2); ?></td>
                                    <td>
                                        <a href="edit.php?id=<?php echo $row['employee_id']; ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                        <a href="delete.php?id=<?php echo $row['employee_id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this employee?');">Delete</a>
                                        <button class="btn btn-sm btn-info text-white" onclick="openAttendanceModal(<?php echo $row['employee_id']; ?>)">Attendance</button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center">No employees found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Salary Based on Attendance Card (NEW) -->
    <div class="card shadow-sm mb-5 border-success">
        <div class="card-header bg-success text-white">
            <h4 class="card-title mb-0">Salary Based on Attendance</h4>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Employee Name</th>
                            <th>Base Salary</th>
                            <th>Present Days</th>
                            <th>Late Days</th>
                            <th>Absent Days</th>
                            <th>Final Salary</th>
                        </tr>
                    </thead>
                    <tbody id="salaryTableBody">
                        <!-- Populated dynamically via JS -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-5">
        <div class="card-body">
            <h4 class="card-title mb-4">Employees Above Average Salary <small class="text-muted fs-6">(Subquery Example)</small></h4>
            <ul class="list-group">
                <?php if ($result_above_avg && $result_above_avg->num_rows > 0): ?>
                    <?php while($row = $result_above_avg->fetch_assoc()): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?php echo htmlspecialchars($row['name']); ?>
                            <span class="badge bg-success rounded-pill">$<?php echo number_format($row['salary'], 2); ?></span>
                        </li>
                    <?php endwhile; ?>
                <?php else: ?>
                    <li class="list-group-item text-muted">No employees found above average salary.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>
<!-- Attendance Modal -->
<div class="modal fade" id="attendanceModal" tabindex="-1" aria-labelledby="attendanceModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content border-info">
      <div class="modal-header bg-info text-white">
        <h5 class="modal-title fw-bold" id="attendanceModalLabel">Employee Attendance</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="attendanceForm">
            <input type="hidden" id="attEmployeeId">
            <div class="mb-3">
                <label for="attEmployeeName" class="form-label fw-bold">Employee Name</label>
                <input type="text" class="form-control bg-light" id="attEmployeeName" readonly>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="attDate" class="form-label fw-bold">Date</label>
                    <input type="date" class="form-control" id="attDate" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="attStatus" class="form-label fw-bold">Status</label>
                    <select class="form-select" id="attStatus" required>
                        <option value="">Select Status...</option>
                        <option value="Present">Present</option>
                        <option value="Late">Late</option>
                        <option value="Absent">Absent</option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="attCheckIn" class="form-label fw-bold">Check-in Time</label>
                    <input type="time" class="form-control" id="attCheckIn">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="attCheckOut" class="form-label fw-bold">Check-out Time</label>
                    <input type="time" class="form-control" id="attCheckOut">
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-bold shadow-sm">Submit Attendance</button>
        </form>
        <hr class="my-4">
        <h5 class="mb-3 fw-bold text-secondary">Attendance History</h5>
        <div class="table-responsive">
            <table class="table table-sm table-bordered table-striped" id="historyTable">
                <thead class="table-secondary">
                    <tr>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                    </tr>
                </thead>
                <tbody id="historyTableBody">
                    <!-- Populated dynamically via JS -->
                </tbody>
            </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// --- JS Frontend Logic ---
let employees = <?php echo json_encode($employees_array); ?>;
let attendanceRecords = {};

// Load existing records from localStorage if available
const storedAttendance = localStorage.getItem('attendanceRecords');
if (storedAttendance) {
    attendanceRecords = JSON.parse(storedAttendance);
}

// Initialize empty arrays for any new employees
employees.forEach(emp => { 
    if (!attendanceRecords[emp.id]) {
        attendanceRecords[emp.id] = []; 
    }
});

const modalElement = document.getElementById('attendanceModal');
const attendanceModal = new bootstrap.Modal(modalElement);

function getStatusBadge(status) {
    if(status === 'Present') return '<span class="badge bg-success">Present</span>';
    if(status === 'Late') return '<span class="badge bg-warning text-dark">Late</span>';
    if(status === 'Absent') return '<span class="badge bg-danger">Absent</span>';
    return '';
}

function renderSalaryTable() {
    const salTbody = document.getElementById('salaryTableBody');
    salTbody.innerHTML = '';
    
    employees.forEach(emp => {
        const records = attendanceRecords[emp.id] || [];
        let presentDays = 0, lateDays = 0, absentDays = 0;
        
        records.forEach(r => {
            if(r.status === 'Present') presentDays++;
            else if(r.status === 'Late') lateDays++;
            else if(r.status === 'Absent') absentDays++;
        });
        
        // Calculate based on 30 working days
        const dailySalary = emp.salary / 30;
        const finalSalary = (presentDays * dailySalary) + (lateDays * dailySalary * 0.9);
        
        const salTr = document.createElement('tr');
        salTr.innerHTML = `
            <td class="fw-semibold">${emp.name}</td>
            <td>$${emp.salary.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
            <td class="text-success fw-bold">${presentDays}</td>
            <td class="text-warning fw-bold">${lateDays}</td>
            <td class="text-danger fw-bold">${absentDays}</td>
            <td class="fw-bold text-success fs-5">$${finalSalary.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
        `;
        salTbody.appendChild(salTr);
    });
}

function renderHistoryTable(empId) {
    const tbody = document.getElementById('historyTableBody');
    tbody.innerHTML = '';
    const records = attendanceRecords[empId] || [];
    
    if (records.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">No attendance records found.</td></tr>';
        return;
    }
    
    const sorted = [...records].sort((a, b) => new Date(b.date) - new Date(a.date));
    
    sorted.forEach(r => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${r.date}</td>
            <td>${getStatusBadge(r.status)}</td>
            <td>${r.checkIn || '-'}</td>
            <td>${r.checkOut || '-'}</td>
        `;
        tbody.appendChild(tr);
    });
}

function openAttendanceModal(empId) {
    const emp = employees.find(e => e.id === empId);
    if(!emp) return;
    
    document.getElementById('attEmployeeId').value = emp.id;
    document.getElementById('attEmployeeName').value = emp.name;
    document.getElementById('attDate').value = new Date().toISOString().split('T')[0];
    document.getElementById('attStatus').value = '';
    document.getElementById('attCheckIn').value = '';
    document.getElementById('attCheckOut').value = '';
    
    renderHistoryTable(empId);
    attendanceModal.show();
}

document.getElementById('attendanceForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const empId = parseInt(document.getElementById('attEmployeeId').value);
    const date = document.getElementById('attDate').value;
    const status = document.getElementById('attStatus').value;
    const checkIn = document.getElementById('attCheckIn').value;
    const checkOut = document.getElementById('attCheckOut').value;
    
    const existingIndex = attendanceRecords[empId].findIndex(r => r.date === date);
    if (existingIndex >= 0) {
        attendanceRecords[empId][existingIndex] = { date, status, checkIn, checkOut };
    } else {
        attendanceRecords[empId].push({ date, status, checkIn, checkOut });
    }
    
    // Save to localStorage so data persists across page reloads
    localStorage.setItem('attendanceRecords', JSON.stringify(attendanceRecords));
    
    renderHistoryTable(empId);
    renderSalaryTable();
    
    const btn = this.querySelector('button[type="submit"]');
    const originalText = btn.innerText;
    btn.innerText = "Saved Successfully!";
    btn.classList.replace('btn-primary', 'btn-success');
    setTimeout(() => {
        btn.innerText = originalText;
        btn.classList.replace('btn-success', 'btn-primary');
    }, 1500);
});

document.addEventListener('DOMContentLoaded', () => {
    renderSalaryTable();
});
</script>
</body>
</html>

<?php
require 'db.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = $_GET['id'];

// Fetch employee details
$stmt = $conn->prepare("SELECT * FROM employees WHERE employee_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();

if (!$employee) {
    echo "Employee not found.";
    exit();
}

$departments = $conn->query("SELECT * FROM departments");
$positions = $conn->query("SELECT * FROM positions");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $salary = $_POST['salary'];
    $d_id = !empty($_POST['department_id']) ? $_POST['department_id'] : null;
    $p_id = !empty($_POST['position_id']) ? $_POST['position_id'] : null;

    $update_stmt = $conn->prepare("UPDATE employees SET name=?, email=?, salary=?, department_id=?, position_id=? WHERE employee_id=?");
    $update_stmt->bind_param("ssdiii", $name, $email, $salary, $d_id, $p_id, $id);
    
    if ($update_stmt->execute()) {
        header("Location: index.php");
        exit();
    } else {
        $error = "Error: " . $update_stmt->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Employee</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5" style="max-width: 600px;">
    <div class="card shadow-sm">
        <div class="card-body">
            <h2 class="card-title mb-4">Edit Employee</h2>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($employee['name']); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($employee['email']); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Salary ($)</label>
                    <input type="number" step="0.01" name="salary" class="form-control" value="<?php echo htmlspecialchars($employee['salary']); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">-- Select Department --</option>
                        <?php while($row = $departments->fetch_assoc()): ?>
                            <option value="<?php echo $row['department_id']; ?>" <?php echo ($employee['department_id'] == $row['department_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($row['department_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Position</label>
                    <select name="position_id" class="form-select">
                        <option value="">-- Select Position --</option>
                        <?php while($row = $positions->fetch_assoc()): ?>
                            <option value="<?php echo $row['position_id']; ?>" <?php echo ($employee['position_id'] == $row['position_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($row['position_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="d-flex justify-content-between mt-4">
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-success">Update Employee</button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>

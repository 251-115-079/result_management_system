<?php
session_start();
include 'db_connect.php';

$error = "";
$success = "";

$departments = mysqli_query($conn, "SELECT department_id, department_name FROM departments ORDER BY department_name ASC");

if (isset($_POST['save_student'])) {

    $student_id = trim($_POST['student_id']);
    $student_name = trim($_POST['student_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $department_id = (int)$_POST['department_id'];

    $stmt = $conn->prepare(
        "INSERT INTO students (student_id, name, email, phone, department_id)
         VALUES (?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "ssssi",
        $student_id,
        $student_name,
        $email,
        $phone,
        $department_id
    );

    if ($stmt->execute()) {

        $password = $student_id;

        $login = $conn->prepare(
            "INSERT INTO student_login (student_id, password) VALUES (?, ?)"
        );
        $login->bind_param("ss", $student_id, $password);
        $login->execute();
        $login->close();

        $success = "Student Added Successfully";

    } else {
        $error = "Error: " . $stmt->error;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Student - Metropolitan University</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
:root {
    --sidebar-bg: #112240;
    --primary-blue: #0d6efd;
    --body-bg: #f3f6f9;
}
body {
    font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    background-color: var(--body-bg);
    margin: 0;
}
.sidebar {
    width: 260px;
    height: 100vh;
    background-color: var(--sidebar-bg);
    position: fixed;
    top: 0;
    left: 0;
    padding-top: 20px;
    z-index: 1000;
}
.sidebar-brand {
    padding: 10px 24px;
    color: #fff;
    display: flex;
    align-items: center;
    gap: 12px;
}
.sidebar-menu {
    list-style: none;
    padding: 20px 12px;
    margin: 0;
}
.sidebar-menu li a {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 12px 16px;
    color: #a2b4c7;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 500;
    transition: 0.3s;
    margin-bottom: 5px;
}
.sidebar-menu li a:hover,
.sidebar-menu li.active > a {
    background-color: var(--primary-blue);
    color: #fff;
}
.menu-label {
    padding: 10px 24px;
    color: #506784;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 600;
}
.main-content {
    margin-left: 260px;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}
.topbar {
    background-color: #0b5ed7;
    color: white;
    padding: 15px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    height: 60px;
}
.wrapper {
    padding: 30px;
    flex: 1;
}
.form-card {
    background: white;
    border-radius: 12px;
    padding: 30px;
    border: 1px solid #eef2f5;
    box-shadow: 0 4px 12px rgba(0,0,0,0.01);
    max-width: 700px;
    margin: 0 auto;
}
.form-control, .form-select {
    border-radius: 8px;
    padding: 10px 15px;
    border: 1px solid #ced4da;
    font-size: 14px;
}
.form-control:focus, .form-select:focus {
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.15);
}
.form-label {
    font-weight: 600;
    color: #495057;
    font-size: 14px;
    margin-bottom: 8px;
}
</style>
</head>

<body>

<div class="sidebar">
    <div class="sidebar-brand">
        <i class="fa-solid fa-graduation-cap text-white fs-3 bg-primary p-2 rounded-circle"></i>
        <div>
            <h6 class="m-0 fw-bold text-white">Metropolitan</h6>
            <small style="font-size: 11px; color: #788ba8;">University</small>
        </div>
    </div>

    <div class="menu-label mt-4">Main Menu</div>
    <ul class="sidebar-menu">
        <li><a href="admin_dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a></li>
        <li class="active"><a href="#" onclick="history.back(); return false;"><i class="fa-solid fa-user-plus"></i> Add Student</a></li>
        <li><a href="index.php" style="color: #ff6b6b;"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">

    <div class="topbar">
        <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-bars fs-5"></i>
            <h5 class="m-0 fw-semibold" style="font-size: 16px;">Student Result Management System</h5>
        </div>
        <span class="fw-medium text-white">Admin</span>
    </div>

    <div class="wrapper">

        <div class="mb-4 text-center">
            <h3 class="fw-bold m-0 text-dark">Add New Student</h3>
            <p class="text-muted small">Fill up the information below to register a student</p>
        </div>

        <div class="form-card">

            <?php if ($success != ""): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if ($error != ""): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Student ID</label>
                    <input type="text" name="student_id" class="form-control" placeholder="e.g. 251-115-051" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Student Name</label>
                    <input type="text" name="student_name" class="form-control" placeholder="Enter Student Name" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="Enter Email Address" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="form-control" placeholder="Enter Phone Number" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Select Department</label>
                    <select name="department_id" class="form-select" required>
                        <option value="">-- Select Department --</option>

                        <?php if ($departments): ?>
                            <?php while ($dept = mysqli_fetch_assoc($departments)): ?>
                                <option value="<?php echo $dept['department_id']; ?>">
                                    <?php echo htmlspecialchars($dept['department_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>

                    </select>
                </div>

                <div class="text-end">
                    <button type="submit" name="save_student" class="btn btn-primary px-4 py-2 fw-semibold w-100" style="border-radius: 8px;">
                        <i class="fa-solid fa-user-plus me-2"></i> Save Student
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

</body>
</html>
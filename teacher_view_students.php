<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

$teacher_id = intval($_SESSION['teacher_id']);

// Get teacher's department
$teacher_sql = "SELECT department_id FROM teachers WHERE teacher_id = ?";
$teacher_stmt = $conn->prepare($teacher_sql);
$teacher_stmt->bind_param("i", $teacher_id);
$teacher_stmt->execute();
$teacher = $teacher_stmt->get_result()->fetch_assoc();

if (!$teacher) {
    die("Teacher information not found.");
}

$department_id = intval($teacher['department_id']);

// Search
$search = trim($_GET['search'] ?? '');

$sql = "SELECT s.student_id, s.name, s.email, s.phone,
               d.department_name
        FROM students s
        LEFT JOIN departments d ON s.department_id = d.department_id
        WHERE s.department_id = ?";

if ($search !== '') {
    $sql .= " AND (
        s.student_id LIKE ?
        OR s.name LIKE ?
        OR s.email LIKE ?
    )";
}

$sql .= " ORDER BY s.student_id";

$stmt = $conn->prepare($sql);

if ($search !== '') {
    $search_value = "%{$search}%";
    $stmt->bind_param(
        "isss",
        $department_id,
        $search_value,
        $search_value,
        $search_value
    );
} else {
    $stmt->bind_param("i", $department_id);
}

$stmt->execute();
$students = $stmt->get_result();
$total_students = $students->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Students - Metropolitan University</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Segoe UI', Roboto, Arial, sans-serif;
            background: #f3f6f9;
            margin: 0;
        }

        .sidebar {
            width: 260px;
            height: 100vh;
            background: #112240;
            position: fixed;
            top: 0;
            left: 0;
            padding-top: 20px;
        }

        .sidebar-brand {
            padding: 10px 24px;
            color: white;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 12px;
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 16px;
            color: #a2b4c7;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 5px;
        }

        .sidebar-menu li a:hover,
        .sidebar-menu li.active a {
            background: #0d6efd;
            color: white;
        }

        .menu-label {
            padding: 10px 24px;
            color: #506784;
            font-size: 11px;
            text-transform: uppercase;
        }

        .main-content {
            margin-left: 260px;
            min-height: 100vh;
        }

        .topbar {
            background: #0b5ed7;
            color: white;
            padding: 15px 30px;
            height: 60px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .wrapper {
            padding: 30px;
        }

        .table-card {
            background: white;
            border-radius: 14px;
            padding: 25px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
        }

        .table th {
            background: #f1f5f9;
            white-space: nowrap;
        }

        @media(max-width: 768px) {
            .sidebar {
                width: 70px;
            }

            .sidebar-brand div,
            .menu-label,
            .sidebar-menu li a {
                font-size: 0;
            }

            .sidebar-menu li a i {
                font-size: 18px;
            }

            .main-content {
                margin-left: 70px;
            }

            .wrapper {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">
    <div class="sidebar-brand">
        <i class="fa-solid fa-graduation-cap text-white fs-3 bg-primary p-2 rounded-circle"></i>
        <div>
            <h6 class="m-0 fw-bold">Metropolitan</h6>
            <small style="font-size:11px;color:#788ba8;">University</small>
        </div>
    </div>

    <div class="menu-label mt-4">Main Menu</div>

    <ul class="sidebar-menu">
        <li><a href="teacher_dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a></li>
        <li class="active"><a href="teacher_view_students.php"><i class="fa-solid fa-users"></i> View Students</a></li>
        <li><a href="teacher_view_courses.php"><i class="fa-solid fa-book"></i> My Courses</a></li>
        <li><a href="teacher_add_result.php"><i class="fa-solid fa-file-circle-plus"></i> Add Result</a></li>
        <li><a href="teacher_edit_result.php"><i class="fa-solid fa-pen-to-square"></i> Edit Result</a></li>
        <li><a href="teacher_view_result.php"><i class="fa-solid fa-eye"></i> View Results</a></li>
        <li class="mt-4"><a href="teacher_logout.php" style="color:#ff6b6b;"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">

    <div class="topbar">
        <h5 class="m-0 fw-semibold" style="font-size:16px;">
            Student Result Management System
        </h5>

        <span><?= htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher') ?></span>
    </div>

    <div class="wrapper">

        <div class="mb-4">
            <h3 class="fw-bold">View Students</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small">
                    <li class="breadcrumb-item">
                        <a href="teacher_dashboard.php">Home</a>
                    </li>
                    <li class="breadcrumb-item active">View Students</li>
                </ol>
            </nav>
        </div>

        <div class="table-card">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

                <div>
                    <h5 class="fw-bold mb-1">Student List</h5>
                    <small class="text-muted">
                        Total Students: <?= $total_students ?>
                    </small>
                </div>

                <form method="GET" class="d-flex gap-2">
                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search student..."
                        value="<?= htmlspecialchars($search) ?>"
                    >

                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-search"></i> Search
                    </button>

                    <a href="teacher_view_students.php" class="btn btn-secondary">
                        Reset
                    </a>
                </form>

            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">

                    <thead>
                        <tr>
                            <th>SL</th>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Department</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($total_students > 0): ?>

                        <?php $sl = 1; ?>

                        <?php while ($row = $students->fetch_assoc()): ?>

                            <tr>
                                <td><?= $sl++ ?></td>

                                <td><?= htmlspecialchars($row['student_id']) ?></td>

                                <td><?= htmlspecialchars($row['name']) ?></td>

                                <td><?= htmlspecialchars($row['email'] ?? '') ?></td>

                                <td><?= htmlspecialchars($row['phone'] ?? '') ?></td>

                                <td><?= htmlspecialchars($row['department_name'] ?? '') ?></td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                No students found in your department.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>

        </div>

    </div>
</div>

</body>
</html>
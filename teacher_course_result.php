<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

$teacher_id = intval($_SESSION['teacher_id']);
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

if ($course_id <= 0) {
    die("Invalid course selected.");
}

// Check course ownership
$check = $conn->prepare("
    SELECT c.course_id, c.course_code, c.course_name, c.credit,
           sem.semester_name, sem.year
    FROM teacher_courses tc
    JOIN courses c ON tc.course_id = c.course_id
    LEFT JOIN semesters sem ON c.semester_id = sem.semester_id
    WHERE tc.teacher_id = ? AND c.course_id = ?
");

$check->bind_param("ii", $teacher_id, $course_id);
$check->execute();
$course = $check->get_result()->fetch_assoc();

if (!$course) {
    die("You are not authorized to view this course.");
}

// Get course results
$sql = "
    SELECT
        s.student_id,
        s.name AS student_name,
        s.email,
        s.phone,
        r.result_id,
        r.marks,
        r.grade,
        r.grade_point
    FROM enrollments e
    JOIN students s ON e.student_id = s.student_id
    LEFT JOIN results r ON e.enrollment_id = r.enrollment_id
    WHERE e.course_id = ?
    ORDER BY s.student_id
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $course_id);
$stmt->execute();
$results = $stmt->get_result();

$total_students = $results->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Results - Metropolitan University</title>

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

        .info-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            border: 1px solid #eef2f5;
            height: 100%;
        }

        .table-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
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
        <li><a href="teacher_view_students.php"><i class="fa-solid fa-users"></i> View Students</a></li>
        <li><a href="teacher_view_courses.php"><i class="fa-solid fa-book"></i> My Courses</a></li>
        <li><a href="teacher_add_result.php"><i class="fa-solid fa-file-circle-plus"></i> Add Result</a></li>
        <li><a href="teacher_edit_result.php"><i class="fa-solid fa-pen-to-square"></i> Edit Result</a></li>
        <li class="active"><a href="teacher_view_result.php"><i class="fa-solid fa-eye"></i> View Results</a></li>
        <li class="mt-4"><a href="teacher_logout.php" style="color:#ff6b6b;"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">

    <div class="topbar">
        <h5 class="m-0 fw-semibold" style="font-size:16px;">
            Student Result Management System
        </h5>

        <span>
            <?= htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher') ?>
        </span>
    </div>

    <div class="wrapper">

        <div class="mb-4">
            <h3 class="fw-bold">Course Results</h3>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small">
                    <li class="breadcrumb-item">
                        <a href="teacher_dashboard.php">Home</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="teacher_view_result.php">View Results</a>
                    </li>
                    <li class="breadcrumb-item active">Course Results</li>
                </ol>
            </nav>
        </div>

        <div class="info-card mb-4">
            <h5 class="fw-bold text-primary">
                <?= htmlspecialchars($course['course_code']) ?>
            </h5>

            <h4><?= htmlspecialchars($course['course_name']) ?></h4>

            <div class="text-muted mt-2">
                Credit: <?= htmlspecialchars($course['credit']) ?>
                |
                Semester: <?= htmlspecialchars($course['semester_name'] ?? 'N/A') ?>
                |
                Year: <?= htmlspecialchars($course['year'] ?? 'N/A') ?>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="info-card">
                    <div class="text-muted">Total Students</div>
                    <h3 class="fw-bold text-primary"><?= $total_students ?></h3>
                </div>
            </div>

            <div class="col-md-4">
                <div class="info-card">
                    <div class="text-muted">Results Published</div>
                    <h3 class="fw-bold text-success">
                        <?php
                        $published = 0;
                        $results->data_seek(0);
                        while ($r = $results->fetch_assoc()) {
                            if ($r['result_id'] !== null) {
                                $published++;
                            }
                        }
                        $results->data_seek(0);
                        echo $published;
                        ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="table-card">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold m-0">Student Result List</h5>

                <a href="teacher_view_result.php" class="btn btn-outline-primary btn-sm">
                    <i class="fa-solid fa-arrow-left"></i> Back
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead>
                        <tr>
                            <th>SL</th>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Email</th>
                            <th>Marks</th>
                            <th>Grade</th>
                            <th>Grade Point</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ($total_students > 0): ?>
                        <?php $sl = 1; ?>

                        <?php while ($row = $results->fetch_assoc()): ?>
                            <tr>
                                <td><?= $sl++ ?></td>
                                <td><?= htmlspecialchars($row['student_id']) ?></td>
                                <td><?= htmlspecialchars($row['student_name']) ?></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>

                                <td>
                                    <?= $row['marks'] !== null
                                        ? htmlspecialchars($row['marks'])
                                        : 'Not Published' ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['grade'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= $row['grade_point'] !== null
                                        ? htmlspecialchars($row['grade_point'])
                                        : '-' ?>
                                </td>

                                <td>
                                    <?php if ($row['result_id'] !== null): ?>
                                        <span class="badge bg-success">Published</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Pending</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted">
                                No students enrolled in this course.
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
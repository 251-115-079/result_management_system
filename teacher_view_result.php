<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

$teacher_id = intval($_SESSION['teacher_id']);

$sql = "SELECT 
            c.course_id,
            c.course_code,
            c.course_name,
            c.credit,
            sem.semester_name,
            sem.year,
            COUNT(DISTINCT r.result_id) AS total_results
        FROM teacher_courses tc
        JOIN courses c ON tc.course_id = c.course_id
        LEFT JOIN semesters sem ON c.semester_id = sem.semester_id
        LEFT JOIN enrollments e ON c.course_id = e.course_id
        LEFT JOIN results r ON e.enrollment_id = r.enrollment_id
        WHERE tc.teacher_id = ?
        GROUP BY c.course_id, c.course_code, c.course_name,
                 c.credit, sem.semester_name, sem.year
        ORDER BY sem.semester_id, c.course_code";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$courses = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Results - Metropolitan University</title>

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
        }

        .course-card {
            background: white;
            border-radius: 14px;
            padding: 30px 20px;
            border: 1px solid #eef2f5;
            box-shadow: 0 4px 12px rgba(0,0,0,0.02);
            text-align: center;
            transition: 0.3s;
            display: block;
            text-decoration: none;
            color: inherit;
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(13,110,253,0.1);
        }

        .course-icon {
            width: 65px;
            height: 65px;
            background: #e6f0ff;
            color: var(--primary-blue);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
            font-size: 24px;
        }

        .course-title {
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .info-alert-bar {
            background: white;
            border-left: 4px solid var(--primary-blue);
            padding: 15px 20px;
            border-radius: 8px;
            font-size: 14px;
            color: #495057;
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
            <h6 class="m-0 fw-bold text-white">Metropolitan</h6>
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
        <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-bars fs-5"></i>
            <h5 class="m-0 fw-semibold" style="font-size:16px;">
                Student Result Management System
            </h5>
        </div>

        <div class="d-flex align-items-center gap-2">
            <img src="https://ui-avatars.com/api/?name=Teacher&background=fff&color=0d6efd"
                 class="rounded-circle" width="35" alt="Profile">
            <span class="fw-medium text-white">
                <?= htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher') ?>
            </span>
        </div>
    </div>

    <div class="wrapper">

        <div class="mb-4">
            <h3 class="fw-bold m-0 text-dark">View Results</h3>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small mb-0 mt-1">
                    <li class="breadcrumb-item">
                        <a href="teacher_dashboard.php" class="text-decoration-none">Home</a>
                    </li>
                    <li class="breadcrumb-item active">View Results</li>
                </ol>
            </nav>
        </div>

        <div class="info-alert-bar mb-4">
            <i class="fa-solid fa-circle-info text-primary fs-5"></i>
            <span>Below are the courses assigned to you. Select a course to view its results.</span>
        </div>

        <div class="row g-4">

            <?php if ($courses && $courses->num_rows > 0): ?>

                <?php while ($course = $courses->fetch_assoc()): ?>

                    <div class="col-12 col-sm-6 col-xl-4">
                        <a href="teacher_course_result.php?course_id=<?= intval($course['course_id']) ?>"
                           class="course-card">

                            <div class="course-icon">
                                <i class="fa-solid fa-book-open"></i>
                            </div>

                            <div class="course-title">
                                <?= htmlspecialchars($course['course_code']) ?>
                            </div>

                            <div class="fw-semibold mb-2">
                                <?= htmlspecialchars($course['course_name']) ?>
                            </div>

                            <div class="text-muted small mb-2">
                                Semester: <?= htmlspecialchars($course['semester_name'] ?? 'N/A') ?>
                                (<?= htmlspecialchars($course['year'] ?? '') ?>)
                            </div>

                            <div class="text-muted small mb-3">
                                Credit: <?= htmlspecialchars($course['credit']) ?>
                                | Results: <?= intval($course['total_results']) ?>
                            </div>

                            <div class="text-primary fw-semibold small">
                                View Results <i class="fa-solid fa-arrow-right ms-1"></i>
                            </div>

                        </a>
                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="col-12">
                    <div class="alert alert-warning">
                        No courses have been assigned to you yet.
                    </div>
                </div>

            <?php endif; ?>

        </div>

    </div>
</div>

</body>
</html>
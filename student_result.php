<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

require_once 'db_connect.php';

$student_id = $_SESSION['student_id'];

// Student Information
$stmt = $conn->prepare("
    SELECT s.student_id, s.name, s.email, d.department_name
    FROM students s
    LEFT JOIN departments d ON s.department_id = d.department_id
    WHERE s.student_id = ?
");

$stmt->bind_param("s", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    session_unset();
    session_destroy();
    header("Location: student_login.php");
    exit();
}

// Student's Own Results
$stmt = $conn->prepare("
    SELECT
        sm.semester_id,
        sm.semester_name,
        c.course_code,
        c.course_name,
        c.credit,
        r.marks,
        r.grade,
        r.grade_point
    FROM enrollments e
    INNER JOIN results r ON e.enrollment_id = r.enrollment_id
    INNER JOIN courses c ON e.course_id = c.course_id
    INNER JOIN semesters sm ON e.semester_id = sm.semester_id
    WHERE e.student_id = ?
    ORDER BY sm.semester_id, c.course_code
");

$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();

$semesters = [];
$total_credit = 0;
$total_points = 0;

while ($row = $result->fetch_assoc()) {

    $sid = $row['semester_id'];

    if (!isset($semesters[$sid])) {
        $semesters[$sid] = [
            'name' => $row['semester_name'],
            'courses' => [],
            'credit' => 0,
            'points' => 0
        ];
    }

    $credit = (float)$row['credit'];
    $grade_point = (float)$row['grade_point'];

    $semesters[$sid]['courses'][] = $row;

    $semesters[$sid]['credit'] += $credit;
    $semesters[$sid]['points'] += ($credit * $grade_point);

    $total_credit += $credit;
    $total_points += ($credit * $grade_point);
}

$stmt->close();

// Semester GPA
foreach ($semesters as $sid => $semester) {
    $semesters[$sid]['gpa'] = $semester['credit'] > 0
        ? $semester['points'] / $semester['credit']
        : 0;
}

// Overall CGPA
$cgpa = $total_credit > 0
    ? $total_points / $total_credit
    : 0;

$student_name = $student['name'];
$department = $student['department_name'] ?? 'N/A';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Result</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --sidebar-bg: #001f3f;
            --primary-blue: #0d6efd;
            --body-bg: #f8f9fa;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--body-bg);
            margin: 0;
            padding: 0;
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

        .sidebar-brand .icon-container {
            width: 40px;
            height: 40px;
            background: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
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
            color: #b3c0ce;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
            margin-bottom: 5px;
        }

        .sidebar-menu li a:hover,
        .sidebar-menu li.active > a {
            background-color: var(--primary-blue);
            color: #fff;
        }

        .menu-label {
            padding: 10px 24px;
            color: #647b9c;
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
            background-color: var(--body-bg);
        }

        .topbar {
            background-color: var(--primary-blue);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            min-height: 60px;
        }

        .wrapper {
            padding: 40px;
            flex: 1;
        }

        .table-card {
            background: #fff;
            border-radius: 12px;
            border: 1px solid #eef2f5;
            box-shadow: 0 4px 12px rgba(0,0,0,0.02);
            padding: 25px;
            margin-top: 20px;
        }

        .table {
            width: 100%;
            margin-bottom: 0;
            border-collapse: collapse;
        }

        .table th {
            background-color: #f8f9fa;
            color: #495057;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
            padding: 15px;
            border-bottom: 2px solid #dee2e6;
            text-align: left;
        }

        .table td {
            padding: 15px;
            vertical-align: middle;
            font-size: 14px;
            color: #333;
            border-bottom: 1px solid #dee2e6;
            text-align: left;
        }

        .table-bordered th,
        .table-bordered td {
            border: 1px solid #dee2e6;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            padding: 8px 20px;
            border-radius: 6px;
            text-decoration: none;
        }

        .breadcrumb {
            display: flex;
            flex-wrap: wrap;
            padding: 0;
            margin-bottom: 1rem;
            list-style: none;
            gap: 5px;
            font-size: 14px;
        }

        .breadcrumb-item + .breadcrumb-item::before {
            content: "/";
            color: #6c757d;
            padding-right: 5px;
        }

        .breadcrumb-item a {
            text-decoration: none;
            color: var(--primary-blue);
        }

        .cgpa-box {
            background-color: #e8f4fd;
            border-left: 4px solid var(--primary-blue);
            padding: 15px;
            border-radius: 4px;
            margin-top: 20px;
            font-size: 16px;
            font-weight: 600;
            color: #0b5ed7;
        }

        .semester-title {
            color: #0d6efd;
            font-weight: 600;
            margin-bottom: 15px;
        }

        @media(max-width: 768px) {
            .sidebar {
                width: 200px;
            }

            .main-content {
                margin-left: 200px;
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
        <div class="icon-container">
            <i class="fa-solid fa-graduation-cap text-primary fs-4"></i>
        </div>

        <div>
            <h6 class="m-0 fw-bold text-white">Metropolitan</h6>
            <small style="font-size: 11px; color: #788ba8;">University</small>
        </div>
    </div>

    <div class="menu-label mt-4">Main Menu</div>

    <ul class="sidebar-menu">

        <li>
            <a href="student_dashboard.php">
                <i class="fa-solid fa-house"></i> Dashboard
            </a>
        </li>

        <li class="active">
            <a href="student_result.php">
                <i class="fa-solid fa-file-invoice"></i> View Results
            </a>
        </li>

        <li>
            <a href="student_logout.php">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
        </li>

    </ul>
</div>


<div class="main-content">

    <div class="topbar">

        <h5 class="m-0 fw-semibold">
            <i class="fa-solid fa-bars me-2"></i> Student Portal
        </h5>

        <div class="d-flex align-items-center gap-2">

            <img
                src="https://ui-avatars.com/api/?name=<?php echo urlencode($student_name); ?>&background=0061f2&color=fff"
                class="rounded-circle"
                width="35"
                alt="Profile">

            <span class="fw-medium text-white">
                <?php echo htmlspecialchars($student_name); ?>
            </span>

        </div>
    </div>


    <div class="wrapper">

        <div class="d-flex justify-content-between align-items-center mb-1">

            <h2 class="fw-bold m-0 text-dark" style="font-size: 28px;">
                Student Result
            </h2>

            <a href="student_dashboard.php" class="btn btn-outline-secondary btn-back">
                <i class="fa-solid fa-arrow-left"></i> Back
            </a>

        </div>


        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="student_dashboard.php">Home</a>
                </li>
                <li class="breadcrumb-item active" style="color: #6c757d;">
                    View Results
                </li>
            </ol>
        </nav>


        <div class="table-card">

            <h4 class="text-secondary mb-3" style="font-size: 18px; font-weight: 600;">
                Student Information
            </h4>

            <div class="row mb-3">

                <div class="col-md-4 mb-2">
                    <strong>Student ID:</strong>
                    <?php echo htmlspecialchars($student_id); ?>
                </div>

                <div class="col-md-4 mb-2">
                    <strong>Student Name:</strong>
                    <?php echo htmlspecialchars($student_name); ?>
                </div>

                <div class="col-md-4 mb-2">
                    <strong>Department:</strong>
                    <?php echo htmlspecialchars($department); ?>
                </div>

            </div>

            <hr>

            <?php if (!empty($semesters)) { ?>

                <?php foreach ($semesters as $semester) { ?>

                    <h5 class="semester-title mt-4">
                        <i class="fa-solid fa-book-open me-2"></i>
                        <?php echo htmlspecialchars($semester['name']); ?>
                    </h5>

                    <div class="table-responsive">

                        <table class="table table-bordered table-striped">

                            <thead>
                                <tr>
                                    <th>Course Code</th>
                                    <th>Course Name</th>
                                    <th>Credit</th>
                                    <th>Marks</th>
                                    <th>Grade</th>
                                    <th>Grade Point</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($semester['courses'] as $row) { ?>

                                    <tr>

                                        <td class="fw-semibold">
                                            <?php echo htmlspecialchars($row['course_code']); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row['course_name']); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row['credit']); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row['marks']); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row['grade']); ?>
                                        </td>

                                        <td>
                                            <?php echo number_format((float)$row['grade_point'], 2); ?>
                                        </td>

                                    </tr>

                                <?php } ?>

                            </tbody>

                        </table>

                    </div>

                    <div class="cgpa-box">
                        <?php echo htmlspecialchars($semester['name']); ?> GPA:
                        <?php echo number_format($semester['gpa'], 2); ?>
                    </div>

                <?php } ?>


                <div class="cgpa-box mt-4">
                    Overall CGPA:
                    <?php echo number_format($cgpa, 2); ?>
                </div>

            <?php } else { ?>

                <div class="alert alert-warning text-center mt-4">
                    No result data found for your account!
                </div>

            <?php } ?>

        </div>

    </div>


    <footer class="bg-white py-3 border-top mt-5 small text-muted">

        <div class="container-fluid px-4 d-flex justify-content-between flex-wrap gap-2">

            <span>
                © <?php echo date('Y'); ?> Metropolitan University
            </span>

            <span>All rights reserved.</span>

            <span>Student Result Management System</span>

        </div>

    </footer>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
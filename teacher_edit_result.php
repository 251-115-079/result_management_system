<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

$teacher_id = intval($_SESSION['teacher_id']);
$message = "";
$message_type = "";

// Update result
if (isset($_POST['update_result'])) {

    $result_id = intval($_POST['result_id'] ?? 0);
    $marks = trim($_POST['marks'] ?? '');

    if ($result_id <= 0 || $marks === '' ||
        !is_numeric($marks) || $marks < 0 || $marks > 100) {

        $message = "Please enter valid marks between 0 and 100.";
        $message_type = "danger";

    } else {

        // Verify result belongs to this teacher
        $check = $conn->prepare("
            SELECT r.result_id
            FROM results r
            JOIN enrollments e ON r.enrollment_id = e.enrollment_id
            JOIN teacher_courses tc ON e.course_id = tc.course_id
            WHERE r.result_id = ? AND tc.teacher_id = ?
        ");

        $check->bind_param("ii", $result_id, $teacher_id);
        $check->execute();

        if (!$check->get_result()->fetch_assoc()) {

            $message = "You are not authorized to edit this result.";
            $message_type = "danger";

        } else {

            $marks = floatval($marks);

            if ($marks >= 80) {
                $grade = "A+";
                $grade_point = 4.00;
            } elseif ($marks >= 75) {
                $grade = "A";
                $grade_point = 3.75;
            } elseif ($marks >= 70) {
                $grade = "A-";
                $grade_point = 3.50;
            } elseif ($marks >= 65) {
                $grade = "B+";
                $grade_point = 3.25;
            } elseif ($marks >= 60) {
                $grade = "B";
                $grade_point = 3.00;
            } elseif ($marks >= 55) {
                $grade = "B-";
                $grade_point = 2.75;
            } elseif ($marks >= 50) {
                $grade = "C+";
                $grade_point = 2.50;
            } elseif ($marks >= 45) {
                $grade = "C";
                $grade_point = 2.25;
            } elseif ($marks >= 40) {
                $grade = "D";
                $grade_point = 2.00;
            } else {
                $grade = "F";
                $grade_point = 0.00;
            }

            $update = $conn->prepare("
                UPDATE results
                SET marks = ?, grade = ?, grade_point = ?
                WHERE result_id = ?
            ");

            $update->bind_param(
                "dsdi",
                $marks,
                $grade,
                $grade_point,
                $result_id
            );

            if ($update->execute()) {
                $message = "Result updated successfully!";
                $message_type = "success";
            } else {
                $message = "Failed to update result.";
                $message_type = "danger";
            }
        }
    }
}

// Get only this teacher's results
$sql = "
    SELECT
        r.result_id,
        r.marks,
        r.grade,
        r.grade_point,
        s.student_id,
        s.name AS student_name,
        c.course_code,
        c.course_name,
        sem.semester_name
    FROM results r
    JOIN enrollments e ON r.enrollment_id = e.enrollment_id
    JOIN students s ON e.student_id = s.student_id
    JOIN courses c ON e.course_id = c.course_id
    JOIN teacher_courses tc ON c.course_id = tc.course_id
    LEFT JOIN semesters sem ON e.semester_id = sem.semester_id
    WHERE tc.teacher_id = ?
    ORDER BY r.result_id DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$results = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Result - Metropolitan University</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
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
            .sidebar { width: 70px; }
            .sidebar-brand div, .menu-label,
            .sidebar-menu li a { font-size: 0; }
            .sidebar-menu li a i { font-size: 18px; }
            .main-content { margin-left: 70px; }
            .wrapper { padding: 15px; }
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
        <li class="active"><a href="teacher_edit_result.php"><i class="fa-solid fa-pen-to-square"></i> Edit Result</a></li>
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
            <h3 class="fw-bold">Edit Result</h3>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small">
                    <li class="breadcrumb-item"><a href="teacher_dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active">Edit Result</li>
                </ol>
            </nav>
        </div>

        <?php if ($message !== ''): ?>
            <div class="alert alert-<?= htmlspecialchars($message_type) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="table-card">

            <h5 class="fw-bold mb-3">My Course Results</h5>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">

                    <thead>
                        <tr>
                            <th>SL</th>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Semester</th>
                            <th>Marks</th>
                            <th>Grade</th>
                            <th>Grade Point</th>
                            <th>Update Marks</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($results->num_rows > 0): ?>

                        <?php $sl = 1; ?>

                        <?php while ($row = $results->fetch_assoc()): ?>

                            <tr>
                                <td><?= $sl++ ?></td>

                                <td><?= htmlspecialchars($row['student_id']) ?></td>

                                <td><?= htmlspecialchars($row['student_name']) ?></td>

                                <td><?= htmlspecialchars($row['course_code']) ?></td>

                                <td><?= htmlspecialchars($row['course_name']) ?></td>

                                <td><?= htmlspecialchars($row['semester_name'] ?? 'N/A') ?></td>

                                <td><?= htmlspecialchars($row['marks']) ?></td>

                                <td><?= htmlspecialchars($row['grade']) ?></td>

                                <td><?= htmlspecialchars($row['grade_point']) ?></td>

                                <td>
                                    <form method="POST" class="d-flex gap-2">
                                        <input type="hidden" name="result_id"
                                               value="<?= intval($row['result_id']) ?>">

                                        <input type="number" name="marks"
                                               class="form-control form-control-sm"
                                               min="0" max="100" step="0.01"
                                               value="<?= htmlspecialchars($row['marks']) ?>"
                                               required style="width:90px;">

                                        <button type="submit" name="update_result"
                                                class="btn btn-sm btn-primary">
                                            <i class="fa-solid fa-save"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                No results found for your assigned courses.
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

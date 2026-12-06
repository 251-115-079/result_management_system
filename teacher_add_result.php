<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

$teacher_id = intval($_SESSION['teacher_id']);

// AJAX: Load students enrolled in selected assigned course
if (isset($_GET['action']) && $_GET['action'] === 'students') {
    header('Content-Type: application/json');

    $course_id = intval($_GET['course_id'] ?? 0);

    $check = $conn->prepare("
        SELECT course_id
        FROM teacher_courses
        WHERE teacher_id = ? AND course_id = ?
    ");
    $check->bind_param("ii", $teacher_id, $course_id);
    $check->execute();

    if (!$check->get_result()->fetch_assoc()) {
        echo json_encode([]);
        exit();
    }

    $student_stmt = $conn->prepare("
        SELECT DISTINCT s.student_id, s.name
        FROM enrollments e
        JOIN students s ON e.student_id = s.student_id
        JOIN courses c ON e.course_id = c.course_id
        WHERE e.course_id = ?
          AND s.department_id = c.department_id
          AND e.semester_id = c.semester_id
        ORDER BY s.student_id
    ");

    $student_stmt->bind_param("i", $course_id);
    $student_stmt->execute();

    $student_result = $student_stmt->get_result();
    $student_list = [];

    while ($student = $student_result->fetch_assoc()) {
        $student_list[] = $student;
    }

    echo json_encode($student_list);
    exit();
}

$message = "";
$message_type = "";

// Get assigned courses
$course_sql = "
    SELECT c.course_id, c.course_code, c.course_name,
           sem.semester_name
    FROM teacher_courses tc
    JOIN courses c ON tc.course_id = c.course_id
    LEFT JOIN semesters sem ON c.semester_id = sem.semester_id
    WHERE tc.teacher_id = ?
    ORDER BY c.course_code
";

$course_stmt = $conn->prepare($course_sql);
$course_stmt->bind_param("i", $teacher_id);
$course_stmt->execute();
$courses = $course_stmt->get_result();

if (isset($_POST['save_result'])) {

    $course_id = intval($_POST['course_id'] ?? 0);
    $student_id = trim($_POST['student_id'] ?? '');
    $marks_input = trim($_POST['marks'] ?? '');

    if (
        $course_id <= 0 ||
        $student_id === '' ||
        $marks_input === '' ||
        !is_numeric($marks_input) ||
        $marks_input < 0 ||
        $marks_input > 100
    ) {
        $message = "Please provide valid information. Marks must be between 0 and 100.";
        $message_type = "danger";
    } else {

        // Verify course ownership
        $verify = $conn->prepare("
            SELECT course_id
            FROM teacher_courses
            WHERE teacher_id = ? AND course_id = ?
        ");

        $verify->bind_param("ii", $teacher_id, $course_id);
        $verify->execute();

        if (!$verify->get_result()->fetch_assoc()) {

            $message = "You are not authorized to add results for this course.";
            $message_type = "danger";

        } else {

            // Find student's exact enrollment
            $enroll = $conn->prepare("
                SELECT e.enrollment_id
                FROM enrollments e
                JOIN students s ON e.student_id = s.student_id
                JOIN courses c ON e.course_id = c.course_id
                WHERE e.student_id = ?
                  AND e.course_id = ?
                  AND s.department_id = c.department_id
                  AND e.semester_id = c.semester_id
                LIMIT 1
            ");

            $enroll->bind_param("si", $student_id, $course_id);
            $enroll->execute();

            $enrollment = $enroll->get_result()->fetch_assoc();

            if (!$enrollment) {

                $message = "This student is not enrolled in the selected course.";
                $message_type = "danger";

            } else {

                $enrollment_id = intval($enrollment['enrollment_id']);

                // Check duplicate result
                $duplicate = $conn->prepare("
                    SELECT result_id
                    FROM results
                    WHERE enrollment_id = ?
                ");

                $duplicate->bind_param("i", $enrollment_id);
                $duplicate->execute();

                if ($duplicate->get_result()->num_rows > 0) {

                    $message = "Result already exists for this student and course.";
                    $message_type = "warning";

                } else {

                    $marks = floatval($marks_input);

                    // Calculate grade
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

                    $insert = $conn->prepare("
                        INSERT INTO results
                        (enrollment_id, marks, grade, grade_point)
                        VALUES (?, ?, ?, ?)
                    ");

                    $insert->bind_param(
                        "idsd",
                        $enrollment_id,
                        $marks,
                        $grade,
                        $grade_point
                    );

                    if ($insert->execute()) {
                        $message = "Result added successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Failed to add result.";
                        $message_type = "danger";
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Result - Metropolitan University</title>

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

        .form-card {
            background: white;
            border-radius: 14px;
            padding: 30px;
            max-width: 850px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
        }

        .form-label {
            font-weight: 600;
        }

        @media(max-width: 768px) {
            .sidebar { width: 70px; }
            .sidebar-brand div, .menu-label,
            .sidebar-menu li a { font-size: 0; }
            .sidebar-menu li a i { font-size: 18px; }
            .main-content { margin-left: 70px; }
            .wrapper { padding: 15px; }
            .form-card { padding: 20px; }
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
        <li class="active"><a href="teacher_add_result.php"><i class="fa-solid fa-file-circle-plus"></i> Add Result</a></li>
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
            <h3 class="fw-bold">Add Result</h3>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small">
                    <li class="breadcrumb-item"><a href="teacher_dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active">Add Result</li>
                </ol>
            </nav>
        </div>

        <div class="form-card">

            <h5 class="fw-bold mb-4">
                <i class="fa-solid fa-file-circle-plus text-primary me-2"></i>
                Enter Student Result
            </h5>

            <?php if ($message !== ''): ?>
                <div class="alert alert-<?= htmlspecialchars($message_type) ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Select Course</label>
                    <select name="course_id" id="course_id" class="form-select" required>
                        <option value="">Choose Course</option>

                        <?php while ($c = $courses->fetch_assoc()): ?>
                            <option value="<?= intval($c['course_id']) ?>"
                                <?= (isset($_POST['course_id']) && $_POST['course_id'] == $c['course_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['course_code'] . ' - ' . $c['course_name'] . ' (' . ($c['semester_name'] ?? '') . ')') ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Select Student</label>
                    <select name="student_id" id="student_id" class="form-select" required>
                        <option value="">First select a course</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label">Marks (0 - 100)</label>
                    <input type="number" name="marks" class="form-control"
                           min="0" max="100" step="0.01"
                           value="<?= htmlspecialchars($_POST['marks'] ?? '') ?>"
                           required>
                </div>

                <button type="submit" name="save_result" class="btn btn-primary">
                    <i class="fa-solid fa-save me-1"></i> Save Result
                </button>

                <a href="teacher_dashboard.php" class="btn btn-secondary">Back</a>

            </form>
        </div>

    </div>
</div>

<script>
const courseSelect = document.getElementById('course_id');
const studentSelect = document.getElementById('student_id');

async function loadStudents(courseId, selectedStudent = '') {
    studentSelect.innerHTML = '<option value="">Loading students...</option>';

    if (!courseId) {
        studentSelect.innerHTML = '<option value="">First select a course</option>';
        return;
    }

    try {
        const response = await fetch(
            'teacher_add_result.php?action=students&course_id=' +
            encodeURIComponent(courseId)
        );

        const data = await response.json();

        studentSelect.innerHTML = '<option value="">Choose Student</option>';

        data.forEach(student => {
            const option = document.createElement('option');
            option.value = student.student_id;
            option.textContent = student.student_id + ' - ' + student.name;

            if (student.student_id === selectedStudent) {
                option.selected = true;
            }

            studentSelect.appendChild(option);
        });

        if (data.length === 0) {
            studentSelect.innerHTML =
                '<option value="">No enrolled students found</option>';
        }

    } catch (error) {
        studentSelect.innerHTML =
            '<option value="">Could not load students</option>';
    }
}

courseSelect.addEventListener('change', function() {
    loadStudents(this.value);
});

const initialCourse = courseSelect.value;
const initialStudent = <?= json_encode($_POST['student_id'] ?? '') ?>;

if (initialCourse) {
    loadStudents(initialCourse, initialStudent);
}
</script>

</body>
</html>
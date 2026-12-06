<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

$teacher_id = (int)$_SESSION['teacher_id'];
$message = "";
$message_type = "danger";

// Teacher Department
$stmt = mysqli_prepare($conn,
    "SELECT department_id FROM teachers WHERE teacher_id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $teacher_id);
mysqli_stmt_execute($stmt);
$teacher = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$teacher) {
    die("Teacher information not found.");
}

$department_id = (int)$teacher['department_id'];

// Add Course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_course'])) {

    $course_code = trim($_POST['course_code'] ?? '');
    $course_name = trim($_POST['course_name'] ?? '');
    $credit = (float)($_POST['credit'] ?? 0);
    $semester_id = (int)($_POST['semester_id'] ?? 0);

    if ($course_code === '' || $course_name === '' ||
        $credit <= 0 || $semester_id <= 0) {

        $message = "Please fill in all fields correctly.";

    } else {

        // Check semester
        $stmt = mysqli_prepare($conn,
            "SELECT semester_id FROM semesters WHERE semester_id = ?"
        );
        mysqli_stmt_bind_param($stmt, "i", $semester_id);
        mysqli_stmt_execute($stmt);
        $semester_check = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($semester_check) === 0) {
            $message = "Invalid semester selected.";
        } else {

            // Check duplicate course code
            $stmt = mysqli_prepare($conn,
                "SELECT course_id FROM courses WHERE course_code = ?"
            );
            mysqli_stmt_bind_param($stmt, "s", $course_code);
            mysqli_stmt_execute($stmt);
            $duplicate = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($duplicate) > 0) {
                $message = "This Course Code already exists.";
            } else {

                mysqli_begin_transaction($conn);

                try {
                    // Insert Course in Teacher's Department
                    $stmt = mysqli_prepare($conn, "
                        INSERT INTO courses
                        (course_code, course_name, credit, department_id, semester_id)
                        VALUES (?, ?, ?, ?, ?)
                    ");

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssdii",
                        $course_code,
                        $course_name,
                        $credit,
                        $department_id,
                        $semester_id
                    );

                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception(mysqli_error($conn));
                    }

                    $course_id = mysqli_insert_id($conn);

                    // Assign Course to Logged-in Teacher
                    $stmt = mysqli_prepare($conn, "
                        INSERT INTO teacher_courses (teacher_id, course_id)
                        VALUES (?, ?)
                    ");

                    mysqli_stmt_bind_param($stmt, "ii", $teacher_id, $course_id);

                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception(mysqli_error($conn));
                    }

                    mysqli_commit($conn);

                    header("Location: teacher_dashboard.php?course_added=1");
                    exit();

                } catch (Exception $e) {
                    mysqli_rollback($conn);
                    $message = "Course could not be added. Please check the information.";
                }
            }
        }
    }
}

// Semester List
$semesters = mysqli_query($conn,
    "SELECT semester_id, semester_name, year
     FROM semesters
     ORDER BY semester_id"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add New Course</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
body {
    background: #f3f6f9;
    font-family: 'Segoe UI', Arial, sans-serif;
}
.topbar {
    background: #0b5ed7;
    color: white;
    padding: 18px 30px;
}
.course-card {
    max-width: 650px;
    margin: 45px auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06);
}
.form-label { font-weight: 600; }
</style>
</head>

<body>

<div class="topbar">
    <h5 class="m-0">
        <i class="fa-solid fa-graduation-cap me-2"></i>
        Metropolitan University
    </h5>
</div>

<div class="container">

    <div class="course-card">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold m-0">Add New Course</h4>
            <a href="teacher_dashboard.php" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Dashboard
            </a>
        </div>

        <?php if ($message !== ''): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">Course Code</label>
                <input type="text" name="course_code" class="form-control"
                       placeholder="Example: CSE-401" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Course Name</label>
                <input type="text" name="course_name" class="form-control"
                       placeholder="Enter Course Name" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Credit</label>
                <input type="number" name="credit" class="form-control"
                       step="0.5" min="0.5" max="10" required>
            </div>

            <div class="mb-4">
                <label class="form-label">Semester</label>
                <select name="semester_id" class="form-select" required>
                    <option value="">Select Semester</option>

                    <?php while ($semester = mysqli_fetch_assoc($semesters)): ?>
                        <option value="<?php echo (int)$semester['semester_id']; ?>">
                            <?php
                            echo htmlspecialchars($semester['semester_name']);
                            if (!empty($semester['year'])) {
                                echo " - " . htmlspecialchars($semester['year']);
                            }
                            ?>
                        </option>
                    <?php endwhile; ?>

                </select>
            </div>

            <div class="alert alert-info small">
                <i class="fa-solid fa-circle-info me-1"></i>
                This course will automatically be added to your department and assigned to your account.
            </div>

            <button type="submit" name="add_course" class="btn btn-primary w-100">
                <i class="fa-solid fa-plus me-2"></i> Add Course
            </button>

        </form>

    </div>

</div>

</body>
</html>
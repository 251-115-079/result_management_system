<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

$teacher_id = (int)$_SESSION['teacher_id'];

$stmt = mysqli_prepare($conn, "
    SELECT t.teacher_name, t.designation, t.department_id,
           d.department_name
    FROM teachers t
    LEFT JOIN departments d ON t.department_id = d.department_id
    WHERE t.teacher_id = ?
");
mysqli_stmt_bind_param($stmt, "i", $teacher_id);
mysqli_stmt_execute($stmt);
$teacher = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$teacher) {
    session_destroy();
    header("Location: teacher_login.php");
    exit();
}

$teacher_name = $teacher['teacher_name'];
$teacher_designation = $teacher['designation'];
$teacher_department = $teacher['department_name'] ?? 'Not Assigned';
$department_id = (int)$teacher['department_id'];

// Department Students
$stmt = mysqli_prepare($conn,
    "SELECT COUNT(*) AS total FROM students WHERE department_id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $department_id);
mysqli_stmt_execute($stmt);
$total_students = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Assigned Courses
$stmt = mysqli_prepare($conn,
    "SELECT COUNT(*) AS total FROM teacher_courses WHERE teacher_id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $teacher_id);
mysqli_stmt_execute($stmt);
$total_courses = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Results of Assigned Courses
$stmt = mysqli_prepare($conn, "
    SELECT COUNT(*) AS total
    FROM results r
    JOIN enrollments e ON r.enrollment_id = e.enrollment_id
    JOIN teacher_courses tc ON e.course_id = tc.course_id
    WHERE tc.teacher_id = ?
");
mysqli_stmt_bind_param($stmt, "i", $teacher_id);
mysqli_stmt_execute($stmt);
$total_results = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Course List
$course_query = "
    SELECT c.course_id, c.course_code, c.course_name,
           c.credit, sem.semester_name,
           COUNT(DISTINCT e.student_id) AS student_count,
           COUNT(DISTINCT r.result_id) AS result_count
    FROM teacher_courses tc
    JOIN courses c ON tc.course_id = c.course_id
    LEFT JOIN semesters sem ON c.semester_id = sem.semester_id
    LEFT JOIN enrollments e ON c.course_id = e.course_id
    LEFT JOIN results r ON e.enrollment_id = r.enrollment_id
    WHERE tc.teacher_id = ?
    GROUP BY c.course_id, c.course_code, c.course_name,
             c.credit, sem.semester_name
    ORDER BY c.course_id
";

$stmt = mysqli_prepare($conn, $course_query);
mysqli_stmt_bind_param($stmt, "i", $teacher_id);
mysqli_stmt_execute($stmt);
$courses = mysqli_stmt_get_result($stmt);

// Recent Results
$stmt = mysqli_prepare($conn, "
    SELECT s.student_id, s.name AS student_name,
           c.course_code, r.marks, r.grade
    FROM results r
    JOIN enrollments e ON r.enrollment_id = e.enrollment_id
    JOIN students s ON e.student_id = s.student_id
    JOIN courses c ON e.course_id = c.course_id
    JOIN teacher_courses tc ON c.course_id = tc.course_id
    WHERE tc.teacher_id = ?
    ORDER BY r.result_id DESC
    LIMIT 5
");
mysqli_stmt_bind_param($stmt, "i", $teacher_id);
mysqli_stmt_execute($stmt);
$recent_results = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Teacher Dashboard - Metropolitan University</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
:root {
    --sidebar-bg: #112240;
    --primary-blue: #0d6efd;
    --body-bg: #f3f6f9;
}
body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: var(--body-bg);
    margin: 0;
}
.sidebar {
    width: 260px;
    height: 100vh;
    background: var(--sidebar-bg);
    position: fixed;
    top: 0;
    left: 0;
    padding-top: 20px;
    z-index: 1000;
    overflow-y: auto;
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
    margin-bottom: 5px;
}
.sidebar-menu li a:hover,
.sidebar-menu li.active a {
    background: var(--primary-blue);
    color: white;
}
.menu-label {
    padding: 10px 24px;
    color: #788ba8;
    font-size: 11px;
    text-transform: uppercase;
}
.main-content {
    margin-left: 260px;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}
.topbar {
    background: #0b5ed7;
    color: white;
    padding: 15px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.wrapper {
    padding: 30px;
    flex: 1;
}
.stat-card, .dashboard-card, .action-box {
    background: white;
    border-radius: 12px;
    border: 1px solid #eef2f5;
    padding: 20px;
    height: 100%;
    box-shadow: 0 4px 12px rgba(0,0,0,0.02);
}
.stat-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 22px;
}
.action-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 12px;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 600;
    font-size: 12px;
    height: 100px;
    text-align: center;
}
.action-btn:hover { transform: translateY(-3px); }
.table th {
    background: #f8f9fa;
    color: #6c757d;
    font-size: 12px;
    text-transform: uppercase;
    padding: 12px;
}
.table td { padding: 12px; vertical-align: middle; }
.sys-info-table td {
    padding: 12px 8px;
    border-bottom: 1px solid #f1f4f8;
    font-size: 14px;
}
@media(max-width:768px) {
    .sidebar { width: 220px; }
    .main-content { margin-left: 220px; }
    .wrapper { padding: 15px; }
    .topbar { padding: 12px 15px; }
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
        <li class="active">
            <a href="teacher_dashboard.php">
                <i class="fa-solid fa-chart-pie"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="teacher_view_students.php">
                <i class="fa-solid fa-users"></i> View Students
            </a>
        </li>
        <li>
            <a href="teacher_view_courses.php">
                <i class="fa-solid fa-book"></i> My Courses
            </a>
        </li>
        <li>
            <a href="teacher_add_course.php">
                <i class="fa-solid fa-book-medical"></i> Add New Course
            </a>
        </li>
        <li>
            <a href="teacher_add_result.php">
                <i class="fa-solid fa-file-circle-plus"></i> Add Result
            </a>
        </li>
        <li>
            <a href="teacher_edit_result.php">
                <i class="fa-solid fa-pen-to-square"></i> Edit Result
            </a>
        </li>
        <li>
            <a href="teacher_view_result.php">
                <i class="fa-solid fa-eye"></i> View Results
            </a>
        </li>
        <li class="mt-4">
            <a href="teacher_logout.php" style="color:#ff6b6b;">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
        </li>
    </ul>
</div>

<div class="main-content">

    <div class="topbar">
        <h5 class="m-0 fw-semibold" style="font-size:16px;">
            Student Result Management System
        </h5>

        <span class="fw-medium">
            <i class="fa-solid fa-user-circle me-2"></i>
            <?php echo htmlspecialchars($teacher_name); ?>
        </span>
    </div>

    <div class="wrapper">
        <?php if (isset($_GET['course_added'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Course added and assigned successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['course_deleted'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Course deleted successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['delete_error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php
        $errors = [
            'invalid' => 'Invalid course selected.',
            'unauthorized' => 'You cannot delete another teacher’s course.',
            'used' => 'This course has student enrollments. It cannot be deleted.',
            'failed' => 'Course could not be deleted.'
        ];

        echo htmlspecialchars(
            $errors[$_GET['delete_error']] ?? 'An error occurred.'
        );
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

        <div class="mb-4">
            <h3 class="fw-bold m-0">Teacher Dashboard</h3>
            <p class="text-muted small mb-1">
                Welcome back, <?php echo htmlspecialchars($teacher_name); ?>
            </p>
            <small class="text-secondary">
                <?php echo htmlspecialchars($teacher_designation); ?>
                | <?php echo htmlspecialchars($teacher_department); ?>
            </small>
        </div>

        <!-- Statistics -->
        <div class="row g-3 mb-4">

            <div class="col-md-4">
                <div class="stat-card">
                    <div>
                        <p class="text-muted small fw-bold mb-1">DEPARTMENT STUDENTS</p>
                        <h3 class="fw-bold text-primary m-0"><?php echo $total_students; ?></h3>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary">
                        <i class="fa-solid fa-users"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card">
                    <div>
                        <p class="text-muted small fw-bold mb-1">MY ASSIGNED COURSES</p>
                        <h3 class="fw-bold text-warning m-0"><?php echo $total_courses; ?></h3>
                    </div>
                    <div class="stat-icon bg-warning-subtle text-warning">
                        <i class="fa-solid fa-book"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card">
                    <div>
                        <p class="text-muted small fw-bold mb-1">MY COURSE RESULTS</p>
                        <h3 class="fw-bold text-success m-0"><?php echo $total_results; ?></h3>
                    </div>
                    <div class="stat-icon bg-success-subtle text-success">
                        <i class="fa-solid fa-file-invoice"></i>
                    </div>
                </div>
            </div>

        </div>

        <!-- Quick Actions -->
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="action-box">
                    <h6 class="fw-bold mb-3">Quick Actions</h6>

                    <div class="row g-2">

                        <div class="col-6 col-md-2">
                            <a href="teacher_view_students.php" class="action-btn bg-primary-subtle text-primary">
                                <i class="fa-solid fa-users fs-4 mb-2"></i>
                                View Students
                            </a>
                        </div>

                        <div class="col-6 col-md-2">
                            <a href="teacher_view_courses.php" class="action-btn bg-info-subtle text-info">
                                <i class="fa-solid fa-book fs-4 mb-2"></i>
                                My Courses
                            </a>
                        </div>

                        <div class="col-6 col-md-2">
                            <a href="teacher_add_course.php" class="action-btn bg-warning-subtle text-warning">
                                <i class="fa-solid fa-book-medical fs-4 mb-2"></i>
                                Add New Course
                            </a>
                        </div>

                        <div class="col-6 col-md-2">
                            <a href="teacher_add_result.php" class="action-btn bg-success-subtle text-success">
                                <i class="fa-solid fa-file-circle-plus fs-4 mb-2"></i>
                                Add Result
                            </a>
                        </div>

                        <div class="col-6 col-md-2">
                            <a href="teacher_edit_result.php" class="action-btn bg-secondary-subtle text-secondary">
                                <i class="fa-solid fa-pen-to-square fs-4 mb-2"></i>
                                Edit Result
                            </a>
                        </div>

                        <div class="col-6 col-md-2">
                            <a href="teacher_view_result.php" class="action-btn bg-danger-subtle text-danger">
                                <i class="fa-solid fa-eye fs-4 mb-2"></i>
                                View Results
                            </a>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <!-- Assigned Courses -->
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="dashboard-card">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold m-0">My Assigned Courses</h6>
                        <a href="teacher_add_course.php" class="btn btn-sm btn-primary">
                            <i class="fa-solid fa-plus me-1"></i> Add New Course
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Course Code</th>
                                    <th>Course Name</th>
                                    <th>Semester</th>
                                    <th>Credit</th>
                                    <th>Students</th>
                                    <th>Results</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>
                            <?php if ($courses && mysqli_num_rows($courses) > 0): ?>
                                <?php while ($course = mysqli_fetch_assoc($courses)): ?>
                                    <tr>
                                        <td class="fw-semibold text-primary">
                                            <?php echo htmlspecialchars($course['course_code']); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                        <td><?php echo htmlspecialchars($course['semester_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($course['credit']); ?></td>
                                        <td><?php echo (int)$course['student_count']; ?></td>
                                        <td><?php echo (int)$course['result_count']; ?></td>
                                        <td>
                                            <form action="teacher_delete_course.php" method="POST"
                                                  onsubmit="return confirm('Are you sure you want to delete this course?');">
                                                <input type="hidden" name="course_id"
                                                       value="<?php echo (int)$course['course_id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fa-solid fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">
                                        No courses assigned yet.
                                    </td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>

        <!-- Recent Results and Teacher Information -->
        <div class="row g-4">

            <div class="col-lg-7">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold m-0">Recent Results Added</h6>
                        <a href="teacher_view_result.php" class="btn btn-sm btn-primary">View All</a>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Student ID</th>
                                    <th>Student Name</th>
                                    <th>Course</th>
                                    <th>Marks</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($recent_results && mysqli_num_rows($recent_results) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($recent_results)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['student_id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['course_code']); ?></td>
                                        <td><?php echo htmlspecialchars($row['marks']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $row['grade'] === 'F' ? 'bg-danger' : 'bg-success'; ?>">
                                                <?php echo htmlspecialchars($row['grade']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No results found.</td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="dashboard-card">
                    <h6 class="fw-bold mb-3">Teacher Information</h6>

                    <table class="w-100 sys-info-table">
                        <tr>
                            <td class="text-secondary">Teacher Name</td>
                            <td class="text-end fw-semibold"><?php echo htmlspecialchars($teacher_name); ?></td>
                        </tr>
                        <tr>
                            <td class="text-secondary">Designation</td>
                            <td class="text-end fw-semibold"><?php echo htmlspecialchars($teacher_designation); ?></td>
                        </tr>
                        <tr>
                            <td class="text-secondary">Department</td>
                            <td class="text-end fw-semibold"><?php echo htmlspecialchars($teacher_department); ?></td>
                        </tr>
                        <tr>
                            <td class="text-secondary">Today's Date</td>
                            <td class="text-end fw-semibold"><?php echo date('d M Y'); ?></td>
                        </tr>
                        <tr>
                            <td class="text-secondary">User Role</td>
                            <td class="text-end">
                                <span class="badge bg-danger-subtle text-danger">Teacher</span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <footer class="bg-white py-3 border-top mt-3 small text-muted">
        <div class="container-fluid px-4 d-flex justify-content-between flex-wrap gap-2">
            <span>© <?php echo date('Y'); ?> Metropolitan University</span>
            <span>All rights reserved.</span>
            <span>Developed by Isleha yemmi faiza</span>
        </div>
    </footer>

</div>
</body>
</html>
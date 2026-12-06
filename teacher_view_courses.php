<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

$teacher_id = intval($_SESSION['teacher_id']);

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        c.course_id,
        c.course_code,
        c.course_name,
        c.credit,
        sem.semester_name,
        sem.year,
        COUNT(DISTINCT e.enrollment_id) AS total_students,
        COUNT(DISTINCT r.result_id) AS total_results
    FROM teacher_courses tc
    JOIN courses c ON tc.course_id = c.course_id
    LEFT JOIN semesters sem ON c.semester_id = sem.semester_id
    LEFT JOIN enrollments e ON c.course_id = e.course_id
    LEFT JOIN results r ON e.enrollment_id = r.enrollment_id
    WHERE tc.teacher_id = ?
";

if ($search !== '') {
    $sql .= " AND (
        c.course_code LIKE ?
        OR c.course_name LIKE ?
        OR sem.semester_name LIKE ?
    )";
}

$sql .= "
    GROUP BY c.course_id, c.course_code, c.course_name,
             c.credit, sem.semester_name, sem.year, sem.semester_id
    ORDER BY sem.semester_id, c.course_code
";

$stmt = $conn->prepare($sql);

if ($search !== '') {
    $search_value = "%{$search}%";
    $stmt->bind_param(
        "isss",
        $teacher_id,
        $search_value,
        $search_value,
        $search_value
    );
} else {
    $stmt->bind_param("i", $teacher_id);
}

$stmt->execute();
$courses = $stmt->get_result();
$total_courses = $courses->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - Metropolitan University</title>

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
        <li><a href="teacher_view_students.php"><i class="fa-solid fa-users"></i> View Students</a></li>
        <li class="active"><a href="teacher_view_courses.php"><i class="fa-solid fa-book"></i> My Courses</a></li>
        <li><a href="teacher_add_course.php"><i class="fa-solid fa-plus"></i> Add New Course</a></li>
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
            <h3 class="fw-bold">My Courses</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small">
                    <li class="breadcrumb-item">
                        <a href="teacher_dashboard.php">Home</a>
                    </li>
                    <li class="breadcrumb-item active">My Courses</li>
                </ol>
            </nav>
        </div>

        <div class="table-card">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

                <div>
                    <h5 class="fw-bold mb-1">Assigned Course List</h5>
                    <small class="text-muted">
                        Total Courses: <?= $total_courses ?>
                    </small>
                </div>

                <div class="d-flex flex-wrap gap-2">

                    <form method="GET" class="d-flex gap-2">
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Search course..."
                            value="<?= htmlspecialchars($search) ?>"
                        >

                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-search"></i>
                        </button>

                        <a href="teacher_view_courses.php" class="btn btn-secondary">
                            Reset
                        </a>
                    </form>

                    <a href="teacher_add_course.php" class="btn btn-success">
                        <i class="fa-solid fa-plus"></i> Add Course
                    </a>

                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">

                    <thead>
                        <tr>
                            <th>SL</th>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Credit</th>
                            <th>Semester</th>
                            <th>Year</th>
                            <th>Students</th>
                            <th>Results</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($total_courses > 0): ?>

                        <?php $sl = 1; ?>

                        <?php while ($row = $courses->fetch_assoc()): ?>

                            <tr>
                                <td><?= $sl++ ?></td>

                                <td><?= htmlspecialchars($row['course_code']) ?></td>

                                <td><?= htmlspecialchars($row['course_name']) ?></td>

                                <td><?= htmlspecialchars($row['credit']) ?></td>

                                <td><?= htmlspecialchars($row['semester_name'] ?? 'N/A') ?></td>

                                <td><?= htmlspecialchars($row['year'] ?? 'N/A') ?></td>

                                <td><?= intval($row['total_students']) ?></td>

                                <td><?= intval($row['total_results']) ?></td>

                                <td>
                                    <a
                                        href="teacher_course_result.php?course_id=<?= intval($row['course_id']) ?>"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        <i class="fa-solid fa-eye"></i> Results
                                    </a>

                                    <form
                                        method="POST"
                                        action="teacher_delete_course.php"
                                        class="d-inline"
                                        onsubmit="return confirm('Are you sure you want to delete this course?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="course_id"
                                            value="<?= intval($row['course_id']) ?>"
                                        >

                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                No assigned courses found.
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
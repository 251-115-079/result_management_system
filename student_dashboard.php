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

$student_name = $student['name'];
$department = $student['department_name'] ?? 'N/A';

// Total Courses
$stmt = $conn->prepare("
    SELECT COUNT(DISTINCT course_id) AS total
    FROM enrollments
    WHERE student_id = ?
");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$total_courses = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$stmt->close();

// Total Results
$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM enrollments e
    INNER JOIN results r ON e.enrollment_id = r.enrollment_id
    WHERE e.student_id = ?
");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$total_results = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$stmt->close();

// CGPA
$stmt = $conn->prepare("
    SELECT
        CASE
            WHEN SUM(c.credit) > 0
            THEN SUM(r.grade_point * c.credit) / SUM(c.credit)
            ELSE 0
        END AS cgpa
    FROM enrollments e
    INNER JOIN results r ON e.enrollment_id = r.enrollment_id
    INNER JOIN courses c ON e.course_id = c.course_id
    WHERE e.student_id = ?
");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$cgpa = $stmt->get_result()->fetch_assoc()['cgpa'] ?? 0;
$stmt->close();

// Recent Results
$stmt = $conn->prepare("
    SELECT
        c.course_code,
        c.course_name,
        sm.semester_name,
        r.marks,
        r.grade
    FROM enrollments e
    INNER JOIN courses c ON e.course_id = c.course_id
    INNER JOIN semesters sm ON e.semester_id = sm.semester_id
    INNER JOIN results r ON e.enrollment_id = r.enrollment_id
    WHERE e.student_id = ?
    ORDER BY e.semester_id DESC, e.enrollment_id DESC
    LIMIT 5
");

$stmt->bind_param("s", $student_id);
$stmt->execute();
$recent_results_list = $stmt->get_result();
$stmt->close();

// Grade Chart
$grade_labels = ['A+', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'F'];
$grade_counts = array_fill_keys($grade_labels, 0);

$stmt = $conn->prepare("
    SELECT r.grade, COUNT(*) AS total_grade
    FROM enrollments e
    INNER JOIN results r ON e.enrollment_id = r.enrollment_id
    WHERE e.student_id = ?
    GROUP BY r.grade
");

$stmt->bind_param("s", $student_id);
$stmt->execute();
$grade_chart_res = $stmt->get_result();

while ($row = $grade_chart_res->fetch_assoc()) {
    $grade = strtoupper(trim($row['grade']));
    if (isset($grade_counts[$grade])) {
        $grade_counts[$grade] = (int)$row['total_grade'];
    }
}
$stmt->close();

// Semester Chart
$semester_labels = [];
$semester_counts = [];

$stmt = $conn->prepare("
    SELECT sm.semester_name, COUNT(r.result_id) AS total
    FROM semesters sm
    LEFT JOIN enrollments e
        ON sm.semester_id = e.semester_id
        AND e.student_id = ?
    LEFT JOIN results r ON e.enrollment_id = r.enrollment_id
    GROUP BY sm.semester_id, sm.semester_name
    ORDER BY sm.semester_id
");

$stmt->bind_param("s", $student_id);
$stmt->execute();
$semester_chart_res = $stmt->get_result();

while ($row = $semester_chart_res->fetch_assoc()) {
    $semester_labels[] = $row['semester_name'];
    $semester_counts[] = (int)$row['total'];
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Metropolitan University</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --sidebar-bg: #071e43;
            --sidebar-hover: #0d2c5e;
            --primary-blue: #0061f2;
            --body-bg: #f4f6f9;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--body-bg);
            overflow-x: hidden;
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
        }

        .topbar {
            background: linear-gradient(135deg, #0d4295 0%, #0061f2 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .wrapper {
            padding: 30px;
            flex: 1;
        }

        .stat-card {
            border: none;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
        }

        .icon-box {
            width: 52px;
            height: 52px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .bg-light-blue {
            background-color: #e6f0ff;
            color: #0061f2;
        }

        .bg-light-success {
            background-color: #d1f7ec;
            color: #0f7654;
        }

        .bg-light-warning {
            background-color: #fef0d6;
            color: #a96900;
        }

        .bg-light-danger {
            background-color: #ffe7e6;
            color: #d9383a;
        }

        .action-box {
            text-align: center;
            padding: 20px;
            border-radius: 12px;
            background: #fff;
            text-decoration: none;
            display: block;
            color: #333;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(0,0,0,0.02);
            border: 1px solid #eee;
        }

        .action-box:hover {
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            transform: translateY(-2px);
        }

        .action-icon {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .chart-wrapper {
            position: relative;
            width: 100%;
            height: 260px;
            display: flex;
            justify-content: center;
            align-items: center;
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

    <div class="d-flex align-items-center gap-3 pb-3 mb-2 px-3">
        <div class="bg-white rounded-circle p-1 d-flex align-items-center justify-content-center"
             style="width:45px;height:45px;">
            <i class="fa-solid fa-graduation-cap text-primary fs-4"></i>
        </div>

        <div>
            <h6 class="text-white m-0 fw-bold">Metropolitan</h6>
            <small style="font-size:11px;color:#788ba8;">University</small>
        </div>
    </div>

    <div class="menu-label mt-4">Main Menu</div>

    <ul class="sidebar-menu">

        <li class="active">
            <a href="student_dashboard.php">
                <i class="fa-solid fa-house"></i> Dashboard
            </a>
        </li>

        <li>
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

        <div class="mb-4">
            <h2 class="fw-bold m-0 text-dark">Student Dashboard</h2>

            <p class="text-muted m-0">
                Welcome back, <?php echo htmlspecialchars($student_name); ?>!
            </p>

            <small class="text-muted">
                Student ID: <?php echo htmlspecialchars($student_id); ?>
                | Department: <?php echo htmlspecialchars($department); ?>
            </small>
        </div>


        <!-- Student Statistics -->

        <div class="row mb-4 g-3">

            <div class="col-md-3">
                <div class="card stat-card p-3">
                    <p class="text-muted small fw-bold mb-1">MY DEPARTMENT</p>

                    <h4 class="fw-bold m-0 text-primary">
                        <?php echo htmlspecialchars($department); ?>
                    </h4>

                    <div class="icon-box bg-light-blue mt-3">
                        <i class="fa-solid fa-building-columns"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card stat-card p-3">
                    <p class="text-muted small fw-bold mb-1">TOTAL COURSES</p>

                    <h3 class="fw-bold m-0 text-success">
                        <?php echo number_format($total_courses); ?>
                    </h3>

                    <div class="icon-box bg-light-success mt-3">
                        <i class="fa-solid fa-book-open"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card stat-card p-3">
                    <p class="text-muted small fw-bold mb-1">MY RESULTS</p>

                    <h3 class="fw-bold m-0 text-warning">
                        <?php echo number_format($total_results); ?>
                    </h3>

                    <div class="icon-box bg-light-warning mt-3">
                        <i class="fa-solid fa-square-poll-vertical"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card stat-card p-3">
                    <p class="text-muted small fw-bold mb-1">MY CGPA</p>

                    <h3 class="fw-bold m-0 text-danger">
                        <?php echo number_format((float)$cgpa, 2); ?>
                    </h3>

                    <div class="icon-box bg-light-danger mt-3">
                        <i class="fa-solid fa-award"></i>
                    </div>
                </div>
            </div>

        </div>


        <!-- Quick Actions and Recent Results -->

        <div class="row mb-4">

            <div class="col-md-4 mb-3">
                <div class="card stat-card p-4 h-100">

                    <h5 class="fw-bold mb-4 text-dark">
                        <i class="fa-solid fa-bolt text-warning me-2"></i>
                        Quick Actions
                    </h5>

                    <div class="row g-3">

                        <div class="col-12">
                            <a href="student_result.php" class="action-box bg-light-blue">
                                <div class="action-icon text-primary">
                                    <i class="fa-regular fa-eye"></i>
                                </div>

                                <span class="small fw-semibold d-block">
                                    View Results
                                </span>
                            </a>
                        </div>

                        <div class="col-12">
                            <a href="student_logout.php" class="action-box bg-light-danger">
                                <div class="action-icon text-danger">
                                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                                </div>

                                <span class="small fw-semibold d-block">
                                    Logout
                                </span>
                            </a>
                        </div>

                    </div>
                </div>
            </div>


            <div class="col-md-8 mb-3">
                <div class="card stat-card p-4 h-100">

                    <h5 class="fw-bold mb-3 text-dark">
                        <i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i>
                        My Recent Results
                    </h5>

                    <?php if ($recent_results_list && $recent_results_list->num_rows > 0) { ?>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle m-0">

                            <thead class="table-light">
                                <tr class="text-muted small">
                                    <th>#</th>
                                    <th>Course</th>
                                    <th>Semester</th>
                                    <th>Marks</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php
                            $sl = 1;

                            while ($row = $recent_results_list->fetch_assoc()) {
                            ?>

                                <tr>
                                    <td><?php echo $sl++; ?></td>

                                    <td>
                                        <strong><?php echo htmlspecialchars($row['course_code']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($row['course_name']); ?></small>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row['semester_name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row['marks']); ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-success">
                                            <?php echo htmlspecialchars($row['grade']); ?>
                                        </span>
                                    </td>
                                </tr>

                            <?php } ?>

                            </tbody>
                        </table>

                    </div>

                    <?php } else { ?>

                        <div class="alert alert-warning text-center my-auto">
                            No results found for your account!
                        </div>

                    <?php } ?>

                </div>
            </div>

        </div>


        <!-- Charts and System Information -->

        <div class="row">

            <div class="col-md-5 mb-4">
                <div class="card stat-card p-4 h-100">

                    <h5 class="fw-bold mb-3 text-dark">
                        My Grade Distribution
                    </h5>

                    <div class="chart-wrapper">
                        <canvas id="gradePieChart"></canvas>
                    </div>

                </div>
            </div>


            <div class="col-md-4 mb-4">
                <div class="card stat-card p-4 h-100">

                    <h5 class="fw-bold mb-3 text-dark">
                        My Semester Results
                    </h5>

                    <div class="chart-wrapper">
                        <canvas id="semesterChart"></canvas>
                    </div>

                </div>
            </div>


            <div class="col-md-3 mb-4">
                <div class="card stat-card p-4 h-100">

                    <h5 class="fw-bold mb-4 text-dark">
                        <i class="fa-solid fa-circle-info me-2 text-info"></i>
                        System Info
                    </h5>

                    <div class="d-flex gap-3 mb-3">
                        <i class="fa-regular fa-calendar text-muted mt-1"></i>

                        <div>
                            <span class="text-muted d-block small">Today's Date</span>
                            <span class="fw-semibold"><?php echo date("d F Y"); ?></span>
                        </div>
                    </div>

                    <div class="d-flex gap-3 mb-3">
                        <i class="fa-regular fa-clock text-muted mt-1"></i>

                        <div>
                            <span class="text-muted d-block small">Current Time</span>
                            <span class="fw-semibold text-primary" id="liveClock">00:00:00 AM</span>
                        </div>
                    </div>

                    <div class="d-flex gap-3 mb-3">
                        <i class="fa-regular fa-user text-muted mt-1"></i>

                        <div>
                            <span class="text-muted d-block small">Logged in as</span>
                            <span class="fw-semibold text-dark">
                                <?php echo htmlspecialchars($student_name); ?>
                            </span>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <i class="fa-solid fa-shield-halved text-muted mt-1"></i>

                        <div>
                            <span class="text-muted d-block small">User Role</span>
                            <span class="badge bg-light-blue fw-semibold">Student</span>
                        </div>
                    </div>

                </div>
            </div>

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
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

// Live Clock
function updateClock() {

    const now = new Date();

    let hours = now.getHours();
    let minutes = now.getMinutes();
    let seconds = now.getSeconds();

    const ampm = hours >= 12 ? 'PM' : 'AM';

    hours = hours % 12;
    hours = hours ? hours : 12;

    minutes = minutes < 10 ? '0' + minutes : minutes;
    seconds = seconds < 10 ? '0' + seconds : seconds;

    document.getElementById('liveClock').innerHTML =
        hours + ':' + minutes + ':' + seconds + ' ' + ampm;
}

setInterval(updateClock, 1000);
updateClock();


// Grade Distribution Chart
const gradeLabels = <?php echo json_encode($grade_labels); ?>;
const gradeData = <?php echo json_encode(array_values($grade_counts)); ?>;

new Chart(document.getElementById('gradePieChart'), {

    type: 'pie',

    data: {
        labels: gradeLabels,

        datasets: [{
            data: gradeData,
            backgroundColor: [
                '#e74c3c',
                '#3498db',
                '#2ecc71',
                '#f1c40f',
                '#9b59b6',
                '#1abc9c',
                '#e67e22',
                '#34495e',
                '#95a5a6',
                '#c0392b'
            ],
            borderWidth: 2
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'right'
            }
        }
    }
});


// Semester Results Chart
const semesterLabels = <?php echo json_encode($semester_labels); ?>;
const semesterData = <?php echo json_encode($semester_counts); ?>;

new Chart(document.getElementById('semesterChart'), {

    type: 'bar',

    data: {
        labels: semesterLabels,

        datasets: [{
            label: 'My Results',
            data: semesterData,
            backgroundColor: '#3498db',
            borderRadius: 4
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: false
            }
        },

        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }
    }
});

</script>

</body>
</html>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin'])) {
    exit("Unauthorized access!");
}

include("db_connect.php");

// AJAX: Load students by department
if (isset($_GET['action']) && $_GET['action'] == 'students') {

    header('Content-Type: application/json');

    $department_id = intval($_GET['department_id'] ?? 0);

    $stmt = $conn->prepare("
        SELECT student_id, name
        FROM students
        WHERE department_id = ?
        ORDER BY student_id
    ");

    $stmt->bind_param("i", $department_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $students = [];

    while ($student = $result->fetch_assoc()) {
        $students[] = $student;
    }

    echo json_encode($students);
    exit();
}

// AJAX: Load courses by department and semester
if (isset($_GET['action']) && $_GET['action'] == 'courses') {

    header('Content-Type: application/json');

    $department_id = intval($_GET['department_id'] ?? 0);
    $semester_id = intval($_GET['semester_id'] ?? 0);

    $stmt = $conn->prepare("
        SELECT course_id, course_code, course_name
        FROM courses
        WHERE department_id = ?
        AND semester_id = ?
        ORDER BY course_code
    ");

    $stmt->bind_param("ii", $department_id, $semester_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $courses = [];

    while ($course = $result->fetch_assoc()) {
        $courses[] = $course;
    }

    echo json_encode($courses);
    exit();
}

$message = "";

if (isset($_POST['save'])) {

    $student_id = trim($_POST['student_id'] ?? '');
    $course_id = intval($_POST['course_id'] ?? 0);
    $semester_id = intval($_POST['semester_id'] ?? 0);
    $marks = filter_var($_POST['marks'] ?? '', FILTER_VALIDATE_FLOAT);

    if ($student_id == '' || $course_id <= 0 || $semester_id <= 0 ||
        $marks === false || $marks < 0 || $marks > 100) {

        $message = "<div class='alert alert-danger'>
            Please provide valid information. Marks must be between 0 and 100.
        </div>";

    } else {

        // Grade Calculation (same rules as your old code)
        if ($marks >= 80) {
            $grade = "A+";
            $point = 4.00;
        } elseif ($marks >= 75) {
            $grade = "A";
            $point = 3.75;
        } elseif ($marks >= 70) {
            $grade = "A-";
            $point = 3.50;
        } elseif ($marks >= 65) {
            $grade = "B+";
            $point = 3.25;
        } elseif ($marks >= 60) {
            $grade = "B";
            $point = 3.00;
        } elseif ($marks >= 55) {
            $grade = "B-";
            $point = 2.75;
        } elseif ($marks >= 50) {
            $grade = "C+";
            $point = 2.50;
        } elseif ($marks >= 45) {
            $grade = "C";
            $point = 2.25;
        } elseif ($marks >= 40) {
            $grade = "D";
            $point = 2.00;
        } else {
            $grade = "F";
            $point = 0.00;
        }

        try {

            // Verify student
            $checkStudent = $conn->prepare("
                SELECT student_id
                FROM students
                WHERE student_id = ?
            ");

            $checkStudent->bind_param("s", $student_id);
            $checkStudent->execute();

            if ($checkStudent->get_result()->num_rows == 0) {
                throw new Exception("Student not found!");
            }

            // Verify course and semester
            $checkCourse = $conn->prepare("
                SELECT course_id
                FROM courses
                WHERE course_id = ?
                AND semester_id = ?
            ");

            $checkCourse->bind_param("ii", $course_id, $semester_id);
            $checkCourse->execute();

            if ($checkCourse->get_result()->num_rows == 0) {
                throw new Exception("Invalid course or semester!");
            }

            // Find or create enrollment
            $checkEnrollment = $conn->prepare("
                SELECT enrollment_id
                FROM enrollments
                WHERE student_id = ?
                AND course_id = ?
                AND semester_id = ?
                LIMIT 1
            ");

            $checkEnrollment->bind_param(
                "sii",
                $student_id,
                $course_id,
                $semester_id
            );

            $checkEnrollment->execute();
            $enrollment = $checkEnrollment->get_result()->fetch_assoc();

            if ($enrollment) {

                $enrollment_id = intval($enrollment['enrollment_id']);

            } else {

                $insertEnrollment = $conn->prepare("
                    INSERT INTO enrollments
                    (student_id, course_id, semester_id)
                    VALUES (?, ?, ?)
                ");

                $insertEnrollment->bind_param(
                    "sii",
                    $student_id,
                    $course_id,
                    $semester_id
                );

                if (!$insertEnrollment->execute()) {
                    throw new Exception("Failed to create enrollment!");
                }

                $enrollment_id = $conn->insert_id;
            }

            // Check duplicate result
            $checkResult = $conn->prepare("
                SELECT result_id
                FROM results
                WHERE enrollment_id = ?
            ");

            $checkResult->bind_param("i", $enrollment_id);
            $checkResult->execute();

            if ($checkResult->get_result()->num_rows > 0) {
                throw new Exception("Result already exists for this student and course!");
            }

            // Insert result
            $insertResult = $conn->prepare("
                INSERT INTO results
                (enrollment_id, marks, grade, grade_point)
                VALUES (?, ?, ?, ?)
            ");

            $insertResult->bind_param(
                "idsd",
                $enrollment_id,
                $marks,
                $grade,
                $point
            );

            if (!$insertResult->execute()) {
                throw new Exception("Failed to add result!");
            }

            $message = "<div class='alert alert-success'>
                Result Added Successfully!
            </div>";

        } catch (Exception $e) {

            $message = "<div class='alert alert-danger'>"
                . htmlspecialchars($e->getMessage()) .
                "</div>";
        }
    }
}

// Load departments and semesters
$departments = mysqli_query($conn, "
    SELECT department_id, department_name
    FROM departments
    ORDER BY department_id
");

$semesters = mysqli_query($conn, "
    SELECT semester_id, semester_name
    FROM semesters
    ORDER BY semester_id
");
?>

<div class="card border-0 shadow-sm bg-white rounded-3">

    <div class="card-header bg-primary text-white py-3 fs-5 fw-bold d-flex align-items-center">
        <i class="fa-solid fa-plus me-2"></i> Add Student Result
    </div>

    <div class="card-body p-4">

        <?php echo $message; ?>

        <form id="add-result-form">

            <div class="row">

                <div class="col-md-6 mb-3">
                    <label class="form-label">Department</label>

                    <select name="department_id" id="department"
                            class="form-select" required>

                        <option value="">Select Department</option>

                        <?php while ($department = mysqli_fetch_assoc($departments)): ?>

                            <option value="<?php echo $department['department_id']; ?>">
                                <?php echo htmlspecialchars($department['department_name']); ?>
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Semester</label>

                    <select name="semester_id" id="semester"
                            class="form-select" required>

                        <option value="">Select Semester</option>

                        <?php while ($semester = mysqli_fetch_assoc($semesters)): ?>

                            <option value="<?php echo $semester['semester_id']; ?>">
                                <?php echo htmlspecialchars($semester['semester_name']); ?>
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Student</label>

                    <select name="student_id" id="student"
                            class="form-select" required>

                        <option value="">Select Department First</option>

                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Course</label>

                    <select name="course_id" id="course"
                            class="form-select" required>

                        <option value="">Select Department and Semester First</option>

                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Marks</label>

                    <input type="number" name="marks"
                           class="form-control"
                           min="0" max="100" step="0.01"
                           placeholder="Enter Marks" required>
                </div>

            </div>

            <button type="submit" class="btn btn-success px-4">
                Save Result
            </button>

            <button type="button" id="btn-back-results"
                    class="btn btn-secondary px-4">
                Back
            </button>

        </form>

    </div>
</div>

<script>

// Load students
$('#department').change(function() {

    let department_id = $(this).val();

    $('#student').html('<option value="">Loading Students...</option>');

    if (!department_id) {
        $('#student').html('<option value="">Select Department First</option>');
        return;
    }

    $.getJSON('admin_add_result.php', {
        action: 'students',
        department_id: department_id
    }, function(data) {

        $('#student').html('<option value="">Select Student</option>');

        $.each(data, function(i, item) {

            $('#student').append(
                $('<option>', {
                    value: item.student_id,
                    text: item.student_id + ' - ' + item.name
                })
            );

        });

    });

    loadCourses();

});

// Load courses
$('#semester').change(function() {
    loadCourses();
});

function loadCourses() {

    let department_id = $('#department').val();
    let semester_id = $('#semester').val();

    if (!department_id || !semester_id) {
        $('#course').html('<option value="">Select Department and Semester First</option>');
        return;
    }

    $('#course').html('<option value="">Loading Courses...</option>');

    $.getJSON('admin_add_result.php', {
        action: 'courses',
        department_id: department_id,
        semester_id: semester_id
    }, function(data) {

        $('#course').html('<option value="">Select Course</option>');

        $.each(data, function(i, item) {

            $('#course').append(
                $('<option>', {
                    value: item.course_id,
                    text: item.course_code + ' - ' + item.course_name
                })
            );

        });

    });

}

// Back button
$('#btn-back-results').click(function() {
    loadPageContent('admin_manage_results.php');
});

// Submit form
$('#add-result-form').on('submit', function(e) {

    e.preventDefault();

    let formData = $(this).serialize() + '&save=1';

    $.ajax({

        url: 'admin_add_result.php',
        type: 'POST',
        data: formData,

        success: function(data) {
            $('#dynamic-content').html(data);
        },

        error: function() {
            alert('Error adding result!');
        }

    });

});

</script>
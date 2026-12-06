<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin'])) {
    exit("Unauthorized access!");
}

include("db_connect.php");

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$stmt = $conn->prepare("
    SELECT
        r.result_id,
        r.marks,
        r.grade,
        r.grade_point,
        e.student_id,
        e.course_id,
        e.semester_id,
        s.name AS student_name,
        c.course_code,
        c.course_name
    FROM results r
    LEFT JOIN enrollments e ON r.enrollment_id = e.enrollment_id
    LEFT JOIN students s ON e.student_id = s.student_id
    LEFT JOIN courses c ON e.course_id = c.course_id
    WHERE r.result_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) {
    echo "<div class='alert alert-danger'>Result not found!</div>";
    exit();
}

$message = "";

if (isset($_POST['update'])) {

    $marks = filter_var($_POST['marks'], FILTER_VALIDATE_FLOAT);
    $semester_id = intval($_POST['semester_id']);

    if ($marks === false || $marks < 0 || $marks > 100) {
        $message = "<div class='alert alert-danger'>Enter valid marks between 0 and 100.</div>";
    } else {

        // Existing grading rules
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

        // Check selected semester
        $check = $conn->prepare("
            SELECT semester_id
            FROM semesters
            WHERE semester_id = ?
        ");
        $check->bind_param("i", $semester_id);
        $check->execute();

        if ($check->get_result()->num_rows === 0) {
            $message = "<div class='alert alert-danger'>Invalid semester selected.</div>";
        } else {

            try {
                $conn->begin_transaction();

                // Update result
                $updateResult = $conn->prepare("
                    UPDATE results
                    SET marks = ?, grade = ?, grade_point = ?
                    WHERE result_id = ?
                ");

                $updateResult->bind_param(
                    "dsdi",
                    $marks,
                    $grade,
                    $point,
                    $id
                );

                $updateResult->execute();

                // Update semester in enrollment
                $updateEnrollment = $conn->prepare("
                    UPDATE enrollments
                    SET semester_id = ?
                    WHERE student_id = ?
                    AND course_id = ?
                ");

                $updateEnrollment->bind_param(
                    "isi",
                    $semester_id,
                    $row['student_id'],
                    $row['course_id']
                );

                $updateEnrollment->execute();

                $conn->commit();

                $message = "<div class='alert alert-success'>Result Updated Successfully!</div>";

                // Reload latest data
                $row['marks'] = $marks;
                $row['grade'] = $grade;
                $row['grade_point'] = $point;
                $row['semester_id'] = $semester_id;

            } catch (Exception $e) {
                $conn->rollback();
                $message = "<div class='alert alert-danger'>Failed to update result.</div>";
            }
        }
    }
}

// Load semesters
$semesters = mysqli_query($conn, "
    SELECT semester_id, semester_name
    FROM semesters
    ORDER BY semester_id
");
?>

<div class="card border-0 shadow-sm bg-white rounded-3">

    <div class="card-header bg-warning text-dark py-3 fs-5 fw-bold d-flex align-items-center">
        <i class="fa-solid fa-pen-to-square me-2"></i>
        Edit Result
    </div>

    <div class="card-body p-4">

        <?php echo $message; ?>

        <form id="edit-result-form">

            <div class="mb-3">
                <label>Student ID</label>
                <input type="text" class="form-control"
                       value="<?php echo htmlspecialchars($row['student_id']); ?>"
                       readonly>
            </div>

            <div class="mb-3">
                <label>Student Name</label>
                <input type="text" class="form-control"
                       value="<?php echo htmlspecialchars($row['student_name']); ?>"
                       readonly>
            </div>

            <div class="mb-3">
                <label>Course Code</label>
                <input type="text" class="form-control"
                       value="<?php echo htmlspecialchars($row['course_code']); ?>"
                       readonly>
            </div>

            <div class="mb-3">
                <label>Semester</label>
                <select name="semester_id" class="form-select" required>

                    <?php while ($sem = mysqli_fetch_assoc($semesters)): ?>

                        <option value="<?php echo $sem['semester_id']; ?>"
                            <?php echo ($sem['semester_id'] == $row['semester_id']) ? 'selected' : ''; ?>>

                            <?php echo htmlspecialchars($sem['semester_name']); ?>

                        </option>

                    <?php endwhile; ?>

                </select>
            </div>

            <div class="mb-3">
                <label>Marks</label>
                <input type="number" name="marks"
                       class="form-control"
                       min="0" max="100" step="0.01"
                       value="<?php echo htmlspecialchars($row['marks']); ?>"
                       required>
            </div>

            <div class="mb-3">
                <label>Grade</label>
                <input type="text" class="form-control"
                       value="<?php echo htmlspecialchars($row['grade']); ?>"
                       readonly>
            </div>

            <div class="mb-3">
                <label>Grade Point</label>
                <input type="text" class="form-control"
                       value="<?php echo htmlspecialchars($row['grade_point']); ?>"
                       readonly>
            </div>

            <button type="submit" class="btn btn-success px-4">
                Update Result
            </button>

            <button type="button" id="btn-back-results"
                    class="btn btn-secondary px-4">
                Back
            </button>

        </form>

    </div>
</div>

<script>

$('#btn-back-results').click(function() {
    loadPageContent('admin_manage_results.php');
});

$('#edit-result-form').on('submit', function(e) {

    e.preventDefault();

    var formData = $(this).serialize() + "&update=1";

    $.ajax({
        url: 'admin_edit_result.php?id=<?php echo $id; ?>',
        type: 'POST',
        data: formData,

        success: function(data) {
            $('#dynamic-content').html(data);
        },

        error: function() {
            alert('Error updating result!');
        }
    });

});

</script>
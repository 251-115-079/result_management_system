<?php
session_start();
include("db_connect.php");

if (!isset($_SESSION['admin'])) {
    exit("Unauthorized access!");
}

$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

$stmt = $conn->prepare("SELECT * FROM courses WHERE course_id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    exit("<div class='alert alert-danger'>Course not found!</div>");
}

$message = "";

if (isset($_POST['update_course'])) {

    $course_code = trim($_POST['course_code']);
    $course_name = trim($_POST['course_name']);
    $credit = floatval($_POST['credit']);
    $department_id = intval($_POST['department_id']);

    $update = $conn->prepare("
        UPDATE courses
        SET course_code = ?, course_name = ?, credit = ?, department_id = ?
        WHERE course_id = ?
    ");

    $update->bind_param(
        "ssdii",
        $course_code,
        $course_name,
        $credit,
        $department_id,
        $course_id
    );

    if ($update->execute()) {

        $message = "<div class='alert alert-success'>Course Updated Successfully!</div>";

        $stmt = $conn->prepare("SELECT * FROM courses WHERE course_id = ?");
        $stmt->bind_param("i", $course_id);
        $stmt->execute();
        $course = $stmt->get_result()->fetch_assoc();

    } else {
        $message = "<div class='alert alert-danger'>Update Failed!</div>";
    }
}
?>

<div class="card border-0 shadow-sm bg-white rounded-3">

    <div class="card-header bg-warning text-dark py-3 fs-5 fw-bold d-flex align-items-center">
        <i class="fa-solid fa-pen-to-square me-2"></i> Edit Course
    </div>

    <div class="card-body p-4">

        <?php echo $message; ?>

        <form id="edit-course-form">

            <div class="mb-3">
                <label>Course Code</label>
                <input type="text" name="course_code" class="form-control"
                       value="<?php echo htmlspecialchars($course['course_code']); ?>" required>
            </div>

            <div class="mb-3">
                <label>Course Name</label>
                <input type="text" name="course_name" class="form-control"
                       value="<?php echo htmlspecialchars($course['course_name']); ?>" required>
            </div>

            <div class="mb-3">
                <label>Credit</label>
                <input type="number" step="0.5" name="credit" class="form-control"
                       value="<?php echo htmlspecialchars($course['credit']); ?>" required>
            </div>

            <div class="mb-3">
                <label>Department</label>

                <select name="department_id" class="form-select" required>

                    <?php
                    $departments = mysqli_query(
                        $conn,
                        "SELECT * FROM departments ORDER BY department_name"
                    );

                    while ($d = mysqli_fetch_assoc($departments)) {

                        $selected = ($course['department_id'] == $d['department_id'])
                            ? "selected"
                            : "";

                        echo "<option value='" . $d['department_id'] . "' $selected>"
                            . htmlspecialchars($d['department_name'])
                            . "</option>";
                    }
                    ?>

                </select>
            </div>

            <button type="submit" name="update_course" class="btn btn-success px-4">
                Update Course
            </button>

            <button type="button" id="btn-back-courses" class="btn btn-secondary px-4">
                Back
            </button>

        </form>

    </div>
</div>

<script>

$('#btn-back-courses').click(function() {
    loadPageContent('admin_manage_courses.php');
});

$('#edit-course-form').on('submit', function(e) {

    e.preventDefault();

    var formData = $(this).serialize() + "&update_course=1";

    $.ajax({
        url: 'admin_edit_course.php?course_id=<?php echo $course_id; ?>',
        type: 'POST',
        data: formData,

        success: function(data) {
            $('#dynamic-content').html(data);
        },

        error: function() {
            $('#dynamic-content').html(
                '<div class="alert alert-danger">Update failed!</div>'
            );
        }
    });

});

</script>
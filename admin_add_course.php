<?php
session_start();
include("db_connect.php");

if (!isset($_SESSION['admin'])) {
    exit("Unauthorized access!");
}

$message = "";

if (isset($_POST['add_course'])) {

    $course_code = trim($_POST['course_code']);
    $course_name = trim($_POST['course_name']);
    $credit = floatval($_POST['credit']);
    $department_id = intval($_POST['department_id']);

    // Check duplicate course code
    $check = $conn->prepare(
        "SELECT course_id FROM courses WHERE course_code = ?"
    );
    $check->bind_param("s", $course_code);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {

        $message = "<div class='alert alert-danger'>Course Code Already Exists.</div>";

    } else {

        $insert = $conn->prepare("
            INSERT INTO courses
            (course_code, course_name, credit, department_id)
            VALUES (?, ?, ?, ?)
        ");

        $insert->bind_param(
            "ssdi",
            $course_code,
            $course_name,
            $credit,
            $department_id
        );

        if ($insert->execute()) {
            $message = "<div class='alert alert-success'>Course Added Successfully.</div>";
        } else {
            $message = "<div class='alert alert-danger'>Failed to Add Course: "
                . htmlspecialchars($insert->error) . "</div>";
        }
    }
}
?>

<div class="card border-0 shadow-sm bg-white rounded-3">

    <div class="card-header bg-success text-white py-3 fs-5 fw-bold d-flex align-items-center">
        <i class="fa-solid fa-book-medical me-2"></i> Add New Course
    </div>

    <div class="card-body p-4">

        <?php echo $message; ?>

        <form id="add-course-form">

            <div class="mb-3">
                <label>Course Code</label>
                <input type="text" name="course_code" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Course Name</label>
                <input type="text" name="course_name" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Credit</label>
                <input type="number" step="0.5" min="0.5"
                       name="credit" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Department</label>

                <select name="department_id" class="form-select" required>
                    <option value="">Select Department</option>

                    <?php
                    $result = mysqli_query(
                        $conn,
                        "SELECT * FROM departments ORDER BY department_name"
                    );

                    while ($row = mysqli_fetch_assoc($result)) {
                        echo "<option value='" . $row['department_id'] . "'>"
                            . htmlspecialchars($row['department_name'])
                            . "</option>";
                    }
                    ?>

                </select>
            </div>

            <button type="submit" name="add_course" class="btn btn-success px-4">
                Add Course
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

$('#add-course-form').on('submit', function(e) {

    e.preventDefault();

    var formData = $(this).serialize() + "&add_course=1";

    $.ajax({
        url: 'admin_add_course.php',
        type: 'POST',
        data: formData,

        success: function(data) {
            $('#dynamic-content').html(data);
        },

        error: function() {
            $('#dynamic-content').html(
                '<div class="alert alert-danger">Error adding course!</div>'
            );
        }
    });

});

</script>
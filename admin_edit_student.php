<?php
session_start();
include("db_connect.php");

if (!isset($_SESSION['admin'])) {
    echo "<div class='alert alert-danger'>Please login as Admin.</div>";
    exit();
}

if (!isset($_GET['student_id'])) {
    echo "<div class='alert alert-danger'>Student ID missing!</div>";
    exit();
}

$student_id = trim($_GET['student_id']);
$message = "";

// Update student
if (isset($_POST['update_student'])) {

    $student_name = trim($_POST['student_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $department_id = (int)$_POST['department_id'];

    $stmt = $conn->prepare(
        "UPDATE students
         SET name = ?, email = ?, phone = ?, department_id = ?
         WHERE student_id = ?"
    );

    $stmt->bind_param(
        "sssis",
        $student_name,
        $email,
        $phone,
        $department_id,
        $student_id
    );

    if ($stmt->execute()) {
        $message = "<div class='alert alert-success'>Student updated successfully!</div>";
    } else {
        $message = "<div class='alert alert-danger'>Update Failed: " .
            htmlspecialchars($stmt->error) . "</div>";
    }

    $stmt->close();
}

// Get student information
$stmt = $conn->prepare(
    "SELECT * FROM students WHERE student_id = ?"
);
$stmt->bind_param("s", $student_id);
$stmt->execute();

$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

if (!$student) {
    echo "<div class='alert alert-danger'>Student not found!</div>";
    exit();
}

// Get departments
$department = mysqli_query(
    $conn,
    "SELECT * FROM departments ORDER BY department_name"
);
?>

<div class="card border-0 shadow-sm bg-white rounded-3">

    <div class="card-header bg-warning text-dark py-3 fs-5 fw-bold d-flex align-items-center">
        <i class="fa-solid fa-pen-to-square me-2"></i> Edit Student
    </div>

    <div class="card-body p-4">

        <?php echo $message; ?>

        <form id="edit-student-form">

            <div class="mb-3">
                <label>Student ID</label>
                <input type="text" class="form-control"
                    value="<?php echo htmlspecialchars($student['student_id']); ?>" disabled>
            </div>

            <div class="mb-3">
                <label>Student Name</label>
                <input type="text" name="student_name" class="form-control"
                    value="<?php echo htmlspecialchars($student['name']); ?>" required>
            </div>

            <div class="mb-3">
                <label>Email</label>
                <input type="email" name="email" class="form-control"
                    value="<?php echo htmlspecialchars($student['email']); ?>" required>
            </div>

            <div class="mb-3">
                <label>Phone</label>
                <input type="text" name="phone" class="form-control"
                    value="<?php echo htmlspecialchars($student['phone']); ?>" required>
            </div>

            <div class="mb-3">
                <label>Department</label>

                <select name="department_id" class="form-select" required>

                    <?php
                    while ($d = mysqli_fetch_assoc($department)) {
                        $selected = (
                            $student['department_id'] == $d['department_id']
                        ) ? "selected" : "";
                    ?>

                        <option value="<?php echo $d['department_id']; ?>" <?php echo $selected; ?>>
                            <?php echo htmlspecialchars($d['department_name']); ?>
                        </option>

                    <?php } ?>

                </select>
            </div>

            <button type="submit" name="update_student" class="btn btn-success px-4">
                Update Student
            </button>

            <button type="button" id="btn-back-students" class="btn btn-secondary px-4">
                Back
            </button>

        </form>
    </div>
</div>

<script>
$('#btn-back-students').click(function(){
    loadPageContent('admin_manage_students.php');
});

$('#edit-student-form').on('submit', function(e){
    e.preventDefault();

    var formData = $(this).serialize() + "&update_student=1";

    $.ajax({
        url: 'admin_edit_student.php?student_id=<?php echo urlencode($student_id); ?>',
        type: 'POST',
        data: formData,

        success: function(data) {
            $('#dynamic-content').html(data);
        },

        error: function() {
            $('#dynamic-content').html(
                '<div class="alert alert-danger">Error updating student.</div>'
            );
        }
    });
});
</script>
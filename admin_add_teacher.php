<?php
session_start();
include("db_connect.php");

$message = "";

if (isset($_POST['add_teacher'])) {

    $teacher_name = trim($_POST['teacher_name']);
    $designation  = trim($_POST['designation']);
    $email        = trim($_POST['email']);
    $password     = $_POST['password'];
    $department_id = intval($_POST['department_id']);

    // Check duplicate email
    $check = $conn->prepare("SELECT teacher_id FROM teachers WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $checkResult = $check->get_result();

    if ($checkResult->num_rows > 0) {
        $message = "<div class='alert alert-danger'>Email already exists!</div>";
    } else {

        // Insert teacher
        $stmt = $conn->prepare(
            "INSERT INTO teachers 
            (department_id, teacher_name, designation, email, password)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "issss",
            $department_id,
            $teacher_name,
            $designation,
            $email,
            $password
        );

        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>Teacher Added Successfully.</div>";
        } else {
            $message = "<div class='alert alert-danger'>Failed to Add Teacher: "
                     . htmlspecialchars($stmt->error) . "</div>";
        }
    }
}

// Get departments
$departments = $conn->query(
    "SELECT department_id, department_name 
     FROM departments ORDER BY department_id"
);
?>

<div class="card border-0 shadow-sm bg-white rounded-3">
    <div class="card-header bg-success text-white py-3 fs-5 fw-bold d-flex align-items-center">
        <i class="fa-solid fa-user-plus me-2"></i> Add New Teacher
    </div>

    <div class="card-body p-4">

        <?php echo $message; ?>

        <form id="add-teacher-form">

            <div class="mb-3">
                <label>Teacher Name</label>
                <input type="text" name="teacher_name" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Department</label>
                <select name="department_id" class="form-select" required>
                    <option value="">Select Department</option>
                    <?php while ($dept = $departments->fetch_assoc()) { ?>
                        <option value="<?php echo $dept['department_id']; ?>">
                            <?php echo htmlspecialchars($dept['department_name']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="mb-3">
                <label>Designation</label>
                <select name="designation" class="form-select" required>
                    <option value="">Select Designation</option>
                    <option value="Senior Lecturer">Senior Lecturer</option>
                    <option value="Lecturer">Lecturer</option>
                </select>
            </div>

            <div class="mb-3">
                <label>Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-success px-4">
                Save Teacher
            </button>

            <button type="button" id="btn-back-teachers" class="btn btn-secondary px-4">
                Back
            </button>

        </form>
    </div>
</div>

<script>
$('#btn-back-teachers').click(function(){
    loadPageContent('admin_manage_teachers.php');
});

$('#add-teacher-form').on('submit', function(e){
    e.preventDefault();

    var formData = $(this).serialize() + "&add_teacher=1";

    $.ajax({
        url: 'admin_add_teacher.php',
        type: 'POST',
        data: formData,
        success: function(data) {
            $('#dynamic-content').html(data);
        },
        error: function() {
            alert("Error occurred!");
        }
    });
});
</script>
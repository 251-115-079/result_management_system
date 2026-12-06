<?php
session_start();
include("db_connect.php");

if (!isset($_SESSION['admin'])) {
    echo "<div class='alert alert-danger'>Please login as Admin.</div>";
    exit();
}

$message = "";

if (isset($_POST['add_student'])) {

    $student_id = trim($_POST['student_id']);
    $student_name = trim($_POST['student_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $department_id = (int)$_POST['department_id'];

    // Check duplicate Student ID
    $check = $conn->prepare(
        "SELECT student_id FROM students WHERE student_id = ?"
    );
    $check->bind_param("s", $student_id);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $message = "<div class='alert alert-danger'>Student ID already exists!</div>";
    } else {

        $conn->begin_transaction();

        try {
            // Add student
            $stmt = $conn->prepare(
                "INSERT INTO students
                (student_id, name, email, phone, department_id)
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssssi",
                $student_id,
                $student_name,
                $email,
                $phone,
                $department_id
            );

            $stmt->execute();

            // Create student login (password = Student ID)
            $password = $student_id;

            $login = $conn->prepare(
                "INSERT INTO student_login (student_id, password)
                 VALUES (?, ?)"
            );

            $login->bind_param("ss", $student_id, $password);
            $login->execute();

            $conn->commit();

            $message = "<div class='alert alert-success'>Student Added Successfully.</div>";

        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $message = "<div class='alert alert-danger'>Error: " .
                htmlspecialchars($e->getMessage()) . "</div>";
        }
    }

    $check->close();
}

// Load departments
$department_res = mysqli_query(
    $conn,
    "SELECT department_id, department_name
     FROM departments
     ORDER BY department_name ASC"
);
?>

<div class="card border-0 shadow-sm bg-white rounded-3">

    <div class="card-header bg-success text-white py-3 fs-5 fw-bold d-flex align-items-center">
        <i class="fa-solid fa-user-plus me-2"></i> Add New Student
    </div>

    <div class="card-body p-4">

        <?php echo $message; ?>

        <form id="add-student-form">

            <div class="mb-3">
                <label>Student ID</label>
                <input type="text" name="student_id" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Student Name</label>
                <input type="text" name="student_name" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Phone</label>
                <input type="text" name="phone" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Department</label>

                <select name="department_id" class="form-control" required>
                    <option value="">Select Department</option>

                    <?php
                    if ($department_res) {
                        while ($row = mysqli_fetch_assoc($department_res)) {
                    ?>
                        <option value="<?php echo $row['department_id']; ?>">
                            <?php echo htmlspecialchars($row['department_name']); ?>
                        </option>
                    <?php
                        }
                    }
                    ?>
                </select>
            </div>

            <button type="submit" name="add_student" class="btn btn-success px-4">
                Add Student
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

$('#add-student-form').on('submit', function(e){
    e.preventDefault();

    var formData = $(this).serialize() + "&add_student=1";

    $.ajax({
        url: 'admin_add_student.php',
        type: 'POST',
        data: formData,

        success: function(data) {
            $('#dynamic-content').html(data);
        },

        error: function() {
            $('#dynamic-content').html(
                '<div class="alert alert-danger">Error adding student.</div>'
            );
        }
    });
});
</script>
<?php
session_start();
include("db_connect.php");

if (!isset($_SESSION['admin'])) {
    exit("Unauthorized access!");
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$message = "";

// Update teacher
if (isset($_POST['update_teacher'])) {

    $teacher_name = trim($_POST['teacher_name']);
    $department_id = intval($_POST['department_id']);
    $designation = trim($_POST['designation']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Check duplicate email
    $check = $conn->prepare(
        "SELECT teacher_id FROM teachers WHERE email = ? AND teacher_id != ?"
    );
    $check->bind_param("si", $email, $id);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        $message = "<div class='alert alert-danger'>Email already exists!</div>";
    } else {

        if ($password != "") {
            $stmt = $conn->prepare(
                "UPDATE teachers
                 SET teacher_name=?, department_id=?, designation=?, email=?, password=?
                 WHERE teacher_id=?"
            );

            $stmt->bind_param(
                "sisssi",
                $teacher_name,
                $department_id,
                $designation,
                $email,
                $password,
                $id
            );
        } else {
            $stmt = $conn->prepare(
                "UPDATE teachers
                 SET teacher_name=?, department_id=?, designation=?, email=?
                 WHERE teacher_id=?"
            );

            $stmt->bind_param(
                "sissi",
                $teacher_name,
                $department_id,
                $designation,
                $email,
                $id
            );
        }

        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>Teacher Updated Successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Update Failed: "
                     . htmlspecialchars($stmt->error) . "</div>";
        }
    }
}

// Get teacher information
$stmt = $conn->prepare("SELECT * FROM teachers WHERE teacher_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();

if (!$teacher) {
    exit("<div class='alert alert-danger'>Teacher not found!</div>");
}

// Get departments
$departments = $conn->query(
    "SELECT * FROM departments ORDER BY department_id"
);
?>

<div class="card border-0 shadow-sm rounded-3">

    <div class="card-header bg-warning text-dark py-3 fs-5 fw-bold">
        <i class="fa-solid fa-user-pen me-2"></i> Edit Teacher
    </div>

    <div class="card-body p-4">

        <?php echo $message; ?>

        <form id="edit-teacher-form">

            <input type="hidden" name="id" value="<?php echo $id; ?>">

            <div class="mb-3">
                <label>Teacher Name</label>
                <input type="text" name="teacher_name"
                       class="form-control"
                       value="<?php echo htmlspecialchars($teacher['teacher_name']); ?>"
                       required>
            </div>

            <div class="mb-3">
                <label>Department</label>
                <select name="department_id" class="form-select" required>
                    <?php while ($dept = $departments->fetch_assoc()) { ?>
                        <option value="<?php echo $dept['department_id']; ?>"
                            <?php echo ($teacher['department_id'] == $dept['department_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept['department_name']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="mb-3">
                <label>Designation</label>
                <select name="designation" class="form-select" required>
                    <option value="Senior Lecturer"
                        <?php echo ($teacher['designation'] == 'Senior Lecturer') ? 'selected' : ''; ?>>
                        Senior Lecturer
                    </option>

                    <option value="Lecturer"
                        <?php echo ($teacher['designation'] == 'Lecturer') ? 'selected' : ''; ?>>
                        Lecturer
                    </option>
                </select>
            </div>

            <div class="mb-3">
                <label>Email</label>
                <input type="email" name="email"
                       class="form-control"
                       value="<?php echo htmlspecialchars($teacher['email']); ?>"
                       required>
            </div>

            <div class="mb-3">
                <label>New Password</label>
                <input type="password" name="password"
                       class="form-control"
                       placeholder="Leave blank to keep current password">
            </div>

            <button type="submit" class="btn btn-warning px-4">
                Update Teacher
            </button>

            <button type="button" id="back-teachers" class="btn btn-secondary px-4">
                Back
            </button>

        </form>
    </div>
</div>

<script>
$('#back-teachers').click(function(){
    loadPageContent('admin_manage_teachers.php');
});

$('#edit-teacher-form').on('submit', function(e){
    e.preventDefault();

    $.ajax({
        url: 'admin_edit_teacher.php?id=<?php echo $id; ?>',
        type: 'POST',
        data: $(this).serialize() + '&update_teacher=1',
        success: function(data){
            $('#dynamic-content').html(data);
        },
        error: function(){
            alert('Error updating teacher!');
        }
    });
});
</script>
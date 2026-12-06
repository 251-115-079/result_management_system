<?php
session_start();
include("db_connect.php");

if (!isset($_SESSION['admin'])) {
    exit("Unauthorized access!");
}

$message = "";

if (isset($_POST['save'])) {

    $department_name = trim($_POST['department_name']);

    $check = $conn->prepare("
        SELECT department_id
        FROM departments
        WHERE department_name = ?
    ");

    $check->bind_param("s", $department_name);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {

        $message = "<div class='alert alert-danger'>Department already exists!</div>";

    } else {

        $insert = $conn->prepare("
            INSERT INTO departments (department_name)
            VALUES (?)
        ");

        $insert->bind_param("s", $department_name);

        if ($insert->execute()) {
            $message = "<div class='alert alert-success'>Department Added Successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Failed to Add Department!</div>";
        }
    }
}
?>

<div class="card border-0 shadow-sm bg-white rounded-3">

    <div class="card-header bg-success text-white py-3 fs-5 fw-bold d-flex align-items-center">
        <i class="fa-solid fa-plus me-2"></i> Add New Department
    </div>

    <div class="card-body p-4">

        <?php echo $message; ?>

        <form id="add-batch-form">

            <div class="mb-3">
                <label class="form-label">Department Name</label>

                <input type="text"
                       name="department_name"
                       class="form-control"
                       placeholder="Example: CSE"
                       required>
            </div>

            <button type="submit" name="save" class="btn btn-success px-4">
                Save Department
            </button>

            <button type="button" id="btn-back-batches" class="btn btn-secondary px-4">
                Back
            </button>

        </form>

    </div>
</div>

<script>

$('#btn-back-batches').click(function() {
    loadPageContent('admin_manage_batches.php');
});

$('#add-batch-form').on('submit', function(e) {

    e.preventDefault();

    var formData = $(this).serialize() + "&save=1";

    $.ajax({
        url: 'admin_add_batch.php',
        type: 'POST',
        data: formData,

        success: function(data) {
            $('#dynamic-content').html(data);
        },

        error: function() {
            $('#dynamic-content').html(
                '<div class="alert alert-danger">Error adding department!</div>'
            );
        }
    });

});

</script>
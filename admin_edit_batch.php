<?php
session_start();
include("db_connect.php");

if (!isset($_SESSION['admin'])) {
    exit("Unauthorized access!");
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$stmt = $conn->prepare(
    "SELECT * FROM departments WHERE department_id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();

$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    exit("<div class='alert alert-danger'>Department not found!</div>");
}

$message = "";

if (isset($_POST['update'])) {

    $department_name = trim($_POST['department_name']);

    $check = $conn->prepare("
        SELECT department_id
        FROM departments
        WHERE department_name = ? AND department_id <> ?
    ");

    $check->bind_param("si", $department_name, $id);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {

        $message = "<div class='alert alert-danger'>Department Name already exists!</div>";

    } else {

        $update = $conn->prepare("
            UPDATE departments
            SET department_name = ?
            WHERE department_id = ?
        ");

        $update->bind_param("si", $department_name, $id);

        if ($update->execute()) {

            $message = "<div class='alert alert-success'>Department Updated Successfully!</div>";

            $row['department_name'] = $department_name;

        } else {

            $message = "<div class='alert alert-danger'>Update Failed!</div>";

        }
    }
}
?>

<div class="card border-0 shadow-sm bg-white rounded-3">

    <div class="card-header bg-warning text-dark py-3 fs-5 fw-bold d-flex align-items-center">
        <i class="fa-solid fa-pen-to-square me-2"></i> Edit Department
    </div>

    <div class="card-body p-4">

        <?php echo $message; ?>

        <form id="edit-batch-form">

            <div class="mb-3">
                <label class="form-label">Department ID</label>

                <input type="text"
                       class="form-control"
                       value="<?php echo htmlspecialchars($row['department_id']); ?>"
                       readonly>
            </div>

            <div class="mb-3">
                <label class="form-label">Department Name</label>

                <input type="text"
                       name="department_name"
                       class="form-control"
                       value="<?php echo htmlspecialchars($row['department_name']); ?>"
                       required>
            </div>

            <button type="submit" name="update" class="btn btn-success px-4">
                Update Department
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

$('#edit-batch-form').on('submit', function(e) {

    e.preventDefault();

    var formData = $(this).serialize() + "&update=1";

    $.ajax({
        url: 'admin_edit_batch.php?id=<?php echo $id; ?>',
        type: 'POST',
        data: formData,

        success: function(data) {
            $('#dynamic-content').html(data);
        },

        error: function() {
            $('#dynamic-content').html(
                '<div class="alert alert-danger">Update Failed!</div>'
            );
        }
    });

});

</script>
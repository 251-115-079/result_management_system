<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin'])) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        exit("Unauthorized access!");
    }

    header("Location: admin_login.php");
    exit();
}

include("db_connect.php");

$search = "";

if (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
}

$sql = "SELECT * FROM departments";

if ($search !== "") {
    $sql .= " WHERE department_name LIKE '%$search%'";
}

$sql .= " ORDER BY department_id ASC";

$query = mysqli_query($conn, $sql);

if (!$query) {
    die("Query Error: " . mysqli_error($conn));
}

if (!isset($_SERVER['HTTP_X_REQUESTED_WITH'])):
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Manage Departments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6f9;
            padding: 20px;
        }
    </style>
</head>
<body>
<?php endif; ?>

<div class="card border-0 shadow-sm bg-white rounded-3">

    <div class="card-header bg-primary text-white py-3 fs-5 fw-bold">
        Manage Departments
    </div>

    <div class="card-body p-4">

        <div class="row mb-3 align-items-center">

            <div class="col-md-6 d-flex gap-2 mb-3 mb-md-0">

                <a href="#" onclick="loadPageContent('admin_add_batch.php'); return false;"
                   class="btn btn-success">
                    <i class="fa-solid fa-plus me-1"></i> Add Department
                </a>

                <a href="admin_dashboard.php" class="btn btn-dark px-3">
                    Dashboard
                </a>

            </div>

            <div class="col-md-6">
                <form id="department-search-form" method="GET">

                    <div class="input-group">

                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Search Department..."
                               value="<?php echo htmlspecialchars($search); ?>">

                        <button class="btn btn-primary px-4" type="submit">
                            Search
                        </button>

                    </div>

                </form>
            </div>

        </div>

        <div class="table-responsive">

            <table class="table table-bordered table-striped table-hover align-middle m-0 text-center">

                <thead>
                    <tr class="table-primary">

                        <th style="background:#0d6efd; color:white;" class="py-3">
                            Department ID
                        </th>

                        <th style="background:#0d6efd; color:white;" class="py-3">
                            Department Name
                        </th>

                        <th style="background:#0d6efd; color:white;" class="py-3" width="180">
                            Action
                        </th>

                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($query) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($query)): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($row['department_id']); ?>
                                </td>

                                <td class="fw-bold">
                                    <?php echo htmlspecialchars($row['department_name']); ?>
                                </td>

                                <td>

                                    <div class="d-flex justify-content-center gap-1">

                                        <a href="#"
                                           onclick="loadPageContent('admin_edit_batch.php?id=<?php echo urlencode($row['department_id']); ?>'); return false;"
                                           class="btn btn-warning btn-sm px-2">
                                            Edit
                                        </a>

                                        <a href="#"
                                           onclick="if(confirm('Are you sure you want to delete this department?')) { loadPageContent('admin_delete_batch.php?id=<?php echo urlencode($row['department_id']); ?>'); } return false;"
                                           class="btn btn-danger btn-sm px-3">
                                            Delete
                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="text-center text-danger py-4 fw-bold">
                                No Department Found
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>
</div>

<script>

$('#department-search-form').on('submit', function(e) {

    e.preventDefault();

    let searchVal = $(this).find('input[name="search"]').val();

    $('#dynamic-content').html(
        '<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>'
    );

    $.ajax({
        url: 'admin_manage_batches.php',
        type: 'GET',
        data: { search: searchVal },

        success: function(data) {
            $('#dynamic-content').html(
                $(data).closest('.card').length
                ? $(data).closest('.card')
                : data
            );
        },

        error: function() {
            $('#dynamic-content').html(
                '<div class="alert alert-danger">Error fetching data.</div>'
            );
        }
    });

});

</script>

<?php if (!isset($_SERVER['HTTP_X_REQUESTED_WITH'])): ?>
</body>
</html>
<?php endif; ?>
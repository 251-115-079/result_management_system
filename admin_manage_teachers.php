<?php
include("db_connect.php");

$search = "";

$sql = "SELECT 
            t.teacher_id,
            t.teacher_name,
            t.designation,
            t.email,
            t.password,
            d.department_name
        FROM teachers t
        LEFT JOIN departments d 
        ON t.department_id = d.department_id";

if (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);

    $sql .= " WHERE t.teacher_id LIKE '%$search%'
              OR t.teacher_name LIKE '%$search%'
              OR t.designation LIKE '%$search%'
              OR t.email LIKE '%$search%'
              OR d.department_name LIKE '%$search%'";
}

$sql .= " ORDER BY t.teacher_id ASC";

$result = mysqli_query($conn, $sql);
?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-primary text-white py-3 fs-5 fw-bold">
        Manage Teachers
    </div>

    <div class="card-body">

        <div class="row mb-3">
            <div class="col-md-6">

                <a href="#" onclick="loadPageContent('admin_add_teacher.php'); return false;" class="btn btn-success">
                    <i class="fa-solid fa-plus me-1"></i> Add Teacher
                </a>

                <a href="#" onclick="loadPageContent('admin_dashboard.php'); return false;" class="btn btn-secondary">
                    Dashboard
                </a>

            </div>

            <div class="col-md-6">
                <form id="teacher-search-form" method="GET">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control"
                               placeholder="Search by ID / Name / Designation / Department"
                               value="<?php echo htmlspecialchars($search); ?>">

                        <button class="btn btn-primary">Search</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover text-center align-middle">

                <thead>
                    <tr>
                        <th style="background:#0d6efd;color:white;">ID</th>
                        <th style="background:#0d6efd;color:white;">Name</th>
                        <th style="background:#0d6efd;color:white;">Department</th>
                        <th style="background:#0d6efd;color:white;">Designation</th>
                        <th style="background:#0d6efd;color:white;">Email</th>
                        <th style="background:#0d6efd;color:white;">Password</th>
                        <th style="background:#0d6efd;color:white;" width="180">Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php
                    if ($result && mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                    ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['teacher_id']); ?></td>
                                <td><?php echo htmlspecialchars($row['teacher_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['department_name'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['designation'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['email'] ?? ''); ?></td>
                                <td>********</td>
                                <td>
                                    <a href="#" onclick="loadPageContent('admin_edit_teacher.php?id=<?php echo $row['teacher_id']; ?>'); return false;"
                                       class="btn btn-warning btn-sm">Edit</a>

                                    <a href="#" onclick="if(confirm('Delete this teacher?')) { loadPageContent('admin_delete_teacher.php?id=<?php echo $row['teacher_id']; ?>'); } return false;"
                                       class="btn btn-danger btn-sm">Delete</a>
                                </td>
                            </tr>
                    <?php
                        }
                    } else {
                    ?>
                        <tr>
                            <td colspan="7" class="text-center text-danger fw-bold">
                                No Teacher Found
                            </td>
                        </tr>
                    <?php
                    }
                    ?>
                </tbody>

            </table>
        </div>
    </div>
</div>

<script>
$('#teacher-search-form').on('submit', function(e) {
    e.preventDefault();

    let searchVal = $(this).find('input[name="search"]').val();

    $('#dynamic-content').html(
        '<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>'
    );

    $.ajax({
        url: 'admin_manage_teachers.php',
        type: 'GET',
        data: { search: searchVal },
        success: function(data) {
            $('#dynamic-content').html(data);
        },
        error: function() {
            $('#dynamic-content').html(
                '<div class="alert alert-danger">Error fetching data.</div>'
            );
        }
    });
});
</script>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin'])) {
    exit("Unauthorized access!");
}

include("db_connect.php");

if (!isset($_GET['id'])) {
    echo "<script>
        alert('Result ID missing!');
        loadPageContent('admin_manage_results.php');
    </script>";
    exit();
}

$id = intval($_GET['id']);

// Check Result Exists
$check = $conn->prepare("
    SELECT result_id
    FROM results
    WHERE result_id = ?
");

$check->bind_param("i", $id);
$check->execute();

if ($check->get_result()->num_rows == 0) {
    echo "<script>
        alert('Result not found!');
        loadPageContent('admin_manage_results.php');
    </script>";
    exit();
}

// Delete only the result row
$delete = $conn->prepare("
    DELETE FROM results
    WHERE result_id = ?
");

$delete->bind_param("i", $id);

if ($delete->execute()) {

    echo "<script>
        alert('Result Deleted Successfully!');
        loadPageContent('admin_manage_results.php');
    </script>";

} else {

    echo "<script>
        alert('Failed to delete result!');
        loadPageContent('admin_manage_results.php');
    </script>";

}
?>
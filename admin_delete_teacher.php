<?php
session_start();
include("db_connect.php");

if (!isset($_SESSION['admin'])) {
    exit("Unauthorized access!");
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    echo "<script>alert('Invalid Teacher ID'); loadPageContent('admin_manage_teachers.php');</script>";
    exit();
}

// Check teacher exists
$stmt = $conn->prepare("SELECT teacher_name FROM teachers WHERE teacher_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$teacher = $result->fetch_assoc();

if (!$teacher) {
    echo "<script>alert('Teacher not found!'); loadPageContent('admin_manage_teachers.php');</script>";
    exit();
}

// Check assigned courses
$check = $conn->prepare(
    "SELECT COUNT(*) AS total FROM teacher_courses WHERE teacher_id = ?"
);
$check->bind_param("i", $id);
$check->execute();
$count = $check->get_result()->fetch_assoc()['total'];

if ($count > 0) {
    echo "<script>
        alert('Cannot delete this teacher! Assigned courses exist. Reassign or remove the courses first.');
        loadPageContent('admin_manage_teachers.php');
    </script>";
    exit();
}

// Delete teacher
$delete = $conn->prepare("DELETE FROM teachers WHERE teacher_id = ?");
$delete->bind_param("i", $id);

if ($delete->execute()) {
    echo "<script>
        alert('Teacher Deleted Successfully!');
        loadPageContent('admin_manage_teachers.php');
    </script>";
} else {
    echo "<script>
        alert('Failed to delete teacher!');
        loadPageContent('admin_manage_teachers.php');
    </script>";
}

exit();
?>
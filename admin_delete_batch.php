<?php
session_start();
include("db_connect.php");

if (!isset($_SESSION['admin'])) {
    exit("Unauthorized access!");
}

if (!isset($_GET['id'])) {
    echo "<script>
        loadPageContent('admin_manage_batches.php');
    </script>";
    exit();
}

$id = intval($_GET['id']);

// Check Department Exists
$stmt = $conn->prepare("
    SELECT department_id
    FROM departments
    WHERE department_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$department = $stmt->get_result()->fetch_assoc();

if (!$department) {
    echo "<script>
        alert('Department not found!');
        loadPageContent('admin_manage_batches.php');
    </script>";
    exit();
}

// Check whether students use this department
$stmt = $conn->prepare("
    SELECT student_id
    FROM students
    WHERE department_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $id);
$stmt->execute();

$student = $stmt->get_result()->fetch_assoc();

// Check whether courses use this department
$stmt = $conn->prepare("
    SELECT course_id
    FROM courses
    WHERE department_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $id);
$stmt->execute();

$course = $stmt->get_result()->fetch_assoc();

if ($student || $course) {

    echo "<script>
        alert('This department is already used by students or courses. It cannot be deleted.');
        loadPageContent('admin_manage_batches.php');
    </script>";

    exit();
}

// Delete Department
$stmt = $conn->prepare("
    DELETE FROM departments
    WHERE department_id = ?
");

$stmt->bind_param("i", $id);

if ($stmt->execute()) {

    echo "<script>
        alert('Department Deleted Successfully!');
        loadPageContent('admin_manage_batches.php');
    </script>";

} else {

    echo "<script>
        alert('Department cannot be deleted!');
        loadPageContent('admin_manage_batches.php');
    </script>";

}
?>
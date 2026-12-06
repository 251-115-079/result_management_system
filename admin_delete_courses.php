<?php
session_start();
include("db_connect.php");

if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

if (!isset($_GET['course_id'])) {
    header("Location: admin_manage_courses.php");
    exit();
}

$course_id = intval($_GET['course_id']);

// Check course exists
$stmt = $conn->prepare("SELECT course_id FROM courses WHERE course_id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();

$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    echo "<script>
        alert('Course not found!');
        loadPageContent('admin_manage_courses.php');
    </script>";
    exit();
}

// Check whether course is used in enrollments
$stmt = $conn->prepare(
    "SELECT enrollment_id FROM enrollments WHERE course_id = ? LIMIT 1"
);
$stmt->bind_param("i", $course_id);
$stmt->execute();

$enrollment = $stmt->get_result()->fetch_assoc();

if ($enrollment) {
    echo "<script>
        alert('This course is already assigned to students. It cannot be deleted.');
        loadPageContent('admin_manage_courses.php');
    </script>";
    exit();
}

// Delete course
$stmt = $conn->prepare("DELETE FROM courses WHERE course_id = ?");
$stmt->bind_param("i", $course_id);

if ($stmt->execute()) {
    echo "<script>
        alert('Course Deleted Successfully!');
        loadPageContent('admin_manage_courses.php');
    </script>";
} else {
    echo "<script>
        alert('Failed to delete course!');
        loadPageContent('admin_manage_courses.php');
    </script>";
}
?>
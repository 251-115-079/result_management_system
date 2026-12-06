<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: teacher_dashboard.php");
    exit();
}

$teacher_id = (int)$_SESSION['teacher_id'];
$course_id = (int)($_POST['course_id'] ?? 0);

if ($course_id <= 0) {
    header("Location: teacher_dashboard.php?delete_error=invalid");
    exit();
}

// Check whether this course belongs to the logged-in teacher
$stmt = mysqli_prepare($conn, "
    SELECT c.course_id
    FROM teacher_courses tc
    JOIN courses c ON tc.course_id = c.course_id
    WHERE tc.teacher_id = ?
      AND tc.course_id = ?
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, "ii", $teacher_id, $course_id);
mysqli_stmt_execute($stmt);
$course = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$course) {
    header("Location: teacher_dashboard.php?delete_error=unauthorized");
    exit();
}

// Do not delete courses with existing enrollments
$stmt = mysqli_prepare($conn, "
    SELECT COUNT(*) AS total
    FROM enrollments
    WHERE course_id = ?
");

mysqli_stmt_bind_param($stmt, "i", $course_id);
mysqli_stmt_execute($stmt);
$enrollment_count = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
)['total'];

if ((int)$enrollment_count > 0) {
    header("Location: teacher_dashboard.php?delete_error=used");
    exit();
}

// Delete assignment and course safely
mysqli_begin_transaction($conn);

try {

    $stmt = mysqli_prepare($conn, "
        DELETE FROM teacher_courses
        WHERE teacher_id = ? AND course_id = ?
    ");

    mysqli_stmt_bind_param($stmt, "ii", $teacher_id, $course_id);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Assignment delete failed");
    }

    $stmt = mysqli_prepare($conn, "
        DELETE FROM courses
        WHERE course_id = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $course_id);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Course delete failed");
    }

    mysqli_commit($conn);

    header("Location: teacher_dashboard.php?course_deleted=1");
    exit();

} catch (Exception $e) {

    mysqli_rollback($conn);

    header("Location: teacher_dashboard.php?delete_error=failed");
    exit();
}
?>
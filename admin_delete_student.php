<?php
session_start();
include("db_connect.php");

if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

if (!isset($_GET['student_id'])) {
    header("Location: admin_dashboard.php");
    exit();
}

$student_id = trim($_GET['student_id']);

try {
    $conn->begin_transaction();

    // Find student's enrollment IDs
    $stmt = $conn->prepare(
        "SELECT enrollment_id FROM enrollments WHERE student_id = ?"
    );
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $enrollment_ids = [];

    while ($row = $result->fetch_assoc()) {
        $enrollment_ids[] = $row['enrollment_id'];
    }
    $stmt->close();

    // Delete related results
    if (!empty($enrollment_ids)) {
        $deleteResult = $conn->prepare(
            "DELETE FROM results WHERE enrollment_id = ?"
        );

        foreach ($enrollment_ids as $id) {
            $deleteResult->bind_param("i", $id);
            $deleteResult->execute();
        }

        $deleteResult->close();
    }

    // Delete enrollments
    $stmt = $conn->prepare(
        "DELETE FROM enrollments WHERE student_id = ?"
    );
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $stmt->close();

    // Delete student login
    $stmt = $conn->prepare(
        "DELETE FROM student_login WHERE student_id = ?"
    );
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $stmt->close();

    // Delete student
    $stmt = $conn->prepare(
        "DELETE FROM students WHERE student_id = ?"
    );
    $stmt->bind_param("s", $student_id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $conn->commit();
        echo "<script>
            alert('Student Deleted Successfully!');
            loadPageContent('admin_manage_students.php');
        </script>";
    } else {
        $conn->rollback();
        echo "<script>
            alert('Student not found!');
            loadPageContent('admin_manage_students.php');
        </script>";
    }

    $stmt->close();

} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    echo "<div class='alert alert-danger'>Delete failed: " .
         htmlspecialchars($e->getMessage()) . "</div>";
}
?>
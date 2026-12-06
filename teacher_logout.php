<?php
session_start();

// Clear teacher session
unset($_SESSION['teacher_id']);
unset($_SESSION['teacher_name']);
unset($_SESSION['teacher_designation']);
unset($_SESSION['teacher_department_id']);
unset($_SESSION['teacher_department']);

// Destroy session
session_destroy();

// Redirect to homepage
header("Location: index.php");
exit();
?>
<?php
session_start();
include 'db_connect.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $student_id = trim($_POST['student_id']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare(
        "SELECT student_id FROM student_login WHERE student_id = ? AND password = ?"
    );

    $stmt->bind_param("ss", $student_id, $password);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $_SESSION['student_id'] = $student_id;

        header("Location: student_dashboard.php");
        exit();

    } else {
        $error = "Invalid Student ID or Password!";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Login - Metropolitan University</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', sans-serif;
}

body {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    background: linear-gradient(rgba(19,51,93,.85), rgba(19,51,93,.85)),
                url('mu_campus.jpeg') center/cover;
    padding: 20px;
}

.login-box {
    background: white;
    width: 100%;
    max-width: 420px;
    padding: 40px 35px;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,.25);
}

h2 {
    text-align: center;
    color: #1f2937;
    margin-bottom: 10px;
}

.subtitle {
    text-align: center;
    color: #6b7280;
    margin-bottom: 30px;
}

label {
    display: block;
    margin-bottom: 8px;
    color: #374151;
    font-weight: 600;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 15px;
}

button {
    width: 100%;
    padding: 13px;
    background: #1a56db;
    color: white;
    border: none;
    border-radius: 7px;
    font-size: 16px;
    cursor: pointer;
}

button:hover {
    background: #1849b7;
}

.error {
    color: #dc2626;
    text-align: center;
    margin-bottom: 15px;
}

.back {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #1a56db;
    text-decoration: none;
}
</style>
</head>

<body>

<div class="login-box">

    <h2>Student Login</h2>
    <p class="subtitle">Metropolitan University</p>

    <?php if ($error != ""): ?>
        <p class="error"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <form method="POST">

        <label>Student ID</label>
        <input type="text" name="student_id"
               placeholder="Enter your Student ID" required>

        <label>Password</label>
        <input type="password" name="password"
               placeholder="Enter your Password" required>

        <button type="submit">Login</button>

    </form>

    <a href="index.php" class="back">Back to Home</a>

</div>

</body>
</html>
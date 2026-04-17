<?php
session_start();
include 'db.php';

$email = isset($_POST['email']) ? $_POST['email'] : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

$role = isset($_POST['role']) ? $_POST['role'] : ''; 

if (empty($email) || empty($password) || empty($role)) {
    echo "<script>
        alert('Missing information! Please try again.');
        window.location='index.php';
    </script>";
    exit();
}

// SQL Query mein role check add kiya gaya hai
$sql = "SELECT * FROM users WHERE email='$email' AND password='$password' AND role='$role'";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    
    // Status Check
    if ($row['status'] == 'pending') {
        echo "<script>
            alert('Your account is pending approval!');
            window.location='index.php';
        </script>";
        exit();
    }
    
    // Session setting
    $_SESSION['user_id'] = $row['id'];
    $_SESSION['role'] = $row['role'];
    $_SESSION['name'] = $row['name'];
    
    // Redirect logic
    if ($row['role'] == 'admin') {
        header("Location: admin_dashboard.php");
    } 
    elseif ($row['role'] == 'teacher') {
        header("Location: teacher_dashboard.php");
    } 
    elseif ($row['role'] == 'student') {
        header("Location: student_dashboard.php");
    }
    exit();
    
} else {
    echo "<script>
        alert('Invalid Email, Password or Role! Please login through your designated portal.');
        window.location='index.php';
    </script>";
    exit();
}
?>
<?php
include 'db.php';
session_start();

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $date = $_POST['date'];
    $course = $_POST['course'];
    $sem = $_POST['semester'];
    $subject = $_POST['subject']; 
    $statuses = $_POST['status'];

    // Bulk insert/update attendance records
    foreach($statuses as $student_id => $status){
        $sql = "INSERT INTO attendance (student_id, course, semester, subject_name, date, status) 
                VALUES ('$student_id', '$course', '$sem', '$subject', '$date', '$status')
                ON DUPLICATE KEY UPDATE status='$status'";
        $conn->query($sql);
    }

    // Redirect based on user role
    if($_SESSION['role'] == 'admin'){
        echo "<script>
                alert('Attendance Updated Successfully!');
                window.location='admin_dashboard.php?view=attendance';
              </script>";
    } 
    else {
        echo "<script>
                alert('Attendance Saved Successfully!');
                window.location='teacher_dashboard.php?tab=attendance';
              </script>";
    }
}
?>
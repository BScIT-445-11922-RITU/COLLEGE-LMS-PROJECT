<?php
include 'db.php';

$student_id = $_POST['student_id'];
$date = $_POST['date'];
$status = $_POST['status'];
$subject_id = 1; // Default subject ID

// Insert attendance record
$sql = "INSERT INTO attendance (student_id, subject_id, date, status) VALUES ('$student_id', '$subject_id', '$date', '$status')";

if($conn->query($sql) === TRUE) {
    echo "<script>alert('Attendance Marked!'); window.location='teacher_dashboard.php';</script>";
} else {
    echo "Error: " . $conn->error;
}
?>
<?php
include 'db.php';

$student_id = $_POST['student_id'];
$internal = $_POST['internal'];
$external = $_POST['external'];

// Check if records exist - update or insert
$check = "SELECT * FROM marks WHERE student_id='$student_id'";
$result = $conn->query($check);

if($result->num_rows > 0){
    $sql = "UPDATE marks SET internal_marks='$internal', external_marks='$external' WHERE student_id='$student_id'";
} else {
    $sql = "INSERT INTO marks (student_id, internal_marks, external_marks) VALUES ('$student_id', '$internal', '$external')";
}

if($conn->query($sql) === TRUE) {
    echo "<script>alert('Marks Updated!'); window.location='teacher_dashboard.php';</script>";
} else {
    echo "Error: " . $conn->error;
}
?>
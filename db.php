<?php
// Database Configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "college_lms_db";

mysqli_report(MYSQLI_REPORT_OFF);

// Create Connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Handle Connection Error
if ($conn->connect_error) {
    die(json_encode([
        'status' => false,
        'message' => 'Database Connection Failed: ' . $conn->connect_error
    ]));
}

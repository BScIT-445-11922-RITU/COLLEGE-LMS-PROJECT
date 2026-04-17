<?php
// Database connection
$conn = new mysqli('localhost', 'root', '', 'college_lms_db');
if ($conn->connect_error) {
    die('Connection error: ' . $conn->connect_error);
}

// Display table schema
$res = $conn->query('SHOW COLUMNS FROM quiz_results');
if (!$res) {
    die('Query error: ' . $conn->error);
}

while ($row = $res->fetch_assoc()) {
    echo $row['Field'] . ' ' . $row['Type'] . "\n";
}

$conn->close();

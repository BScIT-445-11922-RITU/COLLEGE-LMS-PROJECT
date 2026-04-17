<?php
include 'db.php';

// Delete user record
if(isset($_GET['id'])) {
    $id = $_GET['id'];
    $sql = "DELETE FROM users WHERE id=$id";
    
    if($conn->query($sql) === TRUE) {
        header("Location: admin_dashboard.php");
    }
}
?>
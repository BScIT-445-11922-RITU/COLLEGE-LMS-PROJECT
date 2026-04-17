<?php
include 'db.php';
include 'send_mail.php';

if(isset($_GET['id'])) {
    $user_id = $_GET['id'];
    
    // Update user status to active
    $update_query = "UPDATE users SET status = 'active' WHERE id = '$user_id'";
    
    if($conn->query($update_query) === TRUE) {
        // Fetch user details and send approval email
        $res = $conn->query("SELECT name, email FROM users WHERE id = '$user_id'");
        if($res->num_rows > 0) {
            $user = $res->fetch_assoc();
            $to_email = $user['email'];
            $name = $user['name'];
            
            $subject = "Congratulations! Account Approved - College LMS";
            $message = "Hello $name,\n\nCongratulations! Your account has been approved by admin. You can now login with your credentials.\n\nRegards,\nAdmin Team";
            
            sendEmailToUser($to_email, $subject, $message);
        }
        
        echo "<script>alert('User Approved & Email Sent!'); window.location.href='admin_dashboard.php';</script>";
    }
}
?>
<?php
include 'db.php';
include 'send_mail.php';
session_start();

// Check admin authorization
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$msg_status = "";

// Send broadcast email to all active users
if(isset($_POST['send_mail'])) {
    $subject = $conn->real_escape_string($_POST['subject']);
    $message_body = $conn->real_escape_string($_POST['message']);
    
    $res = $conn->query("SELECT name, email FROM users WHERE status = 'active'");
    
    if($res->num_rows > 0) {
        $success_count = 0;
        
        while($user = $res->fetch_assoc()) {
            $to = $user['email'];
            $name = $user['name'];
            
            $final_message = "Hello $name,\n\n" . $message_body . "\n\nRegards,\nLMS Admin";
            
            if(sendEmailToUser($to, $subject, $final_message)) {
                $success_count++;
            }
        }
        $msg_status = "<div class='p-3 mb-4 text-green-700 bg-green-100 rounded'>Emails sent successfully to $success_count users!</div>";
    } else {
        $msg_status = "<div class='p-3 mb-4 text-red-700 bg-red-100 rounded'>No approved users found.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Broadcast Email</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-10">
<div class="max-w-3xl mx-auto bg-white p-8 rounded shadow">
    <h2 class="text-2xl font-bold mb-6 text-gray-800">Send Notice to All Approved Users</h2>
    <?php echo $msg_status; ?>
    <form method="POST" action="">
        <div class="mb-4">
            <label class="block text-gray-700 font-bold mb-2">Subject</label>
            <input type="text" name="subject" class="w-full border p-2 rounded" required placeholder="Important Notice">
        </div>
        <div class="mb-6">
            <label class="block text-gray-700 font-bold mb-2">Message</label>
            <textarea name="message" rows="6" class="w-full border p-2 rounded" required placeholder="Type message..."></textarea>
        </div>
        <button type="submit" name="send_mail" class="bg-indigo-600 text-white px-6 py-2 rounded hover:bg-indigo-700">Send to All</button>
        <a href="admin_dashboard.php" class="bg-gray-400 text-white px-6 py-2 rounded hover:bg-gray-500 ml-2">Back</a>
    </form>
</div>
</body>
</html>
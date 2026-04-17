<?php
include 'db.php';
include 'send_mail.php'; // Aapki PHPMailer wali file
session_start();

// 1. FORGOT PASSWORD LOGIC (Using your PHPMailer function)
if(isset($_POST['forgot_btn'])){
    $email = $conn->real_escape_string($_POST['email']);
    $res = $conn->query("SELECT password, name FROM users WHERE email='$email' LIMIT 1");

    if($res->num_rows > 0){
        $row = $res->fetch_assoc();
        $u_pass = $row['password'];
        $u_name = $row['name'];
        
        $subject = "LMS Password Recovery";
        $message = "Hi $u_name,<br><br>Your login password is: <b>$u_pass</b><br><br>Please keep it secure.";
        
        if(sendEmailToUser($email, $subject, $message)){
            echo "<script>alert('✅ Password sent to your email!');</script>";
        } else {
            // Localhost fallback
            echo "<script>alert('❌ Mail failed. But for testing, your password is: $u_pass');</script>";
        }
    } else {
        echo "<script>alert('❌ Email not found!');</script>";
    }
}

// 2. DETECT ROLE FROM URL
$type = isset($_GET['type']) ? $_GET['type'] : 'student';

// Role based styling
$theme_color = "#0d6efd"; // Student - Blue
$portal_name = "Student Portal";

if($type == 'admin') {
    $theme_color = "#dc3545"; // Admin - Red
    $portal_name = "Admin Portal";
} elseif($type == 'teacher') {
    $theme_color = "#fd7e14"; // Teacher - Orange
    $portal_name = "Faculty Portal";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LMS | <?php echo $portal_name; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap');
        body { background-color: #f8f9fa; height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Poppins', sans-serif; }
        .login-card { 
            border: none;
            border-top: 5px solid <?php echo $theme_color; ?>; 
            width: 420px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.1); 
            border-radius: 15px;
            background: #fff;
        }
        .btn-custom { background-color: <?php echo $theme_color; ?>; color: white; border-radius: 25px; transition: 0.3s; }
        .btn-custom:hover { opacity: 0.9; color: white; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .register-box {
            background-color: #f1f8ff;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            border: 1px dashed #0d6efd;
        }
        .form-label { font-size: 0.85rem; font-weight: 600; color: #555; }
    </style>
</head>
<body>

<div class="card login-card p-4">
    <div class="text-center mb-4">
        <h3 style="color: <?php echo $theme_color; ?>; font-weight: 700;"><?php echo $portal_name; ?></h3>
        <p class="text-muted small">Enter your credentials to access dashboard</p>
    </div>

    <form action="login_check.php" method="POST">
        <input type="hidden" name="role" value="<?php echo $type; ?>">

        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="fas fa-envelope text-muted"></i></span>
                <input type="email" name="email" class="form-control border-start-0 bg-light" placeholder="example@college.com" required>
            </div>
        </div>
        
        <div class="mb-1">
            <label class="form-label">Password</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="fas fa-lock text-muted"></i></span>
                <input type="password" name="password" class="form-control border-start-0 bg-light" placeholder="••••••••" required>
            </div>
        </div>

        <div class="mb-3 text-end">
            <a href="#" data-bs-toggle="modal" data-bs-target="#forgotModal" class="text-decoration-none small text-danger">Forgot Password?</a>
        </div>
        
        <button type="submit" name="login" class="btn btn-custom w-100 py-2 mb-3">
            <i class="fas fa-sign-in-alt me-2"></i> Login Now
        </button>

        <?php if($type == 'student'): ?>
            <div class="register-box text-center">
                <p class="small text-muted mb-2">Don't have a student account?</p>
                <a href="register.php" class="btn btn-outline-primary btn-sm w-100" style="border-radius: 20px;">
                    <i class="fas fa-user-plus me-1"></i> Register New Student
                </a>
            </div>
        <?php endif; ?>

        <div class="text-center mt-4">
            <a href="index.php" class="text-decoration-none small text-muted">
                <i class="fas fa-arrow-left me-1"></i> Back to Main Portal
            </a>
        </div>
    </form>
</div>

<div class="modal fade" id="forgotModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <form method="POST">
        <div class="modal-header border-0 bg-light">
            <h5 class="modal-title fs-6 fw-bold">Reset Password</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <p class="small text-muted mb-3">Enter your registered email below:</p>
            <input type="email" name="email" class="form-control" placeholder="Email Address" required>
        </div>
        <div class="modal-footer border-0">
            <button type="submit" name="forgot_btn" class="btn btn-primary w-100">Send My Password</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
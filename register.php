<?php 
include 'db.php'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Student Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5 mb-5">
    <div class="card shadow p-4 mx-auto" style="max-width: 800px;">
        <h3 class="text-center mb-4 text-primary">📝 New Student Registration</h3>
        
        <form action="" method="POST" enctype="multipart/form-data">
            <div class="row g-3">
                <!-- Personal Information -->
                <div class="col-md-6">
                    <label>Full Name</label>
                    <input type="text" name="name" class="form-control" pattern="^[a-zA-Z\s]{3,50}$" placeholder="Only letters and spaces (3-50 chars)" required>
                </div>
                <div class="col-md-6">
                    <label>College ID / Roll No</label>
                    <input type="text" name="college_id" class="form-control" pattern="^[A-Z0-9]{3,20}$" placeholder="e.g. BCA2024001" required>
                </div>

                <div class="col-md-6">
                    <label>Email ID</label>
                    <input type="email" name="email" class="form-control" placeholder="example@mail.com" pattern="^[a-zA-Z0-9]+@[a-zA-Z0-9]+\.[a-zA-Z0-9]+$" title="Enter a valid email address (letters, numbers, @ and . only)" required>
                </div>
                <div class="col-md-6">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" class="form-control" pattern="^[0-9]{10}$" placeholder="10-digit number" required>
                </div>

                <!-- Demographics -->
                <div class="col-md-4">
                    <label>Gender</label>
                    <select name="gender" class="form-select" required>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label>Date of Birth</label>
                    <input type="date" name="dob" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label>Admission Date</label>
                    <input type="month" name="admission_date" class="form-control" required>
                </div>

                <!-- Academic Details -->
                <div class="col-md-4">
                    <label>Course</label>
                    <select name="course" class="form-select" required>
                        <option value="BCA">BCA</option>
                        <option value="B.Sc-IT">B.Sc-IT</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label>Semester</label>
                    <select name="semester" class="form-select" required>
                        <option value="Sem-1">Sem-1</option>
                        <option value="Sem-2">Sem-2</option>
                        <option value="Sem-3">Sem-3</option>
                        <option value="Sem-4">Sem-4</option>
                        <option value="Sem-5">Sem-5</option>
                        <option value="Sem-6">Sem-6</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label>Session</label>
                    <select name="session" class="form-select" required>
                        <option value="2023-2026">2023-2026</option>
                        <option value="2024-2027">2024-2027</option>
                        <option value="2025-2028">2025-2028</option>
                    </select>
                </div>

                <!-- Address & Security -->
                <div class="col-12">
                    <label>Full Address</label>
                    <textarea name="address" class="form-control" rows="2" required></textarea>
                </div>
                <div class="col-md-6">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" minlength="4" required>
                </div>
                <div class="col-md-6">
                    <label>Profile Picture (Optional)</label>
                    <input type="file" name="pic" class="form-control" accept="image/*">
                </div>
            </div>

            <div class="d-grid mt-4">
                <button type="submit" name="register_btn" class="btn btn-primary btn-lg">Register Now</button>
            </div>
        </form>

        <div class="text-center mt-3">
            <a href="index.php">Already have an account? Login</a>
        </div>
    </div>
</div>

</body>
</html>

<?php
if(isset($_POST['register_btn'])){
    $name = trim($_POST['name'] ?? '');
    $cid = trim(strtoupper($_POST['college_id'] ?? ''));
    $email = trim(strtolower($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $dob = $_POST['dob'] ?? '';
    $adm = $_POST['admission_date'] ?? '';
    $course = $_POST['course'] ?? '';
    $sem = $_POST['semester'] ?? '';
    $sess = $_POST['session'] ?? '';
    $addr = trim($_POST['address'] ?? '');
    $pass = $_POST['password'] ?? '';
    
    // Validation
    $errors = [];
    
    // Name Validation
    if (strlen($name) < 3 || strlen($name) > 50) {
        $errors[] = "Name must be 3-50 characters";
    }
    if (!preg_match('/^[a-zA-Z\s]+$/', $name)) {
        $errors[] = "Name can only contain letters and spaces";
    }
    
    // College ID Validation
    if (strlen($cid) < 3 || strlen($cid) > 20) {
        $errors[] = "College ID must be 3-20 characters";
    }
    if (!preg_match('/^[A-Z0-9]+$/', $cid)) {
        $errors[] = "College ID can only contain uppercase letters and numbers";
    }
    
    // Email Validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Phone Validation
    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = "Phone must be exactly 10 digits";
    }
    
    // Password Validation
    if (strlen($pass) < 4) {
        $errors[] = "Password must be at least 4 characters";
    }
    
    // Check for duplicate email or college_id
    if (count($errors) === 0) {
        $check_query = $conn->query("SELECT id FROM users WHERE email='$email' OR college_id='$cid' LIMIT 1");
        if ($check_query && $check_query->num_rows > 0) {
            $errors[] = "Email or College ID already registered";
        }
    }
    
    // If errors, show them
    if (count($errors) > 0) {
        foreach ($errors as $err) {
            echo "<script>alert('❌ Validation Error: $err');</script>";
        }
    } else {
        // Handle profile picture upload
        $pic_path = "default.png";
        if(!empty($_FILES['pic']['name'])){
            $target_dir = "uploads/";
            if(!is_dir($target_dir)) mkdir($target_dir);
            $pic_path = $target_dir . time() . "_" . basename($_FILES["pic"]["name"]);
            move_uploaded_file($_FILES["pic"]["tmp_name"], $pic_path);
        }

        // Insert student record
        $safe_name = $conn->real_escape_string($name);
        $safe_cid = $conn->real_escape_string($cid);
        $safe_email = $conn->real_escape_string($email);
        $safe_phone = $conn->real_escape_string($phone);
        $safe_addr = $conn->real_escape_string($addr);
        
        $sql = "INSERT INTO users (name, college_id, email, phone, gender, dob, admission_date, course, semester, session, address, password, profile_pic, role, status) 
                VALUES ('$safe_name', '$safe_cid', '$safe_email', '$safe_phone', '$gender', '$dob', '$adm', '$course', '$sem', '$sess', '$safe_addr', '$pass', '$pic_path', 'student', 'pending')";
        
        if($conn->query($sql)){
            echo "<script>alert('✅ Registration Successful! Wait for Admin Approval.'); window.location='index.php';</script>";
        } else {
            echo "<script>alert('❌ Database Error');</script>";
        }
    }
}
?>
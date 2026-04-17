<?php 
include 'db.php'; 
session_start();

// Security: require student login
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header("Location: index.php");
    exit();
}

$id = $_SESSION['user_id'];

// Handle photo upload
if(isset($_POST['upload_photo'])){
    if(!empty($_FILES['student_photo']['name'])){
        $target_dir = "uploads/";
        if(!is_dir($target_dir)) mkdir($target_dir);
        
        $file_ext = pathinfo($_FILES['student_photo']['name'], PATHINFO_EXTENSION);
        $target_file = $target_dir . "student_" . $id . "." . $file_ext;
        
        if(move_uploaded_file($_FILES['student_photo']['tmp_name'], $target_file)){
            $conn->query("UPDATE users SET profile_pic='$target_file' WHERE id='$id'");
            $_SESSION['profile_pic'] = $target_file;
            echo "<script>alert('✅ Photo uploaded successfully!'); window.location='';</script>";
        }
    }
}

// Get student full profile
$student = $conn->query("SELECT * FROM users WHERE id='$id'")->fetch_assoc();

// Calculate attendance statistics
$total_days = $conn->query("SELECT * FROM attendance WHERE student_id='$id'")->num_rows;
$present_days = $conn->query("SELECT * FROM attendance WHERE student_id='$id' AND status='Present'")->num_rows;
$percentage = ($total_days > 0) ? round(($present_days / $total_days) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Student Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="style.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">My College LMS</a>
    <div class="d-flex">
        <span class="navbar-text text-white me-3">Welcome, <?php echo $_SESSION['name']; ?></span>
        <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>

    
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-center p-4 shadow h-100">
                <!-- Profile Picture Section -->
                <div class="position-relative mb-3">
                    <?php 
                    $pic = (!empty($student['profile_pic']) && file_exists($student['profile_pic'])) 
                        ? $student['profile_pic'] 
                        : 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
                    ?>
                    <img src="<?php echo htmlspecialchars($pic); ?>" width="120" height="120" class="mx-auto mb-2 rounded-circle border-4 border-primary" style="object-fit: cover;">
                    
                    <!-- Upload Button -->
                    <button class="btn btn-sm btn-primary position-absolute bottom-0 end-0 rounded-circle" data-bs-toggle="modal" data-bs-target="#uploadPhotoModal" title="Upload Photo">
                        <i class="fas fa-camera"></i>
                    </button>
                </div>
                
                <h3><?php echo htmlspecialchars($student['name']); ?></h3>
                <p class="text-muted">
                    <i class="fas fa-graduation-cap"></i> <?php echo $student['course']; ?> - 
                    <span class="badge bg-info"><?php echo $student['semester']; ?></span>
                </p>
                <p class="text-muted small"><i class="fas fa-id-card"></i> <?php echo $student['college_id']; ?></p>
                <hr>
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#viewProfileModal">
                        <i class="fas fa-eye me-1"></i> View Full Profile
                    </button>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card p-4 shadow mb-4">
    <h4>📊 My Subject-Wise Attendance</h4>
    <table class="table table-bordered mt-3">
        <thead class="table-light">
            <tr>
                <th>Subject Name</th>
                <th>Total Classes</th>
                <th>Attended</th>
                <th>Percentage</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Get attendance statistics by subject
            $sub_sql = "SELECT DISTINCT subject_name FROM attendance WHERE student_id='$id'";
            $sub_res = $conn->query($sub_sql);

            while($sub = $sub_res->fetch_assoc()){
                $subject = $sub['subject_name'];
                $total = $conn->query("SELECT * FROM attendance WHERE student_id='$id' AND subject_name='$subject'")->num_rows;
                $present = $conn->query("SELECT * FROM attendance WHERE student_id='$id' AND subject_name='$subject' AND status='Present'")->num_rows;
                $per = ($total > 0) ? round(($present/$total)*100) : 0;
                $color = ($per < 75) ? 'text-danger' : 'text-success';

                echo "<tr>
                    <td><b>$subject</b></td>
                    <td>$total</td>
                    <td>$present</td>
                    <td class='$color'><b>$per%</b></td>
                </tr>";
            }
            ?>
        </tbody>
    </table>
</div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm p-3">
                <h5 class="mb-3">Quick Actions</h5>
                <div class="d-flex justify-content-around flex-wrap gap-2">
                    <?php
// Top par PHP block me yeh query zaroor honi chahiye
$role = $_SESSION['role'];
$badge_count = $conn->query("SELECT * FROM notices WHERE (audience='all' OR audience='$role') AND created_at >= NOW() - INTERVAL 3 DAY")->num_rows;
?>

<a href="notice_board.php" class="btn btn-warning btn-lg flex-fill position-relative">
    <i class="fas fa-bell"></i> Notice Board
    <?php if($badge_count > 0) { ?>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
            <?php echo $badge_count; ?>
            <span class="visually-hidden">unread messages</span>
        </span>
    <?php } ?>
</a>
                    <a href="timetable.php" class="btn btn-info btn-lg flex-fill text-white"><i class="fas fa-calendar-alt"></i> Time Table</a>
                    <a href="materials.php" class="btn btn-primary btn-lg flex-fill"><i class="fas fa-book"></i> Notes & Assignments</a>
                    <a href="advanced_quiz.php" class="btn btn-warning w-100 mt-3" style="font-weight:bold;"><i class="fas fa-bolt"></i> Open Advanced Quiz Portal</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4 shadow">
                <div class="card-header bg-dark text-white">Academic Progress (Internal Marks)</div>
                <div class="card-body">
                    <p class="mb-1">Java Programming (Lab)</p>
                    <div class="progress mb-3">
                        <div class="progress-bar bg-success" role="progressbar" style="width: 85%;">85%</div>
                    </div>

                    <p class="mb-1">Data Structures</p>
                    <div class="progress mb-3">
                        <div class="progress-bar bg-info" role="progressbar" style="width: 60%;">60%</div>
                    </div>

                    <p class="mb-1">Web Development (PHP)</p>
                    <div class="progress mb-3">
                        <div class="progress-bar bg-warning" role="progressbar" style="width: 45%;">45%</div>
                    </div>

                    <hr>
                    <a href="generate_pdf.php" class="btn btn-outline-dark w-100">
                        <i class="fas fa-file-pdf"></i> Download Full Attendance Report
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <h4 class="mb-3">🎉 Upcoming Workshops</h4>
            
            <?php
            $sql = "SELECT * FROM events ORDER BY event_date DESC LIMIT 2";
            $result = $conn->query($sql);
            
            if($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
            ?>
                <div class="card mb-3 shadow-sm">
                    <div style="height: 100px; background-color: #ddd; display: flex; align-items: center; justify-content: center;">
                        <span class="text-muted">Event Poster</span>
                    </div>
                    <div class="card-body">
                        <h6 class="card-title fw-bold"><?php echo $row['title']; ?></h6>
                        <p class="card-text text-muted small">
                            <i class="fas fa-calendar"></i> <?php echo date("d M Y", strtotime($row['event_date'])); ?>
                        </p>
                        <a href="#" class="btn btn-primary btn-sm w-100">Register</a>
                    </div>
                </div>
            <?php 
                } 
            } else {
                echo "<div class='alert alert-info'>No upcoming events.</div>";
            }
            ?>
        </div>
    </div>

</div>

<div style="height: 50px;"></div>

<!-- Upload Photo Modal -->
<div class="modal fade" id="uploadPhotoModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-camera"></i> Upload Profile Photo</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <i class="fas fa-image" style="font-size: 3rem; color: #ccc;"></i>
                        <p class="text-muted mt-2">Select a JPG, PNG image (Max 5MB)</p>
                    </div>
                    <input type="file" name="student_photo" class="form-control" accept="image/*" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="upload_photo" class="btn btn-primary">
                        <i class="fas fa-upload me-1"></i> Upload Photo
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Full Profile Modal -->
<div class="modal fade" id="viewProfileModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-user-circle"></i> Full Profile Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4 text-center border-end">
                        <?php 
                        $pic = (!empty($student['profile_pic']) && file_exists($student['profile_pic'])) 
                            ? $student['profile_pic'] 
                            : 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
                        ?>
                        <img src="<?php echo htmlspecialchars($pic); ?>" width="140" height="140" class="rounded-circle border-4 border-primary mb-3" style="object-fit: cover;">
                        <h4><?php echo htmlspecialchars($student['name']); ?></h4>
                        <p class="text-muted mb-1"><?php echo $student['college_id']; ?></p>
                        <span class="badge bg-success fs-6"><?php echo $student['status']; ?></span>
                    </div>
                    <div class="col-md-8">
                        <h5 class="text-primary border-bottom pb-2 mb-3">📚 Academic Information</h5>
                        <div class="row mb-3">
                            <div class="col-6">
                                <strong>Course:</strong><br><?php echo $student['course']; ?>
                            </div>
                            <div class="col-6">
                                <strong>Semester:</strong><br><?php echo $student['semester']; ?>
                            </div>
                            <div class="col-6">
                                <strong>Session:</strong><br><?php echo $student['session']; ?>
                            </div>
                            <div class="col-6">
                                <strong>Admission Date:</strong><br><?php echo date('d M Y', strtotime($student['admission_date'])); ?>
                            </div>
                        </div>

                        <h5 class="text-primary border-bottom pb-2 mb-3">📞 Personal Information</h5>
                        <div class="row">
                            <div class="col-6 mb-2">
                                <strong>Email:</strong><br><?php echo htmlspecialchars($student['email']); ?>
                            </div>
                            <div class="col-6 mb-2">
                                <strong>Phone:</strong><br><?php echo $student['phone'] ?? 'N/A'; ?>
                            </div>
                            <div class="col-6 mb-2">
                                <strong>Gender:</strong><br><?php echo $student['gender'] ?? 'N/A'; ?>
                            </div>
                            <div class="col-6 mb-2">
                                <strong>Date of Birth:</strong><br><?php echo ($student['dob'] && $student['dob'] != '0000-00-00') ? date('d M Y', strtotime($student['dob'])) : 'N/A'; ?>
                            </div>
                            <div class="col-12">
                                <strong>Address:</strong><br><?php echo nl2br(htmlspecialchars($student['address'] ?? 'N/A')); ?>
                            </div>
                        </div>

                        <h5 class="text-primary border-bottom pb-2 mb-3 mt-3">📊 Attendance Summary</h5>
                        <div class="row">
                            <div class="col-6 text-center">
                                <h6><?php echo $present_days; ?> / <?php echo $total_days; ?> Classes</h6>
                                <p class="text-muted">Attended</p>
                            </div>
                            <div class="col-6 text-center">
                                <h6 class="<?php echo ($percentage >= 75) ? 'text-success' : 'text-danger'; ?>"><?php echo $percentage; ?>%</h6>
                                <p class="text-muted">Attendance</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
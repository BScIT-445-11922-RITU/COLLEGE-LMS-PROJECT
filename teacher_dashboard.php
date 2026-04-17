<?php 
include 'db.php'; 
session_start();
if($_SESSION['role'] != 'teacher'){ header("Location: index.php"); exit(); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Faculty Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="style.css" rel="stylesheet">
    <style>
        .nav-link { color: white; margin-bottom: 10px; }
        .nav-link:hover { background: rgba(255,255,255,0.2); border-radius: 5px; }
        .nav-link.active { background: #ffc107; color: black; font-weight: bold; border-radius: 5px; }
    </style>
</head>
<body>

<div class="d-flex">
    <div class="bg-primary text-white p-3" style="min-height: 100vh; width: 250px;">
        <h4> Faculty Panel</h4>
        <p class="small"><?php echo $_SESSION['name']; ?></p>
        <hr>
        <ul class="nav flex-column">
            <li class="nav-item"><a href="?tab=attendance" class="nav-link"><i class="fas fa-check-circle"></i> Attendance</a></li>
            <li class="nav-item"><a href="?tab=marks" class="nav-link"><i class="fas fa-chart-bar"></i> Upload Marks</a></li>
            <li class="nav-item"><a href="materials.php" class="nav-link"><i class="fas fa-book"></i> Notes/Assignments</a></li>
            <li class="nav-item mt-3"><a href="advanced_quiz.php" class="nav-link text-dark bg-warning fw-bold shadow-sm rounded"><i class="fas fa-brain me-2"></i> Manage Quizzes (New)</a></li>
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
            <li class="nav-item"><a href="logout.php" class="nav-link text-danger bg-white mt-4"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <div class="p-4 w-100 bg-light">
        
        <?php if(!isset($_GET['tab'])) { ?>
            <h2>Welcome, <?php echo $_SESSION['name']; ?></h2>
            <div class="alert alert-info">Please select an option from the sidebar to manage students.</div>
        <?php } ?>

        <?php if(isset($_GET['tab']) && $_GET['tab'] == 'attendance') { ?>
        <div class="card shadow">
            <div class="card-header bg-dark text-white">📝 Subject-Wise Attendance</div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <div class="col-md-3">
                        <select name="course" class="form-select" required>
                            <option value="">Course</option><option value="BCA">BCA</option><option value="B.Sc">B.Sc</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="semester" class="form-select" required>
                            <option value="">Semester</option>
                            <option value="Sem-1">Sem-1</option>
                            <option value="Sem-2">Sem-2</option>
                            <option value="Sem-3">Sem-3</option>
                            <option value="Sem-4">Sem-4</option>
                            <option value="Sem-5">Sem-5</option>
                            <option value="Sem-6">Sem-6</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="subject" class="form-control" placeholder="Subject (e.g. Java)" required>
                    </div>
                    <div class="col-md-3">
                        <input type="date" name="att_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-12"><button type="submit" name="fetch_students" class="btn btn-primary w-100">Fetch Student List</button></div>
                </form>

                <?php if(isset($_POST['fetch_students'])) { 
                    $course = $_POST['course']; $sem = $_POST['semester']; $date = $_POST['att_date']; $subject = $_POST['subject'];
                    $students = $conn->query("SELECT * FROM users WHERE role='student' AND course='$course' AND semester='$sem' AND status='active'");
                ?>
                <form action="save_attendance_bulk.php" method="POST" class="mt-4">
                    <input type="hidden" name="date" value="<?php echo $date; ?>">
                    <input type="hidden" name="course" value="<?php echo $course; ?>">
                    <input type="hidden" name="semester" value="<?php echo $sem; ?>">
                    <input type="hidden" name="subject" value="<?php echo $subject; ?>">
                    
                    <h5 class="text-primary text-center">Marking: <?php echo "$subject ($date)"; ?></h5>
                    <table class="table table-bordered">
                        <tr><th>Student Name</th><th>Status</th></tr>
                        <?php while($std = $students->fetch_assoc()) { 
                             $sid = $std['id'];
                             // Check existing subject attendance
                             $chk = $conn->query("SELECT status FROM attendance WHERE student_id='$sid' AND date='$date' AND subject_name='$subject'");
                             $status = ($chk->num_rows > 0) ? $chk->fetch_assoc()['status'] : '';
                        ?>
                        <tr>
                            <td><?php echo $std['name']; ?></td>
                            <td>
                                <input type="radio" name="status[<?php echo $sid; ?>]" value="Present" <?php if($status=='Present') echo 'checked'; ?> required> P
                                &nbsp;|&nbsp;
                                <input type="radio" name="status[<?php echo $sid; ?>]" value="Absent" <?php if($status=='Absent') echo 'checked'; ?>> A
                            </td>
                        </tr>
                        <?php } ?>
                    </table>
                    <button type="submit" class="btn btn-success w-100">Save Attendance</button>
                </form>
                <?php } ?>
            </div>
        </div>
        <?php } ?>

        <?php if(isset($_GET['tab']) && $_GET['tab'] == 'marks') { ?>
        <div class="card shadow">
            <div class="card-header bg-warning text-dark">📊 Upload Marks</div>
            <div class="card-body">
                <form action="upload_marks.php" method="POST">
                    <div class="row g-2">
                        <div class="col-md-4"><input type="number" name="student_id" class="form-control" placeholder="Student ID" required></div>
                        <div class="col-md-4"><input type="text" name="subject" class="form-control" placeholder="Subject Name" required></div>
                        <div class="col-md-4"><input type="number" name="internal" class="form-control" placeholder="Internal Marks"></div>
                        <div class="col-md-6"><input type="number" name="external" class="form-control" placeholder="External Marks"></div>
                        <div class="col-md-6"><input type="number" name="lab" class="form-control" placeholder="Lab Marks"></div>
                    </div>
                    <button type="submit" class="btn btn-warning w-100 mt-3">Update Marks</button>
                </form>
            </div>
        </div>
        <?php } ?>

    </div>
</div>
</body>
</html>
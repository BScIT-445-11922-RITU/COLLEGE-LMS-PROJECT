<?php 
include 'db.php'; 
session_start();

// Security: require login
if(!isset($_SESSION['user_id'])){ 
    header("Location: index.php"); 
    exit(); 
}

$role = $_SESSION['role'];
$my_course = ""; 
$my_sem = "";

// Auto-detect course and semester for students
if($role == 'student'){
    $uid = $_SESSION['user_id'];
    $u = $conn->query("SELECT course, semester FROM users WHERE id='$uid'")->fetch_assoc();
    $my_course = $u['course'];
    $my_sem = $u['semester'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>My Time Table</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .tt-header { background: #6f42c1; color: white; padding: 15px; text-align: center; }
        .day-header { background: #f8f9fa; font-weight: bold; font-size: 1.1rem; }
    </style>
</head>
<body class="bg-light">

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="text-primary"><i class="fas fa-calendar-alt"></i> Class Routine</h3>
        <a href="<?php echo ($role=='student')?'student_dashboard.php':(($role=='teacher')?'teacher_dashboard.php':'admin_dashboard.php'); ?>" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <?php if($role != 'student') { ?>
    <form method="GET" class="card p-3 shadow-sm mb-4">
        <div class="row g-2">
            <div class="col-md-4">
                <select name="course" class="form-select">
                    <option value="">Select Course</option><option value="BCA" <?php if(isset($_GET['course']) && $_GET['course']=='BCA') echo 'selected'; ?>>BCA</option><option value="B.Sc" <?php if(isset($_GET['course']) && $_GET['course']=='B.Sc') echo 'selected'; ?>>B.Sc</option>
                </select>
            </div>
            <div class="col-md-4">
                <select name="semester" class="form-select">
                    <option value="">Select Semester</option><option value="Sem-1" <?php if(isset($_GET['semester']) && $_GET['semester']=='Sem-1') echo 'selected'; ?>>Sem-1</option><option value="Sem-2" <?php if(isset($_GET['semester']) && $_GET['semester']=='Sem-2') echo 'selected'; ?>>Sem-2</option>
                </select>
            </div>
            <div class="col-md-4"><button type="submit" class="btn btn-primary w-100">View Routine</button></div>
        </div>
    </form>
    <?php 
        if(isset($_GET['course'])) { $my_course = $_GET['course']; $my_sem = $_GET['semester']; }
    } ?>

    <?php if($my_course && $my_sem) { ?>
        <h4 class="text-center mb-3">Routine for: <span class="text-danger"><?php echo "$my_course ($my_sem)"; ?></span></h4>
        
        <div class="card shadow">
            <div class="card-body">
                <table class="table table-bordered table-hover text-center">
                    <thead class="table-dark">
                        <tr>
                            <th>Day</th>
                            <th>Time Slot</th>
                            <th>Subject</th>
                            <th>Teacher</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT * FROM timetable WHERE course='$my_course' AND semester='$my_sem' ORDER BY FIELD(day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'), time_from";
                        $res = $conn->query($sql);
                        
                        if($res->num_rows > 0){
                            while($row = $res->fetch_assoc()){
                                $t_start = date("h:i A", strtotime($row['time_from']));
                                $t_end = date("h:i A", strtotime($row['time_to']));
                                echo "<tr>
                                    <td class='day-header text-start'>{$row['day']}</td>
                                    <td><span class='badge bg-info text-dark'>$t_start - $t_end</span></td>
                                    <td class='fw-bold text-primary'>{$row['subject']}</td>
                                    <td><i class='fas fa-chalkboard-teacher'></i> {$row['teacher']}</td>
                                </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' class='text-center text-muted p-4'>No routine added for this class yet.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php } else { echo "<div class='alert alert-info text-center'>Please select a course and semester to view the routine.</div>"; } ?>

</div>



</body>
</html>
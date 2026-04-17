<?php 
include 'db.php'; 
session_start();

// Security Check
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){ 
    header("Location: index.php"); 
    exit(); 
}

// --- 1. LOGIC: Add Teacher ---
if(isset($_POST['add_teacher'])){
    $n = trim($_POST['t_name'] ?? '');
    $e = trim(strtolower($_POST['t_email'] ?? ''));
    $p = $_POST['t_pass'] ?? '';
    
    $errors = [];
    
    // Validation
    if (strlen($n) < 3 || strlen($n) > 50) {
        $errors[] = "Teacher name must be 3-50 characters";
    }
    if (!preg_match('/^[a-zA-Z\s]+$/', $n)) {
        $errors[] = "Name can only contain letters and spaces";
    }
    if (!preg_match('/^[a-zA-Z0-9]+@[a-zA-Z0-9]+\.[a-zA-Z0-9]+$/', $e)) {
        $errors[] = "Email format invalid!";
    }
    if (strlen($p) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if (count($errors) > 0) {
        $msg = "<div class='alert alert-danger'>" . implode("<br>", $errors) . "</div>";
    } else {
        $check = $conn->query("SELECT * FROM users WHERE email='$e'");
        if($check->num_rows > 0){
            $msg = "<div class='alert alert-danger'>Email already exists!</div>";
        } else {
            $safe_n = $conn->real_escape_string($n);
            $safe_e = $conn->real_escape_string($e);
            $conn->query("INSERT INTO users (name, email, password, role, status) VALUES ('$safe_n', '$safe_e', '$p', 'teacher', 'active')");
            $msg = "<div class='alert alert-success'>New Faculty Added Successfully!</div>";
        }
    }
}

// --- 2. LOGIC: Add Student ---
if(isset($_POST['add_student'])){
    $n = trim($_POST['s_name'] ?? '');
    $cid = trim(strtoupper($_POST['s_cid'] ?? ''));
    $e = trim(strtolower($_POST['s_email'] ?? ''));
    $p = $_POST['s_pass'] ?? '';
    $c = $_POST['s_course'] ?? '';
    $s = $_POST['s_sem'] ?? '';
    $sess = $_POST['s_session'] ?? '';
    
    $errors = [];
    
    // Validation
    if (strlen($n) < 3 || strlen($n) > 50) {
        $errors[] = "Student name must be 3-50 characters";
    }
    if (!preg_match('/^[a-zA-Z\s]+$/', $n)) {
        $errors[] = "Name can only contain letters and spaces";
    }
    if (strlen($cid) < 3 || strlen($cid) > 20) {
        $errors[] = "College ID must be 3-20 characters";
    }
    if (!preg_match('/^[A-Z0-9]+$/', $cid)) {
        $errors[] = "College ID can only contain uppercase letters and numbers";
    }
    if (!preg_match('/^[a-zA-Z0-9]+@[a-zA-Z0-9]+\.[a-zA-Z0-9]+$/', $e)) {
        $errors[] = "Email format invalid!";
    }
    if (strlen($p) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if (count($errors) > 0) {
        $msg = "<div class='alert alert-danger'>" . implode("<br>", $errors) . "</div>";
    } else {
        $check = $conn->query("SELECT * FROM users WHERE email='$e' OR college_id='$cid'");
        if($check->num_rows > 0){
            $msg = "<div class='alert alert-danger'>Student Email or College ID already exists!</div>";
        } else {
            $safe_n = $conn->real_escape_string($n);
            $safe_cid = $conn->real_escape_string($cid);
            $safe_e = $conn->real_escape_string($e);
            $conn->query("INSERT INTO users (name, college_id, email, password, role, course, semester, session, status) VALUES ('$safe_n', '$safe_cid', '$safe_e', '$p', 'student', '$c', '$s', '$sess', 'active')");
            $msg = "<div class='alert alert-success'>New Student Added Successfully!</div>";
        }
    }
}

// --- LOGIC: SAVE TIMETABLE ---
if(isset($_POST['save_timetable'])){
    $c = $_POST['course'];
    $s = $_POST['semester'];
    $d = $_POST['day'];
    
    // Arrays data le rahe hain
    $t_from = $_POST['time_from'];
    $t_to = $_POST['time_to'];
    $sub = $_POST['subject'];
    $teach = $_POST['teacher'];

    foreach($sub as $key => $val){
        if(!empty($val)){
            $tf = $t_from[$key];
            $tt = $t_to[$key];
            $te = $teach[$key];
            $conn->query("INSERT INTO timetable (course, semester, day, time_from, time_to, subject, teacher) VALUES ('$c', '$s', '$d', '$tf', '$tt', '$val', '$te')");
        }
    }
    $msg = "<div class='alert alert-success'>Time Table Added Successfully for $d!</div>";
}

// --- LOGIC: DELETE TIMETABLE ROW ---
if(isset($_GET['delete_timetable'])){ 
    $id=$_GET['delete_timetable']; 
    $conn->query("DELETE FROM timetable WHERE id='$id'"); 
    header("Location: ?view=timetable"); 
    exit(); 
}

// --- 3. LOGIC: Update Student (EDIT Feature) ---
if(isset($_POST['update_student'])){
    $id = $_POST['edit_id'];
    $n = $_POST['edit_name']; $cid = $_POST['edit_cid']; $e = $_POST['edit_email']; $ph = $_POST['edit_phone'];
    $c = $_POST['edit_course']; $s = $_POST['edit_sem']; $sess = $_POST['edit_session']; $addr = $_POST['edit_address'];

    $sql = "UPDATE users SET name='$n', college_id='$cid', email='$e', phone='$ph', course='$c', semester='$s', session='$sess', address='$addr' WHERE id='$id'";
    if($conn->query($sql)){
        $msg = "<div class='alert alert-success'>Student Details Updated!</div>";
    } else {
        $msg = "<div class='alert alert-danger'>Error Updating Details.</div>";
    }
}

// --- 4. Logic: Post/Delete Notices & Students ---
if(isset($_POST['post_notice'])){
    $t = $_POST['title']; $m = $_POST['message']; $a = $_POST['audience']; $sender = 'Admin'; 
    $conn->query("INSERT INTO notices (title, message, audience, posted_by) VALUES ('$t', '$m', '$a', '$sender')");
    $msg = "<div class='alert alert-success'>Notice Published!</div>";
}
if(isset($_GET['delete_notice'])){ $id=$_GET['delete_notice']; $conn->query("DELETE FROM notices WHERE id='$id'"); header("Location: ?view=notice"); exit(); }
if(isset($_GET['delete_student'])){ $id=$_GET['delete_student']; $conn->query("DELETE FROM users WHERE id='$id'"); header("Location: ?view=students"); exit(); }

// --- STATS ---
$active_students = $conn->query("SELECT * FROM users WHERE role='student' AND status='active'")->num_rows;
$pending_requests = $conn->query("SELECT * FROM users WHERE status='pending'")->num_rows;
$total_teachers = $conn->query("SELECT * FROM users WHERE role='teacher'")->num_rows;
$role = $_SESSION['role'];
$badge_count = $conn->query("SELECT * FROM notices WHERE (audience='all' OR audience='$role') AND created_at >= NOW() - INTERVAL 3 DAY")->num_rows;

$view = isset($_GET['view']) ? $_GET['view'] : 'dashboard';

// Report filters
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : 'monthly';
$report_month = isset($_GET['report_month']) ? intval($_GET['report_month']) : intval(date('m'));
$report_year = isset($_GET['report_year']) ? intval($_GET['report_year']) : intval(date('Y'));
$report_course = isset($_GET['report_course']) ? $conn->real_escape_string($_GET['report_course']) : '';
$report_semester = isset($_GET['report_semester']) ? $conn->real_escape_string($_GET['report_semester']) : '';
$allowed_report_modes = ['attendance', 'students'];
$report_mode = isset($_GET['report_mode']) && in_array($_GET['report_mode'], $allowed_report_modes) ? $_GET['report_mode'] : 'attendance';
$student_display_options = [
    'name' => 'Name',
    'college_id' => 'College ID',
    'course' => 'Course',
    'semester' => 'Semester',
    'session' => 'Session',
    'email' => 'Email',
    'phone' => 'Phone',
    'address' => 'Address'
];
$report_columns = isset($_GET['report_columns']) ? $_GET['report_columns'] : ['name', 'college_id', 'course', 'semester'];
if(!is_array($report_columns)) {
    $report_columns = [$report_columns];
}
$report_columns = array_values(array_intersect($report_columns, array_keys($student_display_options)));
if(empty($report_columns)) {
    $report_columns = ['name', 'college_id', 'course', 'semester'];
}
$report_subject = isset($_GET['report_subject']) ? $conn->real_escape_string($_GET['report_subject']) : '';
$report_subjects = [];
$report_rows = [];
$report_period_label = '';
$report_count = 0;
$subject_options = [];
$subject_res = $conn->query("SELECT DISTINCT subject_name FROM attendance ORDER BY subject_name");
while($sub = $subject_res->fetch_assoc()) {
    $subject_options[] = $sub['subject_name'];
}

// Separate variables for each report section
$student_course = isset($_GET['student_course']) ? $conn->real_escape_string($_GET['student_course']) : '';
$student_semester = isset($_GET['student_semester']) ? $conn->real_escape_string($_GET['student_semester']) : '';
$student_columns = isset($_GET['student_columns']) ? $_GET['student_columns'] : ['name', 'college_id', 'course', 'semester'];
if(!is_array($student_columns)) {
    $student_columns = [$student_columns];
}
$student_columns = array_values(array_intersect($student_columns, array_keys($student_display_options)));
if(empty($student_columns)) {
    $student_columns = ['name', 'college_id', 'course', 'semester'];
}
$student_report_rows = [];
$student_report_count = 0;

$attendance_type = isset($_GET['attendance_type']) ? $_GET['attendance_type'] : 'monthly';
$attendance_month = isset($_GET['attendance_month']) ? intval($_GET['attendance_month']) : intval(date('m'));
$attendance_year = isset($_GET['attendance_year']) ? intval($_GET['attendance_year']) : intval(date('Y'));
$attendance_course = isset($_GET['attendance_course']) ? $conn->real_escape_string($_GET['attendance_course']) : '';
$attendance_semester = isset($_GET['attendance_semester']) ? $conn->real_escape_string($_GET['attendance_semester']) : '';
$attendance_subject = isset($_GET['attendance_subject']) ? $conn->real_escape_string($_GET['attendance_subject']) : '';
$attendance_subjects = [];
$attendance_rows = [];
$attendance_period_label = '';
$attendance_count = 0;

// Get report type
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : '';

if($view == 'reports') {
    if($report_type === 'student') {
        // Compute Student Report
        $student_where = "u.role='student' AND u.status='active'";
        if($student_course !== '') {
            $student_where .= " AND u.course='$student_course'";
        }
        if($student_semester !== '') {
            $student_where .= " AND u.semester='$student_semester'";
        }
        $student_sql = "SELECT u.id, u.name, u.college_id, u.course, u.semester, u.session, u.email, u.phone, u.address FROM users u WHERE $student_where ORDER BY u.name";
        $student_res = $conn->query($student_sql);
        while($student = $student_res->fetch_assoc()) {
            $student_report_rows[] = $student;
        }
        $student_report_count = count($student_report_rows);
    } elseif($report_type === 'attendance') {
        // Compute Attendance Report
        if($attendance_type === 'yearly') {
            $attendance_month = 0;
            $attendance_period_label = "Year {$attendance_year}";
            $attendance_start = "{$attendance_year}-01-01";
            $attendance_end = "{$attendance_year}-12-31";
        } else {
            $attendance_month = max(1, min(12, $attendance_month));
            $attendance_year = max(2000, min(2100, $attendance_year));
            $attendance_period_label = date('F Y', strtotime(sprintf('%04d-%02d-01', $attendance_year, $attendance_month)));
            $attendance_start = sprintf('%04d-%02d-01', $attendance_year, $attendance_month);
            $attendance_end = date('Y-m-t', strtotime($attendance_start));
        }

        $attendance_where = "u.role='student' AND u.status='active'";
        if($attendance_course !== '') {
            $attendance_where .= " AND u.course='$attendance_course'";
        }
        if($attendance_semester !== '') {
            $attendance_where .= " AND u.semester='$attendance_semester'";
        }

        if($attendance_subject !== '') {
            $attendance_sql = "SELECT att.date, u.name, u.college_id, u.course, u.semester, att.status
                    FROM attendance att
                    JOIN users u ON att.student_id = u.id
                    WHERE att.subject_name = '$attendance_subject' AND att.date BETWEEN '$attendance_start' AND '$attendance_end' AND $attendance_where
                    ORDER BY att.date, u.name";
            $attendance_res = $conn->query($attendance_sql);
            while($item = $attendance_res->fetch_assoc()) {
                $attendance_rows[] = $item;
            }
            $attendance_count = count($attendance_rows);
        } else {
            $student_sql = "SELECT u.id, u.name, u.college_id, u.course, u.semester FROM users u WHERE $attendance_where ORDER BY u.name";
            $student_res = $conn->query($student_sql);
            while($student = $student_res->fetch_assoc()) {
                $attendance_rows[$student['id']] = [
                    'id' => $student['id'],
                    'name' => $student['name'],
                    'college_id' => $student['college_id'],
                    'course' => $student['course'],
                    'semester' => $student['semester'],
                    'subject_data' => [],
                    'present_days' => 0,
                    'absent_days' => 0,
                    'total_days' => 0,
                    'percentage' => 0
                ];
            }

            if(count($attendance_rows) > 0) {
                $student_ids = implode(',', array_keys($attendance_rows));

                $subject_sql = "SELECT DISTINCT att.subject_name FROM attendance att WHERE att.student_id IN ($student_ids) AND att.date BETWEEN '$attendance_start' AND '$attendance_end' ORDER BY att.subject_name";
                $subject_res = $conn->query($subject_sql);
                while($subject = $subject_res->fetch_assoc()) {
                    $attendance_subjects[] = $subject['subject_name'];
                }

                if(count($attendance_subjects) > 0) {
                    $attendance_sql = "SELECT att.student_id, att.subject_name,
                            SUM(CASE WHEN att.status='Present' THEN 1 ELSE 0 END) AS present_days,
                            SUM(CASE WHEN att.status='Absent' THEN 1 ELSE 0 END) AS absent_days,
                            COUNT(*) AS total_days
                            FROM attendance att
                            WHERE att.student_id IN ($student_ids) AND att.date BETWEEN '$attendance_start' AND '$attendance_end'
                            GROUP BY att.student_id, att.subject_name
                            ORDER BY att.student_id, att.subject_name";
                    $attendance_res = $conn->query($attendance_sql);
                    while($item = $attendance_res->fetch_assoc()) {
                        $sid = intval($item['student_id']);
                        if(!isset($attendance_rows[$sid])) {
                            continue;
                        }
                        $present = intval($item['present_days']);
                        $absent = intval($item['absent_days']);
                        $total = intval($item['total_days']);

                        $attendance_rows[$sid]['subject_data'][$item['subject_name']] = [
                            'present' => $present,
                            'absent' => $absent,
                            'total' => $total
                        ];
                        $attendance_rows[$sid]['present_days'] += $present;
                        $attendance_rows[$sid]['absent_days'] += $absent;
                        $attendance_rows[$sid]['total_days'] += $total;
                    }
                }

                foreach($attendance_rows as &$row) {
                    $row['percentage'] = $row['total_days'] > 0 ? round(($row['present_days'] / $row['total_days']) * 100, 2) : 0;
                }
                unset($row);
            }

            $attendance_rows = array_values($attendance_rows);
            $attendance_count = count($attendance_rows);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .sidebar { min-height: 100vh; width: 250px; position: fixed; top: 0; left: 0; z-index: 100; }
        .main-content { margin-left: 250px; padding: 20px; width: calc(100% - 250px); }
        .profile-pic-large { width: 150px; height: 150px; object-fit: cover; border-radius: 50%; border: 4px solid #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    </style>
</head>
<body class="bg-light">

<div class="sidebar bg-dark text-white p-3">
    <h4 class="text-center mb-4">Admin Panel</h4>
    <hr>
    <ul class="nav flex-column">
        <li class="nav-item"><a href="?view=dashboard" class="nav-link text-white <?php echo ($view=='dashboard')?'active bg-primary':''; ?>"><i class="fas fa-home me-2"></i> Dashboard</a></li>
        <li class="nav-item"><a href="?view=timetable" class="nav-link text-white <?php echo ($view=='timetable')?'active bg-primary':''; ?>"><i class="fas fa-calendar-alt me-2"></i> Time Table</a></li>
        <li class="nav-item"><a href="?view=attendance" class="nav-link text-white <?php echo ($view=='attendance')?'active bg-primary':''; ?>"><i class="fas fa-check-circle me-2"></i> Attendance</a></li>
        <li class="nav-item"><a href="?view=reports" class="nav-link text-white <?php echo ($view=='reports')?'active bg-primary':''; ?>"><i class="fas fa-file-alt me-2"></i> Reports</a></li>
        <li class="nav-item"><a href="?view=students" class="nav-link text-white <?php echo ($view=='students')?'active bg-primary':''; ?>"><i class="fas fa-user-graduate me-2"></i> Manage Students</a></li>
        <li class="nav-item"><a href="?view=faculty" class="nav-link text-white <?php echo ($view=='faculty')?'active bg-primary':''; ?>"><i class="fas fa-chalkboard-teacher me-2"></i> Manage Faculty</a></li>
        <li class="nav-item"><a href="advanced_quiz.php" class="nav-link text-white"><i class="fas fa-rocket me-2"></i> Quiz Portal</a></li>
        <li class="nav-item"><a href="?view=notice" class="nav-link text-white <?php echo ($view=='notice')?'active bg-primary':''; ?>"><i class="fas fa-bullhorn me-2"></i> Notice Board <?php if($badge_count > 0) { ?><span class="badge bg-danger ms-2"><?php echo $badge_count; ?></span><?php } ?></a></li>
        <li class="nav-item"><a href="admin_broadcast.php" class="nav-link text-white"><i class="fas fa-envelope me-2"></i> Send Mail to Users</a></li>
        <li class="nav-item mt-5"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <?php if(isset($msg)) echo $msg; ?>

    <?php if($view == 'dashboard') { ?>
        <h2>College Overview</h2>
        <div class="row mb-4 mt-3">
            <div class="col-md-3"><a href="?view=students" class="card-link"><div class="card p-3 bg-primary text-white shadow"><h3><?php echo $active_students; ?></h3> <p class="mb-0">Active Students</p></div></a></div>
            <div class="col-md-3"><a href="?view=faculty" class="card-link"><div class="card p-3 bg-success text-white shadow"><h3><?php echo $total_teachers; ?></h3> <p class="mb-0">Total Faculty</p></div></a></div>
            <div class="col-md-3"><a href="?view=notice" class="card-link"><div class="card p-3 bg-info text-white shadow position-relative"><h3 class="fs-2"><i class="fas fa-bullhorn"></i></h3> <p class="mb-0">Notice Board</p><?php if($badge_count > 0) { ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?php echo $badge_count; ?></span><?php } ?></div></a></div>
            <div class="col-md-3"><a href="?view=students&filter=pending" class="card-link"><div class="card p-3 bg-warning text-dark shadow"><h3><?php echo $pending_requests; ?></h3> <p class="mb-0">Pending Requests</p></div></a></div>
        </div>
        <div class="card mb-4 p-3 shadow-sm"><h5>User Statistics Graph</h5><canvas id="myChart" style="max-height: 350px;"></canvas></div>

    <?php } elseif($view == 'students') { ?>
        <h2>🎓 Student Management</h2>
        
        <div class="card shadow mb-4 mt-3">
            <div class="card-header bg-primary text-white"><i class="fas fa-plus-circle"></i> Add New Student</div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-2">
                        <div class="col-md-3"><input type="text" name="s_name" class="form-control" pattern="^[a-zA-Z\s]{3,50}$" placeholder="Student Name" required></div>
                        <div class="col-md-2"><input type="text" name="s_cid" class="form-control" pattern="^[A-Z0-9]{3,20}$" placeholder="College ID" required></div>
                        <div class="col-md-3"><input type="email" name="s_email" class="form-control" placeholder="Email" required></div>
                        <div class="col-md-2"><input type="password" name="s_pass" class="form-control" placeholder="Password" minlength="6" required></div>
                        <div class="col-md-2">
                            <select name="s_course" class="form-select" required><option value="">Course</option><option value="BCA">BCA</option><option value="B.Sc">B.Sc-IT</option></select>
                        </div>
                        <div class="col-md-2">
                            <select name="s_sem" class="form-select" required><option value="">Sem</option>
                            <option value="Sem-1">1</option>
                            <option value="Sem-2">2</option>
                            <option value="Sem-3">3</option>
                            <option value="Sem-4">4</option>
                            <option value="Sem-5">5</option>
                            <option value="Sem-6">6</option>
                        </select>
                        </div>
                        <div class="col-md-2">
                            <select name="s_session" class="form-select" required><option value="2023-2026">23-26</option><option value="2024-2027">24-27</option></select>
                        </div>
                        <div class="col-12 mt-2"><button type="submit" name="add_student" class="btn btn-primary w-100">Add Student</button></div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow">
            <div class="card-body">
                <table class="table table-striped table-hover">
                    <thead class="table-dark"><tr><th>ID</th><th>Name (Click to View)</th><th>Course</th><th>Session</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php
                        $filter = isset($_GET['filter']) && $_GET['filter']=='pending' ? "AND status='pending'" : "";
                        $res = $conn->query("SELECT * FROM users WHERE role='student' $filter ORDER BY status DESC");
                        while($row = $res->fetch_assoc()){
                            $badge = ($row['status']=='active') ? 'bg-success' : 'bg-warning text-dark';
                            echo "<tr>
                                <td>{$row['college_id']}</td>
                                <td>
                                    <a href='?view=profile&id={$row['id']}' class='text-decoration-none fw-bold text-primary'>
                                        <i class='fas fa-eye'></i> {$row['name']}
                                    </a> 
                                    <span class='badge $badge'>{$row['status']}</span>
                                </td>
                                <td>{$row['course']} ({$row['semester']})</td>
                                <td>{$row['session']}</td>
                                <td>
                                    <a href='?view=edit_student&id={$row['id']}' class='btn btn-sm btn-info text-white'><i class='fas fa-edit'></i></a>
                                    <a href='?delete_student={$row['id']}' class='btn btn-sm btn-danger' onclick='return confirm(\"Delete student?\")'><i class='fas fa-trash'></i></a> 
                                    " . ($row['status']=='pending' ? "<a href='approve_user.php?id={$row['id']}' class='btn btn-sm btn-success'>Approve</a>" : "") . "
                                </td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php } elseif($view == 'profile' && isset($_GET['id'])) { 
        $id = $_GET['id'];
        $u = $conn->query("SELECT * FROM users WHERE id='$id'")->fetch_assoc();
        // Image logic
        $pic = !empty($u['profile_pic']) ? $u['profile_pic'] : 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
    ?>
        <div class="container">
            <a href="?view=students" class="btn btn-secondary mb-3"><i class="fas fa-arrow-left"></i> Back to List</a>
            <div class="card shadow">
                <div class="card-header bg-primary text-white text-center"><h3>Student Profile Details</h3></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 text-center border-end">
                            <img src="<?php echo $pic; ?>" class="profile-pic-large mb-3" alt="Profile Pic">
                            <h4><?php echo $u['name']; ?></h4>
                            <p class="text-muted"><?php echo $u['college_id']; ?></p>
                            <span class="badge bg-success fs-6"><?php echo $u['status']; ?></span>
                        </div>
                        <div class="col-md-8">
                            <h5 class="text-primary border-bottom pb-2">📌 Academic Info</h5>
                            <div class="row mb-3">
                                <div class="col-6"><strong>Course:</strong> <?php echo $u['course']; ?></div>
                                <div class="col-6"><strong>Semester:</strong> <?php echo $u['semester']; ?></div>
                                <div class="col-6"><strong>Session:</strong> <?php echo $u['session']; ?></div>
                                <div class="col-6"><strong>Admission Date:</strong> <?php echo $u['admission_date']; ?></div>
                            </div>
                            <h5 class="text-primary border-bottom pb-2 mt-4">📞 Personal Info</h5>
                            <div class="row">
                                <div class="col-6"><strong>Email:</strong> <?php echo $u['email']; ?></div>
                                <div class="col-6"><strong>Phone:</strong> <?php echo $u['phone']; ?></div>
                                <div class="col-6"><strong>Gender:</strong> <?php echo $u['gender']; ?></div>
                                <div class="col-6"><strong>DOB:</strong> <?php echo $u['dob']; ?></div>
                                <div class="col-12 mt-2"><strong>Address:</strong> <br><?php echo nl2br($u['address']); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php } elseif($view == 'edit_student' && isset($_GET['id'])) { 
        $id = $_GET['id'];
        $row = $conn->query("SELECT * FROM users WHERE id='$id'")->fetch_assoc();
    ?>
        <h2>✏️ Edit Student Details</h2>
        <div class="card shadow mt-3">
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="edit_id" value="<?php echo $row['id']; ?>">
                    <div class="row g-3">
                        <div class="col-md-6"><label>Full Name</label><input type="text" name="edit_name" class="form-control" value="<?php echo $row['name']; ?>" required></div>
                        <div class="col-md-6"><label>College ID</label><input type="text" name="edit_cid" class="form-control" value="<?php echo $row['college_id']; ?>" required></div>
                        <div class="col-md-6"><label>Email</label><input type="email" name="edit_email" class="form-control" value="<?php echo $row['email']; ?>" required></div>
                        <div class="col-md-6"><label>Phone</label><input type="number" name="edit_phone" class="form-control" value="<?php echo $row['phone']; ?>"></div>
                        <div class="col-md-4">
                            <label>Course</label>
                            <select name="edit_course" class="form-select">
                                <option value="BCA" <?php if($row['course']=='BCA') echo 'selected'; ?>>BCA</option>
                                <option value="B.Sc" <?php if($row['course']=='B.Sc') echo 'selected'; ?>>B.Sc-IT</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label>Semester</label>
                            <select name="edit_sem" class="form-select">
                                <option value="Sem-1" <?php if($row['semester']=='Sem-1') echo 'selected'; ?>>Sem-1</option>
                                <option value="Sem-2" <?php if($row['semester']=='Sem-2') echo 'selected'; ?>>Sem-2</option>
                                <option value="Sem-3" <?php if($row['semester']=='Sem-3') echo 'selected'; ?>>Sem-3</option>
                                <option value="Sem-4" <?php if($row['semester']=='Sem-4') echo 'selected'; ?>>Sem-4</option>
                                <option value="Sem-5" <?php if($row['semester']=='Sem-5') echo 'selected'; ?>>Sem-5</option>
                                <option value="Sem-6" <?php if($row['semester']=='Sem-6') echo 'selected'; ?>>Sem-6</option>
                                </select>
                        </div>
                        <div class="col-md-4">
                            <label>Session</label>
                            <select name="edit_session" class="form-select">
                                <option value="2023-2026" <?php if($row['session']=='2023-2026') echo 'selected'; ?>>23-26</option>
                                <option value="2024-2027" <?php if($row['session']=='2024-2027') echo 'selected'; ?>>24-27</option>
                                <option value="2025-2028" <?php if($row['session']=='2025-2028') echo 'selected'; ?>>25-28</option>
                            </select>
                        </div>
                        <div class="col-12"><label>Address</label><textarea name="edit_address" class="form-control" rows="2"><?php echo $row['address']; ?></textarea></div>
                        <div class="col-12 text-end"><a href="?view=students" class="btn btn-secondary me-2">Cancel</a><button type="submit" name="update_student" class="btn btn-primary">Update Details</button></div>
                    </div>
                </form>
            </div>
        </div>

    <?php } elseif($view == 'notice') { ?>
        <h2>Notice Board Manager</h2>
        <div class="card shadow p-4 mb-4 mt-3 border-top border-primary border-4">
            <h5 class="mb-3">Post a New Notice</h5>
            <form method="POST">
                <div class="mb-3"><input type="text" name="title" class="form-control" placeholder="Notice Title" required></div>
                <div class="mb-3"><textarea name="message" class="form-control" rows="2" placeholder="Write details..." required></textarea></div>
                <div class="row"><div class="col-md-6"><select name="audience" class="form-select"><option value="all">For Everyone</option><option value="student">For Students Only</option><option value="teacher">For Teachers Only</option></select></div><div class="col-md-6 text-end"><button type="submit" name="post_notice" class="btn btn-primary px-4">Publish</button></div></div>
            </form>
        </div>
        <div class="row">
            <?php $res = $conn->query("SELECT * FROM notices ORDER BY created_at DESC"); while($row = $res->fetch_assoc()){ ?>
            <div class="col-md-12 mb-3"><div class="card shadow-sm border-start border-4 border-warning"><div class="card-body"><div class="d-flex justify-content-between"><div><h5 class="mb-0"><?php echo $row['title']; ?></h5></div><a href="?delete_notice=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?');"><i class="fas fa-trash"></i></a></div><p class="mt-2"><?php echo nl2br($row['message']); ?></p></div></div></div>
            <?php } ?>
        </div>

    <?php } elseif($view == 'attendance') { ?>
        <h2>Master Attendance Control</h2>
        <div class="card shadow mt-3"><div class="card-body"><form method="POST" class="row g-3"><div class="col-md-3"><select name="course" class="form-select" required><option value="">Course</option><option value="BCA">BCA</option><option value="B.Sc">B.Sc-IT</option></select></div><div class="col-md-3"><select name="semester" class="form-select" required><option value="Sem-1">Sem-1</option><option value="Sem-2">Sem-2</option><option value="Sem-3">Sem-3</option><option value="Sem-4">Sem-4</option><option value="Sem-5">Sem-5</option><option value="Sem-6">Sem-6</option></select></div><div class="col-md-3"><input type="text" name="subject" class="form-control" placeholder="Subject" required></div><div class="col-md-3"><input type="date" name="att_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required></div><div class="col-12"><button type="submit" name="fetch_attendance" class="btn btn-primary w-100">Fetch List</button></div></form>
        <?php if(isset($_POST['fetch_attendance'])) { 
            $c=$_POST['course']; $s=$_POST['semester']; $d=$_POST['att_date']; $sub=$_POST['subject']; 
            $stds = $conn->query("SELECT * FROM users WHERE role='student' AND course='$c' AND semester='$s' AND status='active'"); ?>
            <hr><form action="save_attendance_bulk.php" method="POST"><input type="hidden" name="date" value="<?php echo $d; ?>"><input type="hidden" name="course" value="<?php echo $c; ?>"><input type="hidden" name="semester" value="<?php echo $s; ?>"><input type="hidden" name="subject" value="<?php echo $sub; ?>"><table class="table table-bordered mt-3"><thead class="table-light"><tr><th>Name</th><th>Status</th><th>Action</th></tr></thead><tbody><?php while($std = $stds->fetch_assoc()) { $sid=$std['id']; $chk=$conn->query("SELECT status FROM attendance WHERE student_id='$sid' AND date='$d' AND subject_name='$sub'"); $est=($chk->num_rows>0)?$chk->fetch_assoc()['status']:''; ?><tr><td><?php echo $std['name']; ?></td><td><?php echo $est?:'Not Marked'; ?></td><td><input type="radio" name="status[<?php echo $sid; ?>]" value="Present" <?php if($est=='Present') echo 'checked'; ?> required> P <input type="radio" name="status[<?php echo $sid; ?>]" value="Absent" <?php if($est=='Absent') echo 'checked'; ?>> A</td></tr><?php } ?></tbody></table><button type="submit" class="btn btn-success w-100 mt-3">Save</button></form>
        <?php } ?></div></div>

    <?php } elseif($view == 'reports') { ?>
        <h2>📊 Reports</h2>

        <?php if($report_type === '') { ?>
            <!-- Report Selection Landing Page -->
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card shadow">
                        <div class="card-body text-center">
                            <h4 class="card-title mb-4">Choose Report Type</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <a href="?view=reports&report_type=student" class="btn btn-primary btn-lg w-100 mb-3">
                                        <i class="fas fa-user-graduate fa-2x mb-2"></i><br>
                                        Student Report
                                    </a>
                                    <p class="text-muted">View student information with customizable columns</p>
                                </div>
                                <div class="col-md-6">
                                    <a href="?view=reports&report_type=attendance" class="btn btn-success btn-lg w-100 mb-3">
                                        <i class="fas fa-calendar-check fa-2x mb-2"></i><br>
                                        Attendance Report
                                    </a>
                                    <p class="text-muted">View attendance records with subject-wise details</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php } elseif($report_type === 'student') { ?>
            <!-- Student Report Page -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3>Student Report</h3>
                <a href="?view=reports" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Reports</a>
            </div>
            <div class="card shadow mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <input type="hidden" name="view" value="reports">
                        <input type="hidden" name="report_type" value="student">
                        <div class="col-md-6">
                            <label class="form-label">Course</label>
                            <select name="student_course" class="form-select">
                                <option value="">All Courses</option>
                                <option value="BCA" <?php echo $student_course=='BCA'?'selected':''; ?>>BCA</option>
                                <option value="B.Sc" <?php echo $student_course=='B.Sc'?'selected':''; ?>>B.Sc-IT</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Semester</label>
                            <select name="student_semester" class="form-select">
                                <option value="">All Semesters</option>
                                <option value="Sem-1" <?php echo $student_semester=='Sem-1'?'selected':''; ?>>Sem-1</option>
                                <option value="Sem-2" <?php echo $student_semester=='Sem-2'?'selected':''; ?>>Sem-2</option>
                                <option value="Sem-3" <?php echo $student_semester=='Sem-3'?'selected':''; ?>>Sem-3</option>
                                <option value="Sem-4" <?php echo $student_semester=='Sem-4'?'selected':''; ?>>Sem-4</option>
                                <option value="Sem-5" <?php echo $student_semester=='Sem-5'?'selected':''; ?>>Sem-5</option>
                                <option value="Sem-6" <?php echo $student_semester=='Sem-6'?'selected':''; ?>>Sem-6</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Columns to display</label>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach($student_display_options as $col_key => $col_label) {
                                    $checked = in_array($col_key, $student_columns) ? 'checked' : '';
                                    echo '<div class="form-check"><input class="form-check-input" type="checkbox" name="student_columns[]" value="' . $col_key . '" id="student_col_' . $col_key . '" ' . $checked . '><label class="form-check-label" for="student_col_' . $col_key . '">' . $col_label . '</label></div>';
                                } ?>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary w-100">Show Student Report</button>
                        </div>
                    </form>
                </div>
            </div>
            <?php $student_column_query = ''; foreach($student_columns as $col) { $student_column_query .= '&student_columns[]=' . urlencode($col); } ?>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div><strong>Course:</strong> <?php echo $student_course ?: 'All'; ?> | <strong>Semester:</strong> <?php echo $student_semester ?: 'All'; ?></div>
                <div>
                    <a href="attendance_report_export.php?view=reports&report_mode=students&student_course=<?php echo urlencode($student_course); ?>&student_semester=<?php echo urlencode($student_semester); ?><?php echo $student_column_query; ?>&format=pdf" class="btn btn-danger me-2" target="_blank"><i class="fas fa-file-pdf"></i> PDF</a>
                    <a href="attendance_report_export.php?view=reports&report_mode=students&student_course=<?php echo urlencode($student_course); ?>&student_semester=<?php echo urlencode($student_semester); ?><?php echo $student_column_query; ?>&format=excel" class="btn btn-success" target="_blank"><i class="fas fa-file-excel"></i> Excel</a>
                </div>
            </div>
            <?php if($student_report_count > 0) { ?>
                <div class="card shadow">
                    <div class="card-body">
                        <table class="table table-bordered table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <?php foreach($student_columns as $col_key) { echo '<th>' . htmlspecialchars($student_display_options[$col_key]) . '</th>'; } ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($student_report_rows as $row) { ?>
                                    <tr>
                                        <?php foreach($student_columns as $col_key) { echo '<td>' . htmlspecialchars($row[$col_key] ?? '') . '</td>'; } ?>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php } else { ?>
                <div class="alert alert-info">No student records found for the selected filter.</div>
            <?php } ?>

        <?php } elseif($report_type === 'attendance') { ?>
            <!-- Attendance Report Page -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3>Attendance Report</h3>
                <a href="?view=reports" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Reports</a>
            </div>
            <div class="card shadow mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <input type="hidden" name="view" value="reports">
                        <input type="hidden" name="report_type" value="attendance">
                        <div class="col-md-6">
                            <label class="form-label">Report Type</label>
                            <select name="attendance_type" class="form-select">
                                <option value="monthly" <?php echo $attendance_type=='monthly'?'selected':''; ?>>Monthly</option>
                                <option value="yearly" <?php echo $attendance_type=='yearly'?'selected':''; ?>>Yearly</option>
                            </select>
                        </div>
                        <?php if($attendance_type == 'monthly') { ?>
                        <div class="col-md-6">
                            <label class="form-label">Month</label>
                            <select name="attendance_month" class="form-select">
                                <?php for($i=1;$i<=12;$i++){ $selected = ($attendance_month==$i)?'selected':''; echo "<option value='$i' $selected>" . date('F',strtotime("2000-$i-01")) . "</option>"; } ?>
                            </select>
                        </div>
                        <?php } ?>
                        <div class="col-md-6">
                            <label class="form-label">Year</label>
                            <select name="attendance_year" class="form-select">
                                <?php for($y=date('Y'); $y>=2020; $y--){ $selected = ($attendance_year==$y)?'selected':''; echo "<option value='$y' $selected>$y</option>"; } ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Course</label>
                            <select name="attendance_course" class="form-select">
                                <option value="">All Courses</option>
                                <option value="BCA" <?php echo $attendance_course=='BCA'?'selected':''; ?>>BCA</option>
                                <option value="B.Sc" <?php echo $attendance_course=='B.Sc'?'selected':''; ?>>B.Sc-IT</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Semester</label>
                            <select name="attendance_semester" class="form-select">
                                <option value="">All Semesters</option>
                                <option value="Sem-1" <?php echo $attendance_semester=='Sem-1'?'selected':''; ?>>Sem-1</option>
                                <option value="Sem-2" <?php echo $attendance_semester=='Sem-2'?'selected':''; ?>>Sem-2</option>
                                <option value="Sem-3" <?php echo $attendance_semester=='Sem-3'?'selected':''; ?>>Sem-3</option>
                                <option value="Sem-4" <?php echo $attendance_semester=='Sem-4'?'selected':''; ?>>Sem-4</option>
                                <option value="Sem-5" <?php echo $attendance_semester=='Sem-5'?'selected':''; ?>>Sem-5</option>
                                <option value="Sem-6" <?php echo $attendance_semester=='Sem-6'?'selected':''; ?>>Sem-6</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Subject</label>
                            <select name="attendance_subject" class="form-select">
                                <option value="">All Subjects</option>
                                <?php foreach($subject_options as $subject_option){ $sel = ($attendance_subject==$subject_option)?'selected':''; echo "<option value='" . htmlspecialchars($subject_option) . "' $sel>" . htmlspecialchars($subject_option) . "</option>"; } ?>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary w-100">Show Attendance Report</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div><strong>Report:</strong> <?php echo $attendance_type == 'yearly' ? 'Yearly' : 'Monthly'; ?> | <strong>Course:</strong> <?php echo $attendance_course ?: 'All'; ?> | <strong>Semester:</strong> <?php echo $attendance_semester ?: 'All'; ?> | <strong>Subject:</strong> <?php echo $attendance_subject ?: 'All Subjects'; ?></div>
                <div>
                    <a href="attendance_report_export.php?view=reports&report_mode=attendance&attendance_type=<?php echo $attendance_type; ?>&attendance_month=<?php echo $attendance_month; ?>&attendance_year=<?php echo $attendance_year; ?>&attendance_course=<?php echo urlencode($attendance_course); ?>&attendance_semester=<?php echo urlencode($attendance_semester); ?>&attendance_subject=<?php echo urlencode($attendance_subject); ?>&format=pdf" class="btn btn-danger me-2" target="_blank"><i class="fas fa-file-pdf"></i> PDF</a>
                    <a href="attendance_report_export.php?view=reports&report_mode=attendance&attendance_type=<?php echo $attendance_type; ?>&attendance_month=<?php echo $attendance_month; ?>&attendance_year=<?php echo $attendance_year; ?>&attendance_course=<?php echo urlencode($attendance_course); ?>&attendance_semester=<?php echo urlencode($attendance_semester); ?>&attendance_subject=<?php echo urlencode($attendance_subject); ?>&format=excel" class="btn btn-success" target="_blank"><i class="fas fa-file-excel"></i> Excel</a>
                </div>
            </div>
            <?php if($attendance_count > 0) { ?>
                <?php if($attendance_subject !== '') { ?>
                    <div class="card shadow">
                        <div class="card-body">
                            <table class="table table-bordered table-hover">
                                <thead class="table-dark">
                                    <tr><th>Date</th><th>Name</th><th>College ID</th><th>Course</th><th>Semester</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach($attendance_rows as $row) { ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['date']); ?></td>
                                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                                            <td><?php echo htmlspecialchars($row['college_id']); ?></td>
                                            <td><?php echo htmlspecialchars($row['course']); ?></td>
                                            <td><?php echo htmlspecialchars($row['semester']); ?></td>
                                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php } else { ?>
                    <div class="card shadow">
                        <div class="card-body">
                            <table class="table table-bordered table-hover">
                                <thead class="table-dark">
                                    <tr><th>Name</th><th>College ID</th><th>Course</th><th>Semester</th><?php foreach($attendance_subjects as $subject){ ?><th><?php echo htmlspecialchars($subject); ?></th><?php } ?><th>Present</th><th>Absent</th><th>Total</th><th>% Present</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach($attendance_rows as $row) { ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                                            <td><?php echo htmlspecialchars($row['college_id']); ?></td>
                                            <td><?php echo htmlspecialchars($row['course']); ?></td>
                                            <td><?php echo htmlspecialchars($row['semester']); ?></td>
                                            <?php foreach($attendance_subjects as $subject) {
                                                $subject_data = $row['subject_data'][$subject] ?? ['present' => 0, 'total' => 0];
                                                echo '<td>P:' . $subject_data['present'] . ' / T:' . $subject_data['total'] . '</td>';
                                            } ?>
                                            <td><?php echo $row['present_days']; ?></td>
                                            <td><?php echo $row['absent_days']; ?></td>
                                            <td><?php echo $row['total_days']; ?></td>
                                            <td><?php echo $row['percentage']; ?>%</td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php } ?>
            <?php } else { ?>
                <div class="alert alert-info">No attendance records found for the selected filter.</div>
            <?php } ?>
        <?php } ?>

    <?php } elseif($view == 'faculty') { ?>
        <h2>Faculty Management</h2>
        <div class="card shadow mb-4 mt-3"><div class="card-body"><form method="POST"><div class="row g-2"><div class="col-md-3"><input type="text" name="t_name" class="form-control" pattern="^[a-zA-Z\s]{3,50}$" placeholder="Name (letters only)" required></div><div class="col-md-3"><input type="email" name="t_email" class="form-control" placeholder="Email" required></div><div class="col-md-3"><input type="password" name="t_pass" class="form-control" minlength="6" placeholder="Password (min 6)" required></div><div class="col-md-3"><button type="submit" name="add_teacher" class="btn btn-success w-100">Add</button></div></div></form></div></div>
        <div class="card shadow"><div class="card-body"><table class="table table-hover"><thead><tr><th>Name</th><th>Email</th><th>Action</th></tr></thead><tbody><?php $res=$conn->query("SELECT * FROM users WHERE role='teacher'"); while($row=$res->fetch_assoc()){ echo "<tr><td>{$row['name']}</td><td>{$row['email']}</td><td><a href='?delete_student={$row['id']}' class='btn btn-sm btn-outline-danger' onclick='return confirm(\"Remove?\")'>Remove</a></td></tr>"; } ?></tbody></table></div></div>
    <?php // --- TIMETABLE VIEW START ---
    } elseif($view == 'timetable') { ?>
        
        <h2>📅 Manage Time Table</h2>
        
        <div class="card shadow mb-4 mt-3">
            <div class="card-header bg-dark text-white">Add Daily Routine</div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="fw-bold">Course</label>
                            <select name="course" class="form-select" required>
                                <option value="">Select Course</option>
                                <option value="BCA">BCA</option>
                                <option value="B.Sc">B.Sc</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="fw-bold">Semester</label>
                            <select name="semester" class="form-select" required>
                                <option value="">Select Semester</option>
                                <option value="Sem-1">Sem-1</option>
                                <option value="Sem-2">Sem-2</option>
                                <option value="Sem-3">Sem-3</option>
                                <option value="Sem-4">Sem-4</option>
                                <option value="Sem-5">Sem-5</option>
                                <option value="Sem-6">Sem-6</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="fw-bold">Day</label>
                            <select name="day" class="form-select" required>
                                <option value="Monday">Monday</option>
                                <option value="Tuesday">Tuesday</option>
                                <option value="Wednesday">Wednesday</option>
                                <option value="Thursday">Thursday</option>
                                <option value="Friday">Friday</option>
                                <option value="Saturday">Saturday</option>
                            </select>
                        </div>
                    </div>
                    
                    <hr>
                    <label class="fw-bold text-primary">Add Subjects & Timing</label>
                    
                    <div id="schedule_rows">
                        <div class="row g-2 mt-2">
                            <div class="col-md-2"><input type="time" name="time_from[]" class="form-control" required><small>From</small></div>
                            <div class="col-md-2"><input type="time" name="time_to[]" class="form-control" required><small>To</small></div>
                            <div class="col-md-4"><input type="text" name="subject[]" class="form-control" placeholder="Subject Name" required></div>
                            <div class="col-md-3"><input type="text" name="teacher[]" class="form-control" placeholder="Teacher Name" required></div>
                            <div class="col-md-1"></div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addRow()">
                            <i class="fas fa-plus"></i> Add Subject</button>
                        <button type="submit" name="save_timetable" class="btn btn-success float-end">Save Routine</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow">
            <div class="card-header bg-primary text-white">View Routine</div>
            <div class="card-body">
                <form method="GET" class="row g-2 mb-3">
                    <input type="hidden" name="view" value="timetable">
                    <div class="col-md-4">
                        <select name="v_course" class="form-select">
                            <option value="">Filter Course</option><option value="BCA">BCA</option><option value="B.Sc">B.Sc-IT</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <select name="v_sem" class="form-select">
                            <option value="">Filter Semester</option>
                            <option value="Sem-1">Sem-1</option>
                            <option value="Sem-2">Sem-2</option>
                            <option value="Sem-3">Sem-3</option>
                            <option value="Sem-4">Sem-4</option>
                            <option value="Sem-5">Sem-5</option>
                            <option value="Sem-6">Sem-6</option>
                        </select>
                    </div>
                    <div class="col-md-2"><button type="submit" class="btn btn-dark w-100">Show</button></div>
                </form>

                <table class="table table-bordered table-striped">
                    <thead class="table-dark"><tr><th>Day</th>
                    <th>Time</th>
                    <th>Subject</th>
                    <th>Teacher</th>
                    <th>Class</th>
                    <th>Action</th>
                    </tr></thead>
                    <tbody>
                        <?php
                        $filter = "";
                        if(isset($_GET['v_course']) && $_GET['v_course']!='') $filter .= " AND course='{$_GET['v_course']}'";
                        if(isset($_GET['v_sem']) && $_GET['v_sem']!='') $filter .= " AND semester='{$_GET['v_sem']}'";

                        $res = $conn->query("SELECT * FROM timetable WHERE 1 $filter ORDER BY FIELD(day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'), time_from");
                        while($row = $res->fetch_assoc()){
                            $t_start = date("h:i A", strtotime($row['time_from']));
                            $t_end = date("h:i A", strtotime($row['time_to']));
                            echo "<tr>
                                <td class='fw-bold'>{$row['day']}</td>
                                <td>$t_start - $t_end</td>
                                <td>{$row['subject']}</td>
                                <td>{$row['teacher']}</td>
                                <td>{$row['course']} ({$row['semester']})</td>
                                <td><a href='?view=timetable&delete_timetable={$row['id']}' class='btn btn-sm btn-danger' onclick='return confirm(\"Delete?\")'><i class='fas fa-trash'></i></a></td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php // --- TIMETABLE VIEW END --- ?>
    <?php } ?>

</div>

<?php if($view == 'dashboard') { ?>
<script>
const ctx = document.getElementById('myChart');
if(ctx){ new Chart(ctx, { type: 'bar', data: { labels: ['Students', 'Teachers', 'Pending Requests'], datasets: [{ label: 'Count', data: [<?php echo $active_students; ?>, <?php echo $total_teachers; ?>, <?php echo $pending_requests; ?>], backgroundColor: ['#0d6efd', '#198754', '#ffc107'] }] } }); }
</script>
<?php } ?>

<script>
function addRow() {
    var div = document.createElement('div');
    div.className = 'row g-2 mt-2';
    div.innerHTML = `
        <div class="col-md-2"><input type="time" name="time_from[]" class="form-control" required></div>
        <div class="col-md-2"><input type="time" name="time_to[]" class="form-control" required></div>
        <div class="col-md-4"><input type="text" name="subject[]" class="form-control" placeholder="Subject Name" required></div>
        <div class="col-md-3"><input type="text" name="teacher[]" class="form-control" placeholder="Teacher Name" required></div>
        <div class="col-md-1"><button type="button" class="btn btn-danger btn-sm" onclick="this.parentElement.parentElement.remove()">X</button></div>
    `;
    document.getElementById('schedule_rows').appendChild(div);
}
</script>
</body>
</html>
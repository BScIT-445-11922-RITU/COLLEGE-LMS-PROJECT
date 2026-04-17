<?php 
include 'db.php'; 
session_start();

// Security: require login
if(!isset($_SESSION['user_id'])){ 
    header("Location: index.php"); 
    exit(); 
}

// Delete notice (admin only)
if(isset($_GET['delete_id'])) {
    if($_SESSION['role'] == 'admin') {
        $id = $_GET['delete_id'];
        $conn->query("DELETE FROM notices WHERE id='$id'");
        echo "<script>alert('Notice Deleted Successfully!'); window.location='notice_board.php';</script>";
    } else {
        echo "<script>alert('Access Denied!'); window.location='notice_board.php';</script>";
    }
}
?>
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>College Notice Board</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="style.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary"><i class="fas fa-bullhorn"></i> Digital Notice Board</h2>
        
        <a href="<?php echo ($_SESSION['role']=='admin') ? 'admin_dashboard.php' : (($_SESSION['role']=='teacher') ? 'teacher_dashboard.php' : 'student_dashboard.php'); ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <?php if($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'teacher') { ?>
    <div class="card shadow p-4 mb-4 border-primary" style="border-top: 5px solid #0d6efd;">
        <h5 class="mb-3"><i class="fas fa-pen-nib"></i> Post a New Notice</h5>
        <form method="POST">
            <div class="mb-3">
                <input type="text" name="title" class="form-control" placeholder="Notice Title (e.g. Exam Date Sheet)" required>
            </div>
            <div class="mb-3">
                <textarea name="message" class="form-control" rows="3" placeholder="Write details here..." required></textarea>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <select name="audience" class="form-select">
                        <option value="all">For Everyone</option>
                        <option value="student">For Students Only</option>
                        <option value="teacher">For Teachers Only</option>
                    </select>
                </div>
                <div class="col-md-6 text-end">
                    <button type="submit" name="post_notice" class="btn btn-primary px-4"><i class="fas fa-paper-plane"></i> Publish</button>
                </div>
            </div>
        </form>
        
        <?php
        // Post new notice
        if(isset($_POST['post_notice'])){
            $title = $_POST['title']; 
            $message = $_POST['message']; 
            $audience = $_POST['audience'];
            $sender = $_SESSION['name'];
            
            $sql = "INSERT INTO notices (title, message, audience, posted_by) VALUES ('$title', '$message', '$audience', '$sender')";
            if($conn->query($sql)){
                echo "<div class='alert alert-success mt-3'>Notice Published Successfully!</div>";
                echo "<meta http-equiv='refresh' content='1'>"; 
            }
        }
        ?>
    </div>
    
    <?php } ?>

    <div class="row">
        <?php
        $role = $_SESSION['role'];
        
        // Get notices based on user role
        if($role == 'admin' || $role == 'teacher'){
            $sql = "SELECT * FROM notices ORDER BY created_at DESC";
        } else {
            $sql = "SELECT * FROM notices WHERE audience='all' OR audience='$role' ORDER BY created_at DESC";
        }
        
        $result = $conn->query($sql);

        if($result->num_rows > 0){
            while($row = $result->fetch_assoc()){
        ?>
        <div class="col-md-12 mb-3">
            <div class="card shadow-sm border-start border-4 border-warning">
                <div class="card-body">
                    
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="card-title text-dark fw-bold mb-0"><?php echo $row['title']; ?></h5>
                            <small class="text-muted"><i class="far fa-clock"></i> <?php echo date("d M Y, h:i A", strtotime($row['created_at'])); ?></small>
                        </div>
                        
                        <?php if($_SESSION['role'] == 'admin') { ?>
                            <a href="notice_board.php?delete_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this notice?');">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        <?php } ?>
                    </div>

                    <p class="card-text mt-3"><?php echo nl2br($row['message']); ?></p>
                    
                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="badge bg-info text-dark">To: <?php echo ucfirst($row['audience']); ?></span>
                        <small class="text-primary fw-bold">
                            <i class="fas fa-user-check"></i> Posted By: <?php echo $row['posted_by']; ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
        <?php 
            }
        } else {
            echo "<div class='alert alert-secondary text-center'>No notices found.</div>";
        }
        ?>
    </div>
</div>

</body>
</html>
<?php 
include 'db.php'; 
session_start();

// Security: require login
if(!isset($_SESSION['user_id'])){ 
    header("Location: index.php"); 
    exit(); 
}
?>
<!DOCTYPE html>
<html>
<head><title>Assignments & Notes</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="p-4 bg-light">
<div class="container">
    
    <?php if($_SESSION['role'] == 'teacher') { ?>
    <div class="card p-3 mb-4 shadow">
        <h4>📤 Upload Assignment / Notes</h4>
        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-3"><input type="text" name="title" class="form-control" placeholder="Title" required></div>
                <div class="col-md-3">
                    <select name="type" class="form-select">
                        <option value="assignment">Assignment</option>
                        <option value="notes">Notes/PDF</option>
                        <option value="lab_manual">Lab Manual</option>
                    </select>
                </div>
                <div class="col-md-3"><input type="file" name="file" class="form-control" required></div>
                <div class="col-md-3"><button type="submit" name="upload" class="btn btn-success w-100">Upload</button></div>
            </div>
        </form>
        <?php
        // Handle file upload
        if(isset($_POST['upload'])){
            $title = $_POST['title'];
            $type = $_POST['type'];

            $target_dir = 'uploads/';
            if(!is_dir($target_dir)) mkdir($target_dir);
            $target_file = $target_dir . basename($_FILES['file']['name']);

            if(move_uploaded_file($_FILES['file']['tmp_name'], $target_file)){
                $conn->query("INSERT INTO materials (title, type, file_path, course, semester) VALUES ('$title', '$type', '$target_file', 'BCA', 'Sem-1')");
                echo "<div class='alert alert-success mt-2'>File Uploaded Successfully!</div>";
            } else {
                echo "<div class='alert alert-danger mt-2'>Upload Failed.</div>";
            }
        }
        ?>
    </div>
    <?php } ?>

    <h3>📚 Study Materials & Assignments</h3>
    <table class="table table-hover bg-white shadow-sm">
        <thead><tr><th>Title</th><th>Type</th><th>Download</th></tr></thead>
        <tbody>
            <?php
            $sql = "SELECT * FROM materials ORDER BY uploaded_at DESC";
            $res = $conn->query($sql);
            while($row = $res->fetch_assoc()){
                $icon = ($row['type']=='assignment') ? '📝' : '📕';
                echo "<tr>
                    <td>$icon {$row['title']}</td>
                    <td><span class='badge bg-info'>{$row['type']}</span></td>
                    <td><a href='{$row['file_path']}' class='btn btn-sm btn-outline-primary' download>Download</a></td>
                </tr>";
            }
            ?>
        </tbody>
    </table>
    <a href="index.php" class="btn btn-secondary mt-3">Back</a>
</div>
</body>
</html>
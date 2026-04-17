<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LMS | Central Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Import Font */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');

        body { 
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); 
            font-family: 'Poppins', sans-serif; 
            min-height: 100vh;
            margin: 0;
        }

        /* Hero Section with Glass effect */
        .hero-section { 
            background: #4e73df; 
            background: linear-gradient(45deg, #4e73df, #224abe);
            color: white; 
            padding: 80px 0 120px; 
            border-radius: 0 0 50% 50% / 40px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .hero-section h1 { font-weight: 700; letter-spacing: 1px; }

        /* Floating Animation */
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }

        .role-card {
            border: none; 
            border-radius: 20px; 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.05); 
            cursor: pointer;
            overflow: hidden;
            animation: float 4s ease-in-out infinite;
        }

        /* Delay for each card animation */
        .col-md-3:nth-child(2) .role-card { animation-delay: 0.5s; }
        .col-md-3:nth-child(3) .role-card { animation-delay: 1s; }

        .role-card:hover { 
            transform: translateY(-15px) scale(1.03); 
            box-shadow: 0 20px 40px rgba(0,0,0,0.15); 
            background: #ffffff;
        }

        .icon-box { 
            font-size: 60px; 
            margin-bottom: 20px; 
            transition: 0.3s;
        }

        .role-card:hover .icon-box {
            transform: scale(1.1) rotate(5deg);
        }

        .btn {
            border-radius: 30px;
            padding: 10px 20px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 1px;
            transition: 0.3s;
        }

        .role-card h4 { font-weight: 700; color: #333; }
        
        /* Custom Button Hover Effects */
        .btn-danger:hover { background: #c82333; box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4); }
        .btn-warning:hover { background: #e0a800; box-shadow: 0 5px 15px rgba(255, 193, 7, 0.4); }
        .btn-primary:hover { background: #0069d9; box-shadow: 0 5px 15px rgba(13, 110, 253, 0.4); }

    </style>
</head>
<body>

<div class="hero-section text-center">
    <div class="container">
        <h1 class="display-4"><i class="fas fa-university me-3"></i>College Learning Management System</h1>
        <p class="lead opacity-75">Welcome back! Please select your gateway to continue.</p>
    </div>
</div>

<div class="container" style="margin-top: -70px; margin-bottom: 50px;">
    <div class="row g-4 justify-content-center">
        
        <div class="col-md-3">
            <div class="card role-card text-center p-4" onclick="location.href='login.php?type=admin'">
                <div class="icon-box text-danger">
                    <i class="fas fa-user-shield"></i>
                </div>
                <h4>Administrator</h4>
                <p class="text-muted small">System monitoring, user management & logs.</p>
                <button class="btn btn-danger w-100 mt-2">Enter Portal</button>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card role-card text-center p-4" onclick="location.href='login.php?type=teacher'">
                <div class="icon-box text-warning">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <h4>Faculty Member</h4>
                <p class="text-muted small">Manage curriculum, quizzes & student grades.</p>
                <button class="btn btn-warning w-100 mt-2">Enter Portal</button>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card role-card text-center p-4" onclick="location.href='login.php?type=student'">
                <div class="icon-box text-primary">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <h4>Student</h4>
                <p class="text-muted small">Access lectures, check routine & take quizzes.</p>
                <button class="btn btn-primary w-100 mt-2">Enter Portal</button>
            </div>
        </div>

    </div>

    <div class="text-center mt-5">
        <p class="text-muted small">&copy; 2026 Smart College LMS. All Rights Reserved.</p>
    </div>
</div>

</body>
</html>
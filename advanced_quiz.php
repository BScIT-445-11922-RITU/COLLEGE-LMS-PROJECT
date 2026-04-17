<?php
// Advanced Quiz System - College LMS
include 'db.php';
date_default_timezone_set('Asia/Kolkata');
session_start();

if(!isset($_SESSION['user_id'])) { 
    header("Location: index.php"); 
    exit(); 
}

$role = $_SESSION['role'];
$user_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Quiz System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .fade-in { animation: fadeIn 0.4s ease-in-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen font-sans text-gray-800">

<nav class="bg-gray-900 text-white p-4 shadow-lg sticky top-0 z-50">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center" style="gap: 12px;">
            <div style="width:40px; height:40px; background:#4f46e5; border-radius:8px; display:flex; align-items:center; justify-content:center; color:white; font-weight:bold; font-size:20px; box-shadow:0 4px 6px rgba(0,0,0,0.1);">
                <i class="fas fa-brain"></i>
            </div>
            <span style="font-weight:bold; font-size:20px;">LMS Quiz</span>
        </div>
        <div class="d-flex align-items-center" style="gap: 16px;">
            <a href="<?php echo $role; ?>_dashboard.php" class="btn btn-sm btn-outline-light">
                <i class="fas fa-arrow-left me-1"></i> Dashboard
            </a>
        </div>
    </div>
</nav>

<div class="container-fluid p-6" style="max-width:1200px; margin:0 auto;">

    <?php if($role == 'teacher' || $role == 'admin'): ?>
    <div id="teacherPanel">
        <div class="mb-6" style="display:flex; justify-content:space-between; align-items:center; gap:20px;">
            <div>
                <h2 style="font-size:28px; font-weight:bold; margin:0;">Manage Quizzes</h2>
                <p style="color:#999; font-size:14px; margin-top:5px; margin-bottom:0;">Create, edit, and track student assessments.</p>
            </div>
            <button onclick="openCreateModal()" style="background:#4f46e5; color:white; padding:12px 24px; border:none; border-radius:8px; cursor:pointer; display:flex; gap:8px; align-items:center; box-shadow:0 4px 12px rgba(79,70,229,0.3);">
                <i class="fas fa-plus-circle"></i> Create New Quiz
            </button>
        </div>

        <div id="quizList" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(300px, 1fr)); gap:24px;">
            <div style="grid-column:1/-1; text-align:center; padding:60px 20px;">
                <div style="margin:0 auto; width:40px; height:40px; border:4px solid transparent; border-top:4px solid #4f46e5; border-radius:50%; animation:spin 1s linear infinite;"></div>
                <p style="color:#999; margin-top:16px;">Loading your quizzes...</p>
            </div>
        </div>
    </div>

    <!-- Create/Edit Modal -->
    <div id="createModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:50; align-items:center; justify-content:center; backdrop-filter:blur(4px); overflow-y:auto;">
        <div style="background:white; border-radius:16px; box-shadow:0 20px 60px rgba(0,0,0,0.3); width:min(90vw, 800px); margin:20px auto;">
            <div style="padding:20px; border-bottom:1px solid #e5e7eb; display:flex; justify-content:space-between; align-items:center; background:#f9fafb;">
                <h3 id="modalTitle" style="font-size:18px; font-weight:bold; margin:0;">Create Assessment</h3>
                <button onclick="toggleModal(false)" style="background:none; border:none; font-size:28px; color:#999; cursor:pointer;">&times;</button>
            </div>
            
            <div style="padding:24px; max-height:calc(90vh - 120px); overflow-y:auto;">
                <input type="hidden" id="editQuizId">
                
                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:12px; font-weight:bold; color:#666; margin-bottom:6px; text-transform:uppercase;">Quiz Title</label>
                    <input id="qTitle" type="text" class="form-control" placeholder="E.g. Java Final Exam" style="font-weight:500;">
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px;">
                    <div>
                        <label style="display:block; font-size:12px; font-weight:bold; color:#666; margin-bottom:6px; text-transform:uppercase;">Access Code</label>
                        <input id="qCode" type="text" class="form-control" placeholder="E.G. JAVA2025" style="text-transform:uppercase; font-family:monospace; font-weight:bold;">
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:bold; color:#666; margin-bottom:6px; text-transform:uppercase;">Time (Minutes)</label>
                        <input id="qTime" type="number" class="form-control" value="30" placeholder="30">
                    </div>
                </div>

                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:12px; font-weight:bold; color:#666; margin-bottom:6px; text-transform:uppercase;">Number of Attempts</label>
                    <select id="qAttempts" class="form-select">
                        <option value="0">Unlimited</option>
                        <option value="1">Single (1)</option>
                    </select>
                </div>

                <hr style="margin:30px 0;">

                <div style="margin-bottom:20px;">
                    <h5 style="font-weight:bold; margin-bottom:16px;">Questions</h5>
                    <div id="questionsContainer"></div>
                    <button type="button" onclick="addQuestionField()" class="btn btn-outline-primary btn-sm" style="margin-top:12px;">
                        <i class="fas fa-plus-circle me-1"></i> Add Another Question
                    </button>
                </div>
            </div>

            <div style="padding:16px; border-top:1px solid #e5e7eb; background:#f9fafb; display:flex; justify-content:flex-end; gap:12px;">
                <button onclick="toggleModal(false)" class="btn btn-secondary">Cancel</button>
                <button onclick="saveQuiz()" class="btn btn-primary" style="background:#4f46e5; font-weight:bold;">Save & Publish</button>
            </div>
        </div>
    </div>

    <!-- Results Modal -->
    <div id="resultModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:50; align-items:center; justify-content:center;">
        <div style="background:white; border-radius:16px; width:min(90vw, 900px); max-height:80vh; display:flex; flex-direction:column; box-shadow:0 20px 60px rgba(0,0,0,0.3);">
            <div style="padding:16px 20px; background:#4f46e5; color:white; border-radius:16px 16px 0 0; display:flex; justify-content:space-between; align-items:center;">
                <h5 style="margin:0; font-weight:bold;">Student Performance Report</h5>
                <button onclick="document.getElementById('resultModal').style.display='none'" style="background:none; border:none; color:white; font-size:24px; cursor:pointer;">&times;</button>
            </div>
            <div style="overflow-y:auto; flex:1; padding:0;">
                <table class="table table-hover" style="margin:0;">
                    <thead style="background:#f3f4f6;">
                        <tr>
                            <th>Student Name</th>
                            <th>Score</th>
                            <th>Percentage</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="resultBody"></tbody>
                </table>
            </div>
        </div>
    </div>

    <?php endif; ?>

    <?php if($role == 'student'): ?>
    <div id="studentPanel">
        <div style="display:flex; justify-content:center; margin-bottom:32px;">
            <div style="background:white; padding:4px; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,0.1); border:1px solid #e5e7eb; display:inline-flex;">
                <button onclick="switchTab('join')" id="tabJoin" style="padding:10px 32px; border-radius:8px; font-weight:bold; font-size:14px; border:none; cursor:pointer; background:#4f46e5; color:white;">
                    <i class="fas fa-play-circle me-1"></i> Join Quiz
                </button>
                <button onclick="switchTab('history')" id="tabHistory" style="padding:10px 32px; border-radius:8px; font-weight:bold; font-size:14px; border:none; cursor:pointer; background:transparent; color:#999;">
                    <i class="fas fa-history me-1"></i> My History
                </button>
            </div>
        </div>

        <!-- Join Screen -->
        <div id="joinScreen" style="max-width:400px; margin:0 auto; background:white; padding:40px 32px; border-radius:16px; box-shadow:0 4px 12px rgba(0,0,0,0.1); text-align:center;">
            <div style="font-size:40px; color:#4f46e5; margin-bottom:24px;">
                <i class="fas fa-rocket"></i>
            </div>
            <h2 style="font-size:22px; font-weight:bold; margin-bottom:8px;">Enter Exam Hall</h2>
            <p style="color:#999; font-size:14px; margin-bottom:32px;">Select your instructor and enter the secure code.</p>
            
            <div style="text-align:left;">
                <label style="display:block; font-size:12px; font-weight:bold; color:#666; margin-bottom:6px; text-transform:uppercase;">Instructor</label>
                <select id="teacherSelect" class="form-select mb-3"></select>

                <label style="display:block; font-size:12px; font-weight:bold; color:#666; margin-bottom:6px; text-transform:uppercase;">Access Code</label>
                <input id="joinCode" type="text" class="form-control text-center mb-3" placeholder="CODE" style="text-transform:uppercase; font-family:monospace; font-weight:bold; font-size:18px; letter-spacing:2px;">

                <button onclick="joinQuiz()" style="width:100%; background:#4f46e5; color:white; border:none; padding:16px; border-radius:8px; font-weight:bold; cursor:pointer; font-size:16px;">
                    Start Quiz <i class="fas fa-arrow-right ms-1"></i>
                </button>
            </div>
        </div>

        <!-- History Screen -->
        <div id="historyScreen" style="display:none; background:white; border-radius:16px; box-shadow:0 4px 12px rgba(0,0,0,0.1); overflow:hidden;">
            <div style="padding:20px; border-bottom:1px solid #e5e7eb; background:#f9fafb;">
                <h3 style="font-weight:bold; margin:0;">My Quiz Attempts</h3>
            </div>
            <table class="table table-hover" style="margin:0;">
                <thead style="background:#f9fafb;">
                    <tr>
                        <th>Quiz Title</th>
                        <th>Score</th>
                        <th>Percentage</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="historyBody"></tbody>
            </table>
        </div>
    </div>

    <!-- EXAM SCREEN (OUTSIDE studentPanel) -->
    <div id="examScreen" style="display:none; max-width:1000px; margin:0 auto;">
        <div style="background:white; border-radius:16px; box-shadow:0 8px 20px rgba(0,0,0,0.15); overflow:hidden;">
            <div style="background:#1f2937; color:white; padding:16px 24px; display:flex; justify-content:space-between; align-items:center; position:sticky; top:0;">
                <div>
                    <h4 id="examTitle" style="margin:0; font-weight:bold;">Quiz Title</h4>
                    <p style="font-size:12px; color:#aaa; margin:4px 0 0 0;">Do not refresh or switch tabs.</p>
                </div>
                <div style="background:#dc2626; padding:8px 16px; border-radius:8px; display:flex; align-items:center; gap:8px; font-weight:bold;">
                    <i class="fas fa-clock"></i> <span id="timer">00:00</span>
                </div>
            </div>
            <div id="questionsList" style="padding:32px; min-height:300px; background:#f9fafb;"></div>
            <div style="padding:20px 32px; border-top:1px solid #e5e7eb; background:white; text-align:right;">
                <button onclick="submitExam()" style="background:#16a34a; color:white; border:none; padding:12px 32px; border-radius:8px; font-weight:bold; cursor:pointer; font-size:16px;">
                    <i class="fas fa-check-circle me-1"></i> Submit Exam
                </button>
            </div>
        </div>
    </div>

    <?php endif; ?>

</div>

<!-- Exam Screen (Removed from here - moved outside studentPanel) -->

<!-- Result Details Modal -->
<div id="resultDetailsModal" class="modal fade" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-chart-bar me-2"></i>Quiz Result Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
                <div id="resultDetailsContent">
                    <p class="text-center text-muted">Loading...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const ROLE = '<?php echo $role; ?>';
let activeQuiz = null, timerInt;

window.onload = function() {
    console.log('PAGE LOAD, ROLE =', ROLE);
    if(ROLE === 'student') { 
        loadTeachers(); 
        loadHistory(); 
    } else {
        loadQuizzes(); 
    }
};

async function api(act, data) {
    if(!data) data = {};
    try {
        console.log('API Call:', act, data);
        const res = await fetch('quiz_api.php?action=' + act, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        });
        const text = await res.text();
        console.log('API Response (' + act + '):', text);
        try {
            const json = JSON.parse(text);
            return json;
        } catch(e) {
            console.error('JSON Parse Error:', text);
            return {status: false, message: 'Invalid response from server'};
        }
    } catch(e) { 
        console.error('API Network Error:', e);
        return {status: false, message: e.message}; 
    }
}

// ===== TEACHER FUNCTIONS =====
async function loadQuizzes() {
    const list = document.getElementById('quizList');

    try {
        const res = await api('get_quizzes', {});
        console.log('loadQuizzes api response:', res);

        if (!res || !res.status) {
            list.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:40px;"><p style="color:#dc2626;">Error loading quizzes: ' + (res && res.message ? res.message : 'Unknown') + '</p></div>';
            return;
        }

        if (!res.data || res.data.length === 0) {
            list.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:40px;"><p style="color:#999;">No quizzes yet</p></div>';
            return;
        }

        let html = '';
        res.data.forEach(function(q) {
            const statusLabel = q.is_active == 1 ? 'Active' : 'Closed';
            const statusColor = q.is_active == 1 ? '#dcfce7' : '#fee2e2';
            const statusTextColor = q.is_active == 1 ? '#16a34a' : '#dc2626';
            const buttonText = q.is_active == 1 ? 'Close' : 'Open';
            const buttonClass = q.is_active == 1 ? 'btn-danger' : 'btn-success';

            const attemptLabel = q.single_attempt == 1 ? 'Single Attempt' : 'Unlimited Attempts';
            const attemptColor = q.single_attempt == 1 ? '#fef2f2' : '#ecfdf5';
            const attemptTextColor = q.single_attempt == 1 ? '#dc2626' : '#16a34a';

            html += '<div style="background:white; padding:24px; border-radius:12px; box-shadow:0 1px 3px rgba(0,0,0,0.1); border:1px solid #e5e7eb;">' +
                '<div style="display:flex; justify-content:space-between; align-items:start; margin-bottom:12px;">' +
                '<h5 style="margin:0; font-weight:bold;">' + q.title + '</h5>' +
                '<div style="text-align:right;">' +
                '<span style="padding:4px 8px; border-radius:4px; font-size:12px; font-weight:bold; background:' + statusColor + '; color:' + statusTextColor + ';">' + statusLabel + '</span>' +
                '<div style="margin-top:4px; padding:3px 7px; border-radius:4px; font-size:12px; font-weight:bold; background:' + attemptColor + '; color:' + attemptTextColor + ';">' + attemptLabel + '</div>' +
                '</div>' +
                '</div>' +
                '<p style="font-size:12px; color:#666; margin:0 0 12px 0;">Code: <code style="background:#f3f4f6; padding:2px 6px; border-radius:3px;">' + q.access_code + '</code></p>' +
                '<div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:8px;">' +
                '<button onclick="viewResults(' + q.id + ')" class="btn btn-sm btn-primary" style="background:#4f46e5;">Results</button>' +
                '<button onclick="toggleStatus(' + q.id + ', ' + q.is_active + ')" class="btn btn-sm ' + buttonClass + '">' + buttonText + '</button>' +
                '<button onclick="editQuiz(' + q.id + ')" class="btn btn-sm btn-warning">Edit</button>' +
                '<button onclick="deleteQuiz(' + q.id + ')" class="btn btn-sm btn-danger">Delete</button>' +
                '</div>' +
                '</div>';
        });

        list.innerHTML = html;
    } catch (err) {
        console.error('loadQuizzes Error:', err);
        list.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:40px;"><p style="color:#dc2626;">Error loading quizzes: ' + err.message + '</p></div>';
    }
}

function openCreateModal() {
    document.getElementById('editQuizId').value = '';
    document.getElementById('qTitle').value = '';
    document.getElementById('qCode').value = '';
    document.getElementById('qTime').value = '30';
    document.getElementById('qAttempts').value = '0';
    document.getElementById('questionsContainer').innerHTML = '';
    addQuestionField();
    toggleModal(true);
}

async function editQuiz(qid) {
    const res = await api('get_quiz_details', {quiz_id: qid});
    if(res.status) {
        const q = res.data;
        document.getElementById('editQuizId').value = q.id;
        document.getElementById('qTitle').value = q.title;
        document.getElementById('qCode').value = q.access_code;
        document.getElementById('qTime').value = q.time_limit;
        document.getElementById('qAttempts').value = q.single_attempt;
        document.getElementById('questionsContainer').innerHTML = '';
        if(q.questions && q.questions.length > 0) {
            q.questions.forEach(function(qs) {
                addQuestionField(qs.question, qs.opt1, qs.opt2, qs.opt3, qs.opt4, qs.correct_opt);
            });
        } else {
            addQuestionField();
        }
        toggleModal(true);
    }
}

function addQuestionField(qText, o1, o2, o3, o4, corr) {
    if(!qText) qText = '';
    if(!o1) o1 = '';
    if(!o2) o2 = '';
    if(!o3) o3 = '';
    if(!o4) o4 = '';
    if(!corr) corr = 'opt1';
    
    const div = document.createElement('div');
    div.className = 'card mb-3 p-3';
    div.innerHTML = '<div class="mb-2">' +
        '<input type="text" class="form-control q-text" value="' + qText.replace(/"/g, '&quot;') + '" placeholder="Question">' +
        '</div>' +
        '<div class="row g-2">' +
        '<div class="col-6"><input type="text" class="form-control form-control-sm q-o1" value="' + o1.replace(/"/g, '&quot;') + '" placeholder="Option A"></div>' +
        '<div class="col-6"><input type="text" class="form-control form-control-sm q-o2" value="' + o2.replace(/"/g, '&quot;') + '" placeholder="Option B"></div>' +
        '<div class="col-6"><input type="text" class="form-control form-control-sm q-o3" value="' + o3.replace(/"/g, '&quot;') + '" placeholder="Option C"></div>' +
        '<div class="col-6"><input type="text" class="form-control form-control-sm q-o4" value="' + o4.replace(/"/g, '&quot;') + '" placeholder="Option D"></div>' +
        '<div class="col-12">' +
        '<select class="form-select form-select-sm q-correct">' +
        '<option value="opt1" ' + (corr == 'opt1' ? 'selected' : '') + '>A - Correct</option>' +
        '<option value="opt2" ' + (corr == 'opt2' ? 'selected' : '') + '>B - Correct</option>' +
        '<option value="opt3" ' + (corr == 'opt3' ? 'selected' : '') + '>C - Correct</option>' +
        '<option value="opt4" ' + (corr == 'opt4' ? 'selected' : '') + '>D - Correct</option>' +
        '</select>' +
        '</div>' +
        '</div>' +
        '<button type="button" onclick="this.parentElement.remove()" class="btn btn-sm btn-outline-danger mt-2">Remove</button>';
    document.getElementById('questionsContainer').appendChild(div);
}

async function saveQuiz() {
    const questions = [];
    const containers = document.querySelectorAll('#questionsContainer > div');
    containers.forEach(function(b) {
        const text = b.querySelector('.q-text').value;
        if(text) {
            questions.push({
                text: text,
                o1: b.querySelector('.q-o1').value,
                o2: b.querySelector('.q-o2').value,
                o3: b.querySelector('.q-o3').value,
                o4: b.querySelector('.q-o4').value,
                correct: b.querySelector('.q-correct').value
            });
        }
    });
    
    const d = {
        title: document.getElementById('qTitle').value,
        code: document.getElementById('qCode').value.toUpperCase(),
        time: document.getElementById('qTime').value,
        single_attempt: document.getElementById('qAttempts').value,
        questions: questions
    };
    const editId = document.getElementById('editQuizId').value;
    if(editId) d.quiz_id = parseInt(editId);
    
    if(!d.title || !d.code || questions.length === 0) {
        alert('Please fill all fields');
        return;
    }
    
    const res = await api(editId ? 'update_quiz' : 'create_quiz', d);
    if(res.status) { 
        alert(res.message); 
        location.reload(); 
    } else { 
        alert('Error: ' + res.message); 
    }
}

async function viewResults(qid) {
    const res = await api('view_results', {quiz_id: qid});
    const tbody = document.getElementById('resultBody');
    if(!res.data || res.data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center p-3">No attempts</td></tr>';
    } else {
        let html = '';
        res.data.forEach(function(r) {
            const percentage = Math.round(r.percentage);
            const badgeClass = percentage >= 40 ? 'bg-success' : 'bg-danger';
            html += '<tr>' +
                '<td>' + r.name + '</td>' +
                '<td class="fw-bold">' + r.score + '/' + r.total_questions + '</td>' +
                '<td><span class="badge ' + badgeClass + '">' + percentage + '%</span></td>' +
                '<td class="small">' + r.date + '</td>' +
                '<td><button class="btn btn-sm btn-info" onclick="viewResultDetails(' + r.id + ')">Details</button></td>' +
                '</tr>';
        });
        tbody.innerHTML = html;
    }
    document.getElementById('resultModal').style.display = 'flex';
}

function toggleModal(s) { 
    document.getElementById('createModal').style.display = s ? 'flex' : 'none'; 
}

async function toggleStatus(qid, s) { 
    if(confirm('Change quiz status?')) { 
        const newStatus = s == 1 ? 0 : 1;
        await api('toggle_status', {quiz_id: qid, status: newStatus}); 
        loadQuizzes(); 
    } 
}

async function deleteQuiz(qid) { 
    if(confirm('Delete this quiz?')) { 
        await api('delete_quiz', {quiz_id: qid}); 
        loadQuizzes(); 
    } 
}

// ===== STUDENT FUNCTIONS =====
function switchTab(t) {
    const joinEl = document.getElementById('joinScreen');
    const histEl = document.getElementById('historyScreen');
    const tabJ = document.getElementById('tabJoin');
    const tabH = document.getElementById('tabHistory');
    
    joinEl.style.display = t === 'join' ? 'block' : 'none';
    histEl.style.display = t === 'history' ? 'block' : 'none';
    tabJ.style.background = t === 'join' ? '#4f46e5' : 'transparent';
    tabJ.style.color = t === 'join' ? 'white' : '#999';
    tabH.style.background = t === 'history' ? '#4f46e5' : 'transparent';
    tabH.style.color = t === 'history' ? 'white' : '#999';
}

async function loadTeachers() {
    try {
        const res = await api('get_teachers', {});
        const sel = document.getElementById('teacherSelect');
        let html = '<option>Select Teacher</option>';
        
        if (!res) {
            console.error('No response from API');
            sel.innerHTML = '<option>Error loading teachers</option>';
            return;
        }
        
        if (!res.status) {
            console.error('API Error:', res.message);
            sel.innerHTML = '<option>Error: ' + res.message + '</option>';
            return;
        }
        
        if(res.data && res.data.length > 0) {
            res.data.forEach(function(t) {
                html += '<option value="' + t.id + '">' + t.name + '</option>';
            });
        } else {
            html = '<option>No teachers available</option>';
        }
        sel.innerHTML = html;
    } catch(err) {
        console.error('loadTeachers Error:', err);
        document.getElementById('teacherSelect').innerHTML = '<option>Error loading teachers</option>';
    }
}

async function loadHistory() {
    try {
        const res = await api('my_history', {});
        const tbody = document.getElementById('historyBody');
        
        if (!res.status) {
            console.error('History API Error:', res.message);
            tbody.innerHTML = '<tr><td colspan="5" class="text-center p-3 text-danger">Error loading history: ' + res.message + '</td></tr>';
            return;
        }
        
        if(!res.data || res.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center p-3">No attempts yet</td></tr>';
            return;
        }
        
        let html = '';
        res.data.forEach(function(h) {
            const percentage = Math.round(h.percentage);
            const badgeClass = percentage >= 40 ? 'bg-success' : 'bg-danger';
            const date = new Date(h.date).toLocaleDateString();
            html += '<tr>' +
                '<td>' + (h.title || 'Quiz') + '</td>' +
                '<td class="fw-bold">' + h.score + '/' + h.total_questions + '</td>' +
                '<td><span class="badge ' + badgeClass + '">' + percentage + '%</span></td>' +
                '<td class="small">' + date + '</td>' +
                '<td><button class="btn btn-sm btn-info" onclick="viewResultDetails(' + h.id + ')">Details</button></td>' +
                '</tr>';
        });
        tbody.innerHTML = html;
    } catch(err) {
        console.error('loadHistory Error:', err);
        document.getElementById('historyBody').innerHTML = '<tr><td colspan="5" class="text-center p-3 text-danger">Error: ' + err.message + '</td></tr>';
    }
}

async function viewResultDetails(resultId) {
    const res = await api('get_result_details', {result_id: resultId});
    if(res.status) {
        const r = res.data;
        const d = r.detailed_results || [];
        const percentage = Math.round(r.percentage);
        
        let html = '<div class="card mb-3 border-0" style="background:#f0f4ff;">' +
            '<div class="card-body">' +
            '<h6 class="card-title mb-3">' + r.title + '</h6>' +
            '<div class="row text-center">' +
            '<div class="col-6"><p class="small mb-1">Score</p><p class="h5 text-primary mb-0">' + r.score + '/' + r.total_questions + '</p></div>' +
            '<div class="col-6"><p class="small mb-1">Percentage</p><p class="h5 ' + (percentage >= 40 ? 'text-success' : 'text-danger') + ' mb-0">' + percentage + '%</p></div>' +
            '</div>' +
            '</div>' +
            '</div>';
        
        d.forEach(function(q, i) {
            const isAnswerCorrect = (q.student_answer === q.correct_answer) && q.student_answer !== null;
            const cardBorderClass = isAnswerCorrect ? 'border-success' : 'border-danger';
            const badgeClass = isAnswerCorrect ? 'bg-success' : 'bg-danger';
            const badgeText = isAnswerCorrect ? '✓ Correct' : '✗ Wrong';
            
            html += '<div class="card mb-3 ' + cardBorderClass + '">' +
                '<div class="card-body">' +
                '<div class="d-flex justify-content-between mb-3">' +
                '<h6 class="card-title">' + (i+1) + '. ' + q.question_text + '</h6>' +
                '<span class="badge ' + badgeClass + '">' + badgeText + '</span>' +
                '</div>' +
                '<div class="list-group">';
            
            const options = [
                {key: 'opt1', text: q.options.opt1},
                {key: 'opt2', text: q.options.opt2},
                {key: 'opt3', text: q.options.opt3},
                {key: 'opt4', text: q.options.opt4}
            ];
            
            options.forEach(function(opt) {
                const isCorrectOption = opt.key === q.correct_answer;
                const isChosenOption = opt.key === q.student_answer;
                const label = opt.key.slice(-1).toUpperCase();
                let badge = '';
                let bgColor = '#fff';
                let stateClass = 'text-dark';
                
                if(isCorrectOption) {
                    badge = '<span class="badge bg-success ms-2">Correct</span>';
                    bgColor = '#ecfdf5';
                    stateClass = 'text-success fw-bold';
                } else if(isChosenOption && !isAnswerCorrect) {
                    badge = '<span class="badge bg-danger ms-2">Wrong</span>';
                    bgColor = '#fef3f2';
                    stateClass = 'text-danger fw-bold';
                }
                
                html += '<div class="list-group-item d-flex justify-content-between align-items-center ' + stateClass + '" style="background:' + bgColor + ';">' +
                    '<span><strong>' + label + '</strong> - ' + opt.text + '</span>' +
                    badge +
                    '</div>';
            });
            
            html += '</div></div></div>';
        });
        
        document.getElementById('resultDetailsContent').innerHTML = html;
        new bootstrap.Modal(document.getElementById('resultDetailsModal')).show();
    } else {
        alert('Error: ' + res.message);
    }
}

async function joinQuiz() {
    const tid = document.getElementById('teacherSelect').value;
    const code = document.getElementById('joinCode').value.toUpperCase();
    
    if(!tid || !code) {
        alert('Select teacher and enter code');
        return;
    }
    
    try {
        const res = await api('join_quiz', {teacher_id: tid, code: code});
        
        if(!res.status) {
            alert(res.message || 'Failed to join quiz');
            return;
        }
        
        activeQuiz = res.data;
        
        if(!activeQuiz || !activeQuiz.questions) {
            alert('Invalid quiz data');
            return;
        }
        
        document.getElementById('studentPanel').style.display = 'none';
        document.getElementById('examScreen').style.display = 'block';
        document.getElementById('examTitle').innerText = activeQuiz.title;
        
        const questionsList = document.getElementById('questionsList');
        let questionsHtml = '';
        activeQuiz.questions.forEach(function(q, i) {
            questionsHtml += '<div class="card mb-3"><div class="card-body">' +
                '<h6 style="margin-bottom:16px;"><span class="badge bg-primary me-2">' + (i+1) + '</span> ' + q.question + '</h6>';
            
            ['opt1','opt2','opt3','opt4'].forEach(function(o) {
                questionsHtml += '<div class="form-check mt-2">' +
                    '<input type="radio" class="form-check-input" name="q_' + q.id + '" value="' + o + '" id="q' + q.id + o + '">' +
                    '<label class="form-check-label" for="q' + q.id + o + '">' + q[o] + '</label>' +
                    '</div>';
            });
            
            questionsHtml += '</div></div>';
        });
        questionsList.innerHTML = questionsHtml;
        startTimer(activeQuiz.time_limit * 60);
        
    } catch(err) {
        console.error('Join Quiz Error:', err);
        alert('Error: ' + err.message);
    }
}

function startTimer(duration) {
    let t = duration;
    const el = document.getElementById('timer');
    timerInt = setInterval(function() {
        const m = Math.floor(t/60);
        const s = t % 60;
        el.innerText = m + ':' + (s < 10 ? '0' + s : s);
        if(--t < 0) submitExam();
    }, 1000);
}

async function submitExam() {
    clearInterval(timerInt);
    let score = 0;
    let answers = {};
    activeQuiz.questions.forEach(function(q) {
        const sel = document.querySelector('input[name="q_' + q.id + '"]:checked');
        if(sel && sel.value === q.correct_opt) score++;
        answers[q.id] = sel ? sel.value : null;
    });
    
    const res = await api('submit_result', {quiz_id: activeQuiz.id, score: score, total: activeQuiz.questions.length, answers: answers});
    if(res.status) {
        document.getElementById('questionsList').innerHTML = '<div style="text-align:center; padding:60px 20px;">' +
            '<i class="fas fa-check-circle" style="font-size:48px; color:#16a34a; margin-bottom:16px;"></i>' +
            '<h3>Submitted!</h3>' +
            '<p style="color:#666; font-size:16px; margin:16px 0;">Your score: <strong style="color:#4f46e5;">' + score + '/' + activeQuiz.questions.length + '</strong></p>' +
            '<button onclick="location.reload()" class="btn btn-primary mt-3">Back to Home</button>' +
            '</div>';
    } else {
        alert('Error: ' + res.message);
    }
}
</script>
</body>
</html>
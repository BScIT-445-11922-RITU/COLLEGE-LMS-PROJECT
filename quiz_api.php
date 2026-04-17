<?php
ob_start();

error_reporting(0);
ini_set('display_errors', 0);

include 'db.php';
session_start();

date_default_timezone_set('Asia/Kolkata'); // Ensure local India time (adjust as needed)

ob_clean(); 

header('Content-Type: application/json');

// Helper Function
function sendResponse($status, $msg, $data = []) {
    // Response bhejne se pehle buffer clear karein
    ob_clean(); 
    echo json_encode(['status' => $status, 'message' => $msg, 'data' => $data]);
    exit;
}

// ---------------------------------------------------
// LOGIC STARTS
// ---------------------------------------------------

if (!isset($_SESSION['user_id'])) {
    sendResponse(false, 'Not logged in');
}

$uid = $_SESSION['user_id'];
$role = $_SESSION['role'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Read Input
$inputJSON = file_get_contents("php://input");
$data = json_decode($inputJSON, true);

// ==========================================
// 1. CREATE QUIZ
// ==========================================
if ($action == 'create_quiz') {
    // Check if is_active column exists
    $colCheck = $conn->query("SHOW COLUMNS FROM quizzes LIKE 'is_active'");
    if(!$colCheck || $colCheck->num_rows === 0) {
        $conn->query("ALTER TABLE quizzes ADD COLUMN is_active INT DEFAULT 1");
    }
    
    $title = $conn->real_escape_string($data['title']);
    $code = strtoupper($conn->real_escape_string($data['code']));
    $time = intval($data['time']);
    $single = intval($data['single_attempt']);

    $conn->query("INSERT INTO quizzes (title, access_code, time_limit, single_attempt, created_by, is_active) VALUES ('$title', '$code', '$time', '$single', '$uid', 1)");
    $qid = $conn->insert_id;

    if (!empty($data['questions'])) {
        foreach ($data['questions'] as $q) {
            $text = $conn->real_escape_string($q['text']);
            $o1 = $conn->real_escape_string($q['o1']);
            $o2 = $conn->real_escape_string($q['o2']);
            $o3 = $conn->real_escape_string($q['o3']);
            $o4 = $conn->real_escape_string($q['o4']);
            $correct = $conn->real_escape_string($q['correct']);
            
            $conn->query("INSERT INTO quiz_questions (quiz_id, question, opt1, opt2, opt3, opt4, correct_opt) VALUES ('$qid', '$text', '$o1', '$o2', '$o3', '$o4', '$correct')");
        }
    }
    sendResponse(true, 'Quiz Created');
}

// ==========================================
// 2. GET QUIZZES
// ==========================================
if ($action == 'get_quizzes') {
    // Ensure is_active column exists
    $colCheck = $conn->query("SHOW COLUMNS FROM quizzes LIKE 'is_active'");
    if(!$colCheck || $colCheck->num_rows === 0) {
        $conn->query("ALTER TABLE quizzes ADD COLUMN is_active INT DEFAULT 1");
    }
    // Set any NULL values to 1 (active)
    $conn->query("UPDATE quizzes SET is_active = 1 WHERE is_active IS NULL");
    
    if ($role == 'admin') {
        $sql = "SELECT q.*, u.name as creator FROM quizzes q JOIN users u ON q.created_by = u.id ORDER BY id DESC";
    } else {
        $sql = "SELECT *, 'You' as creator FROM quizzes WHERE created_by = '$uid' ORDER BY id DESC";
    }
    $res = $conn->query($sql);
    $list = [];
    if($res) {
        while ($row = $res->fetch_assoc()) $list[] = $row;
    }
    sendResponse(true, '', $list);
}

// ==========================================
// 3. GET QUIZ DETAILS (For Edit)
// ==========================================
if ($action == 'get_quiz_details') {
    $qid = intval($data['quiz_id']);
    $qRes = $conn->query("SELECT * FROM quizzes WHERE id = $qid");
    $quiz = $qRes->fetch_assoc();

    $qsRes = $conn->query("SELECT * FROM quiz_questions WHERE quiz_id = $qid");
    $questions = [];
    while($row = $qsRes->fetch_assoc()) $questions[] = $row;
    
    $quiz['questions'] = $questions;
    sendResponse(true, 'Fetched', $quiz);
}

// ==========================================
// 4. UPDATE QUIZ
// ==========================================
if ($action == 'update_quiz') {
    $qid = intval($data['quiz_id']);
    $title = $conn->real_escape_string($data['title']);
    $code = strtoupper($conn->real_escape_string($data['code']));
    $time = intval($data['time']);
    $single = intval($data['single_attempt']);

    $conn->query("UPDATE quizzes SET title='$title', access_code='$code', time_limit='$time', single_attempt='$single' WHERE id=$qid");
    $conn->query("DELETE FROM quiz_questions WHERE quiz_id=$qid");

    if (!empty($data['questions'])) {
        foreach ($data['questions'] as $q) {
            $text = $conn->real_escape_string($q['text']);
            $o1 = $conn->real_escape_string($q['o1']);
            $o2 = $conn->real_escape_string($q['o2']);
            $o3 = $conn->real_escape_string($q['o3']);
            $o4 = $conn->real_escape_string($q['o4']);
            $correct = $conn->real_escape_string($q['correct']);
            $conn->query("INSERT INTO quiz_questions (quiz_id, question, opt1, opt2, opt3, opt4, correct_opt) VALUES ('$qid', '$text', '$o1', '$o2', '$o3', '$o4', '$correct')");
        }
    }
    sendResponse(true, 'Quiz Updated');
}

// ==========================================
// 5. TOGGLE STATUS
// ==========================================
if ($action == 'toggle_status') {
    $qid = intval($data['quiz_id']);
    $status = intval($data['status']);
    $conn->query("UPDATE quizzes SET is_active = $status WHERE id = $qid");
    sendResponse(true, 'Status Updated');
}

// ==========================================
// 6. DELETE QUIZ
// ==========================================
if ($action == 'delete_quiz') {
    $qid = intval($data['quiz_id']);
    $conn->query("DELETE FROM quiz_questions WHERE quiz_id = $qid");
    $conn->query("DELETE FROM quiz_results WHERE quiz_id = $qid");
    $conn->query("DELETE FROM quizzes WHERE id = $qid");
    sendResponse(true, 'Quiz Deleted');
}

// ==========================================
// 7. VIEW RESULTS (FIXED QUERY)
// ==========================================
if ($action == 'view_results') {
    $qid = intval($data['quiz_id']);
    
    // Note: Humne u.student_id hata kar u.email kar diya hai
    // Taaki agar student_id column na ho, to bhi error na aaye.
    $sql = "SELECT r.*, 
            IFNULL(u.name, 'Unknown Student') as name, 
            IFNULL(u.email, 'N/A') as roll 
            FROM quiz_results r 
            LEFT JOIN users u ON r.student_id = u.id 
            WHERE r.quiz_id = '$qid' 
            ORDER BY r.score DESC";

    $res = $conn->query($sql);
    
    $list = [];
    if($res) {
        while($row = $res->fetch_assoc()) {
            $list[] = $row;
        }
    }
    // Debugging ke liye count bhi bhej rahe hain
    sendResponse(true, 'Fetched ' . count($list) . ' records', $list);
}

// ==========================================
// 8. GET TEACHERS (STUDENT)
// ==========================================
if ($action == 'get_teachers') {
    $query = "SELECT id, name FROM users WHERE role='teacher' OR role='admin'";
    $res = $conn->query($query);
    
    if (!$res) {
        sendResponse(false, 'Database Error: ' . $conn->error);
    }
    
    $list = [];
    if($res) {
        while ($row = $res->fetch_assoc()) {
            $list[] = $row;
        }
    }
    
    // Send count in message for debugging
    sendResponse(true, 'Found ' . count($list) . ' teachers', $list);
}

// ==========================================
// 9. JOIN QUIZ (STUDENT)
// ==========================================
if ($action == 'join_quiz') {
    // Check if is_active column exists
    $colCheck = $conn->query("SHOW COLUMNS FROM quizzes LIKE 'is_active'");
    if(!$colCheck || $colCheck->num_rows === 0) {
        $conn->query("ALTER TABLE quizzes ADD COLUMN is_active INT DEFAULT 1");
        $conn->query("UPDATE quizzes SET is_active = 1 WHERE is_active IS NULL");
    }
    
    $tid = $conn->real_escape_string($data['teacher_id']);
    $code = strtoupper($conn->real_escape_string($data['code']));
    
    $res = $conn->query("SELECT * FROM quizzes WHERE created_by='$tid' AND access_code='$code'");
    
    if ($res && $res->num_rows > 0) {
        $quiz = $res->fetch_assoc();
        
        // Check if quiz is active
        $isActive = isset($quiz['is_active']) ? $quiz['is_active'] : 1;
        if($isActive == 0) sendResponse(false, 'This quiz is closed.');
        
        if($quiz['single_attempt'] == 1) {
            $check = $conn->query("SELECT id FROM quiz_results WHERE quiz_id = {$quiz['id']} AND student_id = $uid");
            if($check->num_rows > 0) sendResponse(false, 'You have already attempted this quiz.');
        }

        $qRes = $conn->query("SELECT id, question, opt1, opt2, opt3, opt4, correct_opt FROM quiz_questions WHERE quiz_id='{$quiz['id']}'");
        $questions = [];
        while ($q = $qRes->fetch_assoc()) $questions[] = $q;
        
        $quiz['questions'] = $questions;
        sendResponse(true, '', $quiz);
    } else {
        sendResponse(false, 'Invalid Code or Teacher');
    }
}

// ==========================================
// 10. SUBMIT RESULT (STUDENT)
// ==========================================
if ($action == 'submit_result') {
    $qid = intval($data['quiz_id']);
    $score = intval($data['score']);
    $total = intval($data['total']);
    $perc = ($total > 0) ? ($score / $total) * 100 : 0;
    $date = date('Y-m-d H:i:s');

    // Validate quiz exists
    $quizRow = $conn->query("SELECT * FROM quizzes WHERE id = $qid");
    if(!$quizRow || $quizRow->num_rows === 0) {
        sendResponse(false, 'Quiz not found');
    }

    $qCheck = $quizRow->fetch_assoc();
    if($qCheck['single_attempt'] == 1) {
        $dup = $conn->query("SELECT id FROM quiz_results WHERE quiz_id = $qid AND student_id = $uid");
        if($dup->num_rows > 0) sendResponse(true, 'Result Already Saved');
    }

    // build detailed answer map from questions to actual flags
    $student_answers = isset($data['answers']) ? $data['answers'] : [];
    $qRes = $conn->query("SELECT id, opt1, opt2, opt3, opt4, correct_opt FROM quiz_questions WHERE quiz_id = $qid");
    $detailed_answers = [];
    while($q = $qRes->fetch_assoc()) {
        $chosen = isset($student_answers[$q['id']]) ? $student_answers[$q['id']] : null;
        $is_correct = $chosen === $q['correct_opt'];
        $detailed_answers[$q['id']] = [
            'question_id' => $q['id'],
            'chosen_option' => $chosen,
            'chosen_text' => $chosen ? ($q[$chosen] ?? '') : '',
            'correct_option' => $q['correct_opt'],
            'correct_text' => $q[$q['correct_opt']] ?? '',
            'is_correct' => $is_correct
        ];
    }

    $store_payload = [
        'submitted_answers' => $student_answers,
        'detailed_answers' => $detailed_answers,
        'score' => $score,
        'total' => $total,
        'percentage' => $perc,
        'stored_at' => $date
    ];

    $answers_json = $conn->real_escape_string(json_encode($store_payload));

    // Ensure answers column exists (backward compatibility)
    $colCheck = $conn->query("SHOW COLUMNS FROM quiz_results LIKE 'answers'");
    if(!$colCheck || $colCheck->num_rows === 0) {
        $conn->query("ALTER TABLE quiz_results ADD COLUMN answers LONGTEXT NULL");
    }

    $query_insert = "INSERT INTO quiz_results (quiz_id, student_id, score, total_questions, percentage, answers, date) 
            VALUES ('$qid', '$uid', '$score', '$total', '$perc', '$answers_json', '$date')";

    if($conn->query($query_insert)) {
        sendResponse(true, 'Saved Successfully', ['result_id' => $conn->insert_id]);
    } else {
        sendResponse(false, 'Database Error: ' . $conn->error);
    }
}

// ==========================================
// 11. MY HISTORY (DEBUG FIX)
// ==========================================
if ($action == 'my_history') {
    
    // Check ID
    if(!isset($_SESSION['user_id'])) {
        ob_clean();
        echo json_encode(['status'=>false, 'message'=>'No Session ID']); 
        exit;
    }
    $uid = $_SESSION['user_id'];

    // QUERY: Get student's quiz attempts with scores and percentage
    $sql = "SELECT r.id, r.quiz_id, r.student_id, r.score, r.total_questions, r.percentage, r.date, 
            COALESCE(q.title, 'Quiz Deleted') as title, 
            COALESCE(q.access_code, '---') as access_code 
            FROM quiz_results r 
            LEFT JOIN quizzes q ON r.quiz_id = q.id 
            WHERE r.student_id = $uid 
            ORDER BY r.date DESC";

    $res = $conn->query($sql);
    
    $list = [];
    if($res && $res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $list[] = $row;
        }
    }

    // RESPONSE
    ob_clean();
    echo json_encode([
        'status' => true,
        'message' => 'Fetched ' . count($list) . ' attempts',
        'data' => $list,
        'debug_id' => $uid,
        'total_found' => count($list)
    ]);
    exit;
}


// ==========================================
// 12. GET RESULT DETAILS (FIXED: SHOW CORRECT/WRONG)
// ==========================================
if ($action == 'get_result_details') {
    $result_id = intval($data['result_id']);
    
    $resQuery = $conn->query("SELECT r.*, q.title, q.access_code FROM quiz_results r 
                              JOIN quizzes q ON r.quiz_id = q.id 
                              WHERE r.id = $result_id");
    
    if ($resQuery && $resQuery->num_rows > 0) {
        $result = $resQuery->fetch_assoc();
        
        // Get all questions for this quiz
        $qsQuery = $conn->query("SELECT * FROM quiz_questions WHERE quiz_id = {$result['quiz_id']}");
        $questions = [];
        while ($q = $qsQuery->fetch_assoc()) {
            $questions[] = $q;
        }
        
        // DECODE STUDENT ANSWERS (Yahan fix kiya gaya hai)
        $parsed_answers = json_decode($result['answers'], true) ?? [];
        
        // Actual answers 'submitted_answers' key ke andar hote hain
        $student_answers = isset($parsed_answers['submitted_answers']) ? $parsed_answers['submitted_answers'] : $parsed_answers;
        
        // Build response with question-by-question breakdown
        $detailed_results = [];
        foreach ($questions as $q) {
            $student_answer = isset($student_answers[$q['id']]) ? $student_answers[$q['id']] : null;
            $is_correct = ($student_answer === $q['correct_opt']);

            $answer_label = function($k){
                return $k === 'opt1' ? 'A' : ($k === 'opt2' ? 'B' : ($k === 'opt3' ? 'C' : ($k === 'opt4' ? 'D' : '')));
            };
            
            $detailed_results[] = [
                'question_id' => $q['id'],
                'question_text' => $q['question'],
                'options' => [
                    'opt1' => $q['opt1'],
                    'opt2' => $q['opt2'],
                    'opt3' => $q['opt3'],
                    'opt4' => $q['opt4']
                ],
                'correct_answer' => $q['correct_opt'],
                'correct_answer_label' => $answer_label($q['correct_opt']),
                'correct_option_text' => $q[$q['correct_opt']] ?? 'N/A',
                'student_answer' => $student_answer,
                'student_answer_label' => $student_answer ? $answer_label($student_answer) : null,
                'student_answer_text' => $student_answer ? ($q[$student_answer] ?? 'N/A') : 'Not Answered',
                'is_correct' => $is_correct
            ];
        }
        
        $result['detailed_results'] = $detailed_results;
        sendResponse(true, 'Fetched', $result);
    } else {
        sendResponse(false, 'Result not found');
    }
}


// ==========================================
// 13. DEBUG: Check if quiz_results table exists and has data
// ==========================================
if ($action == 'debug_results') {
    $uid = $_SESSION['user_id'];
    
    // Check table structure
    $structRes = $conn->query("DESCRIBE quiz_results");
    $columns = [];
    while($col = $structRes->fetch_assoc()) {
        $columns[] = $col['Field'];
    }
    
    // Check all results for this student
    $allRes = $conn->query("SELECT * FROM quiz_results WHERE student_id = $uid");
    $allData = [];
    if($allRes && $allRes->num_rows > 0) {
        while($row = $allRes->fetch_assoc()) {
            $allData[] = $row;
        }
    }
    
    ob_clean();
    echo json_encode([
        'status' => true,
        'table_columns' => $columns,
        'student_id' => $uid,
        'total_results' => $allRes ? $allRes->num_rows : 0,
        'results' => $allData,
        'all_results_count' => $conn->query("SELECT COUNT(*) as cnt FROM quiz_results")->fetch_assoc()['cnt']
    ]);
    exit;
}
<?php
include 'db.php';
session_start();

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: index.php');
    exit();
}

$format = isset($_GET['format']) ? strtolower($_GET['format']) : 'pdf';

// Handle both old and new parameter names for backward compatibility
$report_mode = isset($_GET['report_mode']) ? $_GET['report_mode'] : 'attendance';

// Student report parameters
$student_course = isset($_GET['student_course']) ? $conn->real_escape_string($_GET['student_course']) : '';
$student_semester = isset($_GET['student_semester']) ? $conn->real_escape_string($_GET['student_semester']) : '';
$student_columns = isset($_GET['student_columns']) ? $_GET['student_columns'] : ['name', 'college_id', 'course', 'semester'];

// Attendance report parameters
$attendance_type = isset($_GET['attendance_type']) ? $_GET['attendance_type'] : 'monthly';
$attendance_month = isset($_GET['attendance_month']) ? intval($_GET['attendance_month']) : intval(date('m'));
$attendance_year = isset($_GET['attendance_year']) ? intval($_GET['attendance_year']) : intval(date('Y'));
$attendance_course = isset($_GET['attendance_course']) ? $conn->real_escape_string($_GET['attendance_course']) : '';
$attendance_semester = isset($_GET['attendance_semester']) ? $conn->real_escape_string($_GET['attendance_semester']) : '';
$attendance_subject = isset($_GET['attendance_subject']) ? $conn->real_escape_string($_GET['attendance_subject']) : '';

// Backward compatibility - map old parameters to new ones
if (isset($_GET['report_type'])) {
    $attendance_type = $_GET['report_type'];
}
if (isset($_GET['report_month'])) {
    $attendance_month = intval($_GET['report_month']);
}
if (isset($_GET['report_year'])) {
    $attendance_year = intval($_GET['report_year']);
}
if (isset($_GET['report_course'])) {
    if ($report_mode === 'students') {
        $student_course = $conn->real_escape_string($_GET['report_course']);
    } else {
        $attendance_course = $conn->real_escape_string($_GET['report_course']);
    }
}
if (isset($_GET['report_semester'])) {
    if ($report_mode === 'students') {
        $student_semester = $conn->real_escape_string($_GET['report_semester']);
    } else {
        $attendance_semester = $conn->real_escape_string($_GET['report_semester']);
    }
}
if (isset($_GET['report_subject'])) {
    $attendance_subject = $conn->real_escape_string($_GET['report_subject']);
}
if (isset($_GET['report_columns'])) {
    $student_columns = $_GET['report_columns'];
}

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

if(!is_array($student_columns)) {
    $student_columns = [$student_columns];
}
$student_columns = array_values(array_intersect($student_columns, array_keys($student_display_options)));
if(empty($student_columns)) {
    $student_columns = ['name', 'college_id', 'course', 'semester'];
}

$report_student = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

// Set up attendance period based on type
if($attendance_type === 'yearly') {
    $attendance_month = 0;
    $report_period_label = "Year {$attendance_year}";
    $report_start = "{$attendance_year}-01-01";
    $report_end = "{$attendance_year}-12-31";
} else {
    $attendance_month = max(1, min(12, $attendance_month));
    $attendance_year = max(2000, min(2100, $attendance_year));
    $report_period_label = date('F Y', strtotime(sprintf('%04d-%02d-01', $attendance_year, $attendance_month)));
    $report_start = sprintf('%04d-%02d-01', $attendance_year, $attendance_month);
    $report_end = date('Y-m-t', strtotime($report_start));
}

$rows = [];
$report_subjects = [];

if($report_mode === 'students') {
    $student_where = "u.role='student' AND u.status='active'";
    if($student_course !== '') {
        $student_where .= " AND u.course='$student_course'";
    }
    if($student_semester !== '') {
        $student_where .= " AND u.semester='$student_semester'";
    }
    if($report_student > 0) {
        $student_where .= " AND u.id='$report_student'";
    }

    $student_sql = "SELECT u.id, u.name, u.college_id, u.course, u.semester, u.session, u.email, u.phone, u.address FROM users u WHERE $student_where ORDER BY u.name";
    $student_res = $conn->query($student_sql);
    while($student = $student_res->fetch_assoc()) {
        $rows[] = $student;
    }
} elseif($attendance_subject !== '') {
    $user_where = "u.role='student' AND u.status='active'";
    if($attendance_course !== '') {
        $user_where .= " AND u.course='$attendance_course'";
    }
    if($attendance_semester !== '') {
        $user_where .= " AND u.semester='$attendance_semester'";
    }

    $attendance_sql = "SELECT att.date, u.name, u.college_id, u.course, u.semester, att.status
            FROM attendance att
            JOIN users u ON att.student_id = u.id
            WHERE att.subject_name = '$attendance_subject' AND att.date BETWEEN '$report_start' AND '$report_end' AND $user_where
            ORDER BY att.date, u.name";
    $attendance_res = $conn->query($attendance_sql);
    while($item = $attendance_res->fetch_assoc()) {
        $rows[] = $item;
    }
} else {
    $student_where = "u.role='student' AND u.status='active'";
    if($attendance_course !== '') {
        $student_where .= " AND u.course='$attendance_course'";
    }
    if($attendance_semester !== '') {
        $student_where .= " AND u.semester='$attendance_semester'";
    }
    if($report_student > 0) {
        $student_where .= " AND u.id='$report_student'";
    }

    $student_sql = "SELECT u.id, u.name, u.college_id, u.course, u.semester FROM users u WHERE $student_where ORDER BY u.name";
    $student_res = $conn->query($student_sql);
    while($student = $student_res->fetch_assoc()) {
        $rows[$student['id']] = [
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

    if(count($rows) > 0) {
        $student_ids = implode(',', array_keys($rows));
        $subject_sql = "SELECT DISTINCT att.subject_name FROM attendance att WHERE att.student_id IN ($student_ids) AND att.date BETWEEN '$report_start' AND '$report_end' ORDER BY att.subject_name";
        $subject_res = $conn->query($subject_sql);
        while($subject = $subject_res->fetch_assoc()) {
            $report_subjects[] = $subject['subject_name'];
        }

        if(count($report_subjects) > 0) {
            $attendance_sql = "SELECT att.student_id, att.subject_name,
                    SUM(CASE WHEN att.status='Present' THEN 1 ELSE 0 END) AS present_days,
                    SUM(CASE WHEN att.status='Absent' THEN 1 ELSE 0 END) AS absent_days,
                    COUNT(*) AS total_days
                    FROM attendance att
                    WHERE att.student_id IN ($student_ids) AND att.date BETWEEN '$report_start' AND '$report_end'
                    GROUP BY att.student_id, att.subject_name
                    ORDER BY att.student_id, att.subject_name";
            $attendance_res = $conn->query($attendance_sql);
            while($item = $attendance_res->fetch_assoc()) {
                $sid = intval($item['student_id']);
                $present = intval($item['present_days']);
                $absent = intval($item['absent_days']);
                $total = intval($item['total_days']);
                if(!isset($rows[$sid])) {
                    continue;
                }
                $rows[$sid]['subject_data'][$item['subject_name']] = [
                    'present' => $present,
                    'absent' => $absent,
                    'total' => $total
                ];
                $rows[$sid]['present_days'] += $present;
                $rows[$sid]['absent_days'] += $absent;
                $rows[$sid]['total_days'] += $total;
            }
        }
    }
}

if($report_mode !== 'students' && $attendance_subject === '') {
    foreach($rows as &$row) {
        $row['percentage'] = $row['total_days'] > 0 ? round(($row['present_days'] / $row['total_days']) * 100, 2) : 0;
    }
    unset($row);
}

$rows = array_values($rows);

$report_title = $report_mode === 'students'
    ? 'Student Report'
    : ($attendance_type === 'yearly' ? 'Yearly Attendance Report' : 'Monthly Attendance Report');
$filename = $report_mode === 'students'
    ? 'student_report'
    : 'attendance_report_' . strtolower($attendance_type) . '_' . str_replace(' ', '_', $report_period_label);

if($format === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');

    if($report_mode === 'students') {
        $headers = [];
        foreach($student_columns as $col_key) {
            $headers[] = $student_display_options[$col_key];
        }
        echo implode("\t", $headers) . "\n";
        foreach($rows as $row) {
            $line = [];
            foreach($student_columns as $col_key) {
                $line[] = htmlspecialchars(isset($row[$col_key]) ? $row[$col_key] : '');
            }
            echo implode("\t", $line) . "\n";
        }
    } elseif($attendance_subject !== '') {
        $headers = ["Date", "Student Name", "College ID", "Course", "Semester", "Status"];
        echo implode("\t", $headers) . "\n";
        foreach($rows as $row) {
            $line = [htmlspecialchars($row['date']), htmlspecialchars($row['name']), htmlspecialchars($row['college_id']), htmlspecialchars($row['course']), htmlspecialchars($row['semester']), htmlspecialchars($row['status'])];
            echo implode("\t", $line) . "\n";
        }
    } else {
        $headers = ["Student Name", "College ID", "Course", "Semester"];
        foreach($report_subjects as $subject) {
            $headers[] = $subject . " (P/T)";
        }
        $headers = array_merge($headers, ["Present Days", "Absent Days", "Total Days", "Percentage"]);
        echo implode("\t", $headers) . "\n";

        foreach($rows as $row) {
            $line = [htmlspecialchars($row['name']), htmlspecialchars($row['college_id']), htmlspecialchars($row['course']), htmlspecialchars($row['semester'])];
            foreach($report_subjects as $subject) {
                $subject_data = $row['subject_data'][$subject] ?? ['present' => 0, 'total' => 0];
                $line[] = 'P:' . $subject_data['present'] . ' / T:' . $subject_data['total'];
            }
            $line[] = $row['present_days'];
            $line[] = $row['absent_days'];
            $line[] = $row['total_days'];
            $line[] = $row['percentage'] . '%';
            echo implode("\t", $line) . "\n";
        }
    }
    exit();
}

require('fpdf/fpdf.php');

class PDF extends FPDF {
    protected $report_subjects = [];
    protected $column_widths = [];
    protected $report_mode = 'attendance';
    protected $report_columns = [];

    function __construct($orientation='P', $unit='mm', $size='A4', $subjects = [], $mode = 'attendance', $columns = []) {
        parent::__construct($orientation, $unit, $size);
        $this->report_subjects = $subjects;
        $this->report_mode = $mode;
        $this->report_columns = $columns;
    }

    function Header() {
        global $report_title, $report_period_label, $student_display_options, $attendance_subject;
        $this->SetFont('Arial','B',14);
        $this->Cell(0,10,$report_title,0,1,'C');
        if($this->report_mode !== 'students') {
            $this->SetFont('Arial','',11);
            $this->Cell(0,8,'Period: ' . $report_period_label,0,1,'C');
            $this->Ln(3);
        } else {
            $this->Ln(5);
        }
        $this->SetFont('Arial','B',9);
        $this->SetFillColor(230,230,230);

        if($this->report_mode === 'students') {
            $column_count = count($this->report_columns);
            $col_width = max(25, floor(277 / max(1, $column_count)));
            $this->column_widths = array_fill(0, $column_count, $col_width);

            foreach($this->report_columns as $col_key) {
                $this->Cell($col_width,8,substr($student_display_options[$col_key],0,15),1,0,'C',true);
            }
            $this->Ln();
            return;
        }

        if(!empty($attendance_subject)) {
            return;
        }

        $total_width = 277;
        $base_widths = [50, 30, 30, 25];
        $summary_widths = [20, 20, 20, 20];
        $remaining = $total_width - array_sum($base_widths) - array_sum($summary_widths);
        $subject_count = count($this->report_subjects);
        $subject_width = $subject_count > 0 ? max(15, floor($remaining / $subject_count)) : 0;
        $this->column_widths = array_merge($base_widths, array_fill(0, $subject_count, $subject_width), $summary_widths);

        $this->Cell($base_widths[0],8,'Student Name',1,0,'L',true);
        $this->Cell($base_widths[1],8,'College ID',1,0,'L',true);
        $this->Cell($base_widths[2],8,'Course',1,0,'L',true);
        $this->Cell($base_widths[3],8,'Semester',1,0,'L',true);

        foreach($this->report_subjects as $subject) {
            $this->Cell($subject_width,8,substr($subject,0,12),1,0,'C',true);
        }

        $this->Cell($summary_widths[0],8,'Present',1,0,'C',true);
        $this->Cell($summary_widths[1],8,'Absent',1,0,'C',true);
        $this->Cell($summary_widths[2],8,'Total',1,0,'C',true);
        $this->Cell($summary_widths[3],8,'%P',1,1,'C',true);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,'Page ' . $this->PageNo(),0,0,'C');
    }

    function getColumnWidths() {
        return $this->column_widths;
    }
}

$pdf = new PDF('L','mm','A4',$report_subjects,$report_mode,$report_mode === 'students' ? $student_columns : []);
$pdf->AddPage();
$pdf->SetFont('Arial','',9);

if(count($rows) === 0) {
    $pdf->Cell(0,10,'No records found for the selected filter.',1,1,'C');
} else {
    if($report_mode === 'students') {
        $pdf->SetFont('Arial','',9);
        $column_count = count($student_columns);
        $table_width = 277;
        $col_width = max(30, floor($table_width / max(1, $column_count)));

        foreach($rows as $row) {
            foreach($student_columns as $col_key) {
                $cellValue = isset($row[$col_key]) ? $row[$col_key] : '';
                $pdf->Cell($col_width,8,substr($cellValue,0,20),1,0,'L');
            }
            $pdf->Ln();
        }
    } elseif($attendance_subject !== '') {
        // Date-wise subject detail report
        $pdf->SetFont('Arial','B',10);
        $pdf->Cell(35,8,'Date',1,0,'C');
        $pdf->Cell(50,8,'Student Name',1,0,'C');
        $pdf->Cell(35,8,'College ID',1,0,'C');
        $pdf->Cell(35,8,'Course',1,0,'C');
        $pdf->Cell(35,8,'Semester',1,0,'C');
        $pdf->Cell(30,8,'Status',1,1,'C');
        $pdf->SetFont('Arial','',9);

        foreach($rows as $row) {
            $pdf->Cell(35,8,$row['date'],1);
            $pdf->Cell(50,8,$row['name'],1);
            $pdf->Cell(35,8,$row['college_id'],1);
            $pdf->Cell(35,8,$row['course'],1);
            $pdf->Cell(35,8,$row['semester'],1);
            $pdf->Cell(30,8,$row['status'],1,1,'C');
        }
    } else {
        $widths = $pdf->getColumnWidths();
        foreach($rows as $row) {
            $pdf->Cell($widths[0],8,$row['name'],1);
            $pdf->Cell($widths[1],8,$row['college_id'],1);
            $pdf->Cell($widths[2],8,$row['course'],1);
            $pdf->Cell($widths[3],8,$row['semester'],1);

            foreach($report_subjects as $index => $subject) {
                $subject_data = $row['subject_data'][$subject] ?? ['present' => 0, 'total' => 0];
                $pdf->Cell($widths[4 + $index],8,'P:' . $subject_data['present'] . ' / T:' . $subject_data['total'],1,0,'C');
            }

            $offset = 4 + count($report_subjects);
            $pdf->Cell($widths[$offset],8,$row['present_days'],1,0,'C');
            $pdf->Cell($widths[$offset + 1],8,$row['absent_days'],1,0,'C');
            $pdf->Cell($widths[$offset + 2],8,$row['total_days'],1,0,'C');
            $pdf->Cell($widths[$offset + 3],8,$row['percentage'] . '%',1,1,'C');
        }
    }
}

$pdf->Output('D', $filename . '.pdf');
exit();

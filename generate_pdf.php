<?php
require('fpdf/fpdf.php');
include 'db.php';

// PDF class with header and footer
class PDF extends FPDF {
    function Header() {
        $this->SetFont('Arial','B',15);
        $this->Cell(0,10,'Monthly Attendance Report',0,1,'C');
        $this->Ln(10);
    }
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,'Page '.$this->PageNo(),0,0,'C');
    }
}

$pdf = new PDF();
$pdf->AddPage();
$pdf->SetFont('Arial','B',12);

// Table Header
$pdf->Cell(40,10,'Student Name',1);
$pdf->Cell(40,10,'Subject',1);
$pdf->Cell(40,10,'Date',1);
$pdf->Cell(40,10,'Status',1);
$pdf->Ln();

// Fetch attendance data (supports both subject_id+subjects table and subject_name in attendance)
$sql = "SELECT users.name,
        COALESCE(subjects.subject_name, attendance.subject_name, 'Unknown Subject') AS subject_name,
        attendance.date,
        attendance.status
        FROM attendance
        JOIN users ON attendance.student_id = users.id
        LEFT JOIN subjects ON attendance.subject_id = subjects.id
        WHERE users.role = 'student'";

$result = $conn->query($sql);

if(!$result) {
    die('Query failed: ' . $conn->error);
}
$pdf->SetFont('Arial','',12);

while($row = $result->fetch_assoc()) {
    $pdf->Cell(40,10,$row['name'],1);
    $pdf->Cell(40,10,$row['subject_name'],1);
    $pdf->Cell(40,10,$row['date'],1);
    
    // Color code status
    if($row['status'] == 'Absent') $pdf->SetTextColor(255,0,0);
    else $pdf->SetTextColor(0,0,0);
    
    $pdf->Cell(40,10,$row['status'],1);
    $pdf->SetTextColor(0,0,0);
    $pdf->Ln();
}

$pdf->Output();
?>
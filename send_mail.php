<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer-master/src/Exception.php';
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';

function sendEmailToUser($to_email, $subject, $message_body) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        
        // Update with your Gmail credentials
        $mail->Username = 'r07325839@gmail.com';
        $mail->Password = 'mhbw eigf uuiy ljww';
        
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        $mail->setFrom('r07325839@gmail.com', 'College LMS Admin');
        $mail->addAddress($to_email);
        
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = nl2br($message_body);
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        return false;
    }
}
?>
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

$mail = new PHPMailer(true);

try {
    // Server settings
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'lalaandc2025@gmail.com'; // your Gmail
    $mail->Password = 'ujom buqb vbxx jacx'; // your Google App Password
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    // Recipients
    $mail->setFrom('lalaandc2025@gmail.com', 'Lalal & Co.');
    $mail->addAddress('stephen.clyde298@gmail.com', 'Test User'); // receiver

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Test Email from Lalal & Co.';
    $mail->Body    = 'Hello! This is a test email sent using <b>PHPMailer</b>.';
    $mail->AltBody = 'Hello! This is a test email sent using PHPMailer.';

    $mail->send();
    echo '✅ Email sent successfully!';
} catch (Exception $e) {
    echo "❌ Email could not be sent. Mailer Error: {$mail->ErrorInfo}";
}
?>

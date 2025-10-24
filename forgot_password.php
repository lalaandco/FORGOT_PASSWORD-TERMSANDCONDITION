<?php
session_start();
require 'config.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    // Check if the email exists in the database
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $token = bin2hex(random_bytes(32));
        $expiry = date("Y-m-d H:i:s", strtotime('+5 minutes'));

        // Store the token in DB
        $update = $conn->prepare("UPDATE users SET reset_token = ?, token_expiry = ? WHERE email = ?");
        $update->bind_param("sss", $token, $expiry, $email);

        if (!$update->execute()) {
            die("❌ Error saving token: " . $update->error);
        }

        if ($update->affected_rows === 0) {
            $message = "❌ Unable to generate reset link. Please try again.";
        } else {
            // Send reset link via PHPMailer
            $resetLink = "http://localhost/Lalal&Co.UserSystem/reset_password.php?token=" . urlencode($token);
            $mail = new PHPMailer(true);

            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'lalaandc2025@gmail.com';
                $mail->Password = 'ujom buqb vbxx jacx'; // Google App password
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('lalaandc2025@gmail.com', 'Lalal & Co.');
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = 'Password Reset Request - Lalal & Co.';
                $mail->Body = "
                    <h3>Password Reset Request</h3>
                    <p>Hello,</p>
                    <p>We received a request to reset your password for your Lalal & Co. account.</p>
                    <p>Click the link below to set a new password (this link will expire in 5 minutes):</p>
                    <p><a href='$resetLink'>$resetLink</a></p>
                    <p>If you did not request this, you can safely ignore this email.</p>
                    <br><p>– Lalal & Co. Support</p>
                ";

                $mail->send();
                $message = "✅ A password reset link has been sent to your email.";
            } catch (Exception $e) {
                $message = "❌ Email could not be sent. Error: " . htmlspecialchars($mail->ErrorInfo);
            }
        }
    } else {
        $message = "❌ No account found with that email.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="images/loginLogo.png" type="image/x-icon">
    <title>Forgot Password - Lalal & Co.</title>
    <link rel="stylesheet" href="forgot_password.css">
</head>
<body>
    <div class="forgot-container">
        <form action="" method="POST">
            <h2>Forgot Password</h2>
            <p>Enter your email address and we'll send you a reset link.</p>
            <input type="email" name="email" placeholder="Enter your email" required>
            <input type="submit" value="Send Reset Link">
            <div class="social-icons">
                <a href="user_login.php">Back to Login</a>
            </div>
        </form>

        <?php if (!empty($message)) : ?>
            <p class="message <?= strpos($message, '✅') !== false ? 'success' : 'error'; ?>">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; 2025 Lalal & Co. All rights reserved.</p>
    </footer>
</body>

</html> 
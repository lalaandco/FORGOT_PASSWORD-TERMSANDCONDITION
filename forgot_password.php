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
        $expiry = date("Y-m-d H:i:s", strtotime('+1 hour'));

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
            $resetLink = "http://localhost/e-commerce_project/reset_password.php?token=" . urlencode($token);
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
                    <p>Click the link below to set a new password (this link will expire in 1 hour):</p>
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
    <title>Forgot Password - Lalal & Co.</title>
    <link rel="stylesheet" href="logins.css">
</head>
<body>
    <div class="login-container">
        <div class="form-box active">
            <form action="" method="POST">
                <h2>Forgot Password</h2>
                <p>Enter your email address and we'll send you a reset link.</p>
                <input type="email" name="email" placeholder="Enter your email" required><br>
                <input type="submit" value="Send Reset Link"><br>
                <div class="social-icons">
                    <a href="user_login.php" class="toggle-login">Back to Login</a>
                </div>
            </form>
            <?php if (!empty($message)) echo "<p style='text-align:center;margin-top:15px;'>" . htmlspecialchars($message) . "</p>"; ?>
        </div>
    </div>
</body>
</html>

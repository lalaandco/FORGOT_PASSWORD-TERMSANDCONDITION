<?php
require 'config.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$email = $_GET['email'] ?? '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['verify'])) {
        $entered_code = $_POST['code'];
        $email = $_POST['email'];

        // Check code validity
        $stmt = $conn->prepare("SELECT verification_code, code_expiry FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if ($row['verification_code'] === $entered_code && strtotime($row['code_expiry']) > time()) {
                // Mark as verified
                $update = $conn->prepare("UPDATE users SET is_verified=1, verification_code=NULL, code_expiry=NULL WHERE email=?");
                $update->bind_param("s", $email);
                $update->execute();
                $message = "✅ Email verified successfully! You can now <a href='user_login.php'>log in</a>.";
            } else {
                $message = "❌ Invalid or expired verification code.";
            }
        } else {
            $message = "❌ No account found for this email.";
        }
    }

    // Handle resend code
    if (isset($_POST['resend'])) {
        session_start();
        $last_sent = $_SESSION['last_resend_time'][$email] ?? 0;

        if (time() - $last_sent < 120) {
            $remaining = 120 - (time() - $last_sent);
            $message = "⏳ Please wait {$remaining} seconds before resending.";
        } else {
            $code = rand(100000, 999999);
            $expiry = date("Y-m-d H:i:s", strtotime('+10 minutes'));

            $stmt = $conn->prepare("UPDATE users SET verification_code=?, code_expiry=? WHERE email=?");
            $stmt->bind_param("sss", $code, $expiry, $email);
            $stmt->execute();

            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'lalaandc2025@gmail.com';
                $mail->Password = 'ujom buqb vbxx jacx'; // Google App Password
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('lalaandc2025@gmail.com', 'Lalal & Co.');
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = 'New Verification Code - Lalal & Co.';
                $mail->Body = "
                    <p>Your new verification code is:</p>
                    <h2 style='color:#c19a6b;'>$code</h2>
                    <p>This code will expire in 10 minutes.</p>
                ";

                $mail->send();
                $_SESSION['last_resend_time'][$email] = time();
                $message = "✅ A new verification code has been sent to your email.";
            } catch (Exception $e) {
                $message = "❌ Failed to resend code. Error: {$mail->ErrorInfo}";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Email Verification - Lalal & Co.</title>
    <link rel="stylesheet" href="verify_email.css">
    <link rel="icon" href="images/loginLogo.png" type="image/x-icon">
</head>
<body>
    <div class="verify-container">
        <form method="POST">
            <h2>Verify Your Email</h2>
            <p>We sent a 6-digit verification code to <b><?= htmlspecialchars($email) ?></b></p>
            <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
            <input type="text" name="code" placeholder="Enter code" maxlength="6" required>
            <input type="submit" name="verify" value="Verify Email">

            <button type="submit" name="resend" id="resendBtn" disabled>Resend Code</button>

            <div class="action-links">
                <a href="index.php?page=login" class="back-btn">← Change Email</a>
            </div>
        </form>

        <?php if (!empty($message)) : ?>
            <p class="message"><?= $message ?></p>
        <?php endif; ?>
    </div>

    <script>
        // Countdown for resend button (120s)
        let countdown = 120;
        const btn = document.getElementById('resendBtn');

        const timer = setInterval(() => {
            if (countdown > 0) {
                btn.innerText = "Resend Code (" + countdown + "s)";
                countdown--;
            } else {
                btn.disabled = false;
                btn.innerText = "Resend Code";
                clearInterval(timer);
            }
        }, 1000);
    </script>
</body>
</html>

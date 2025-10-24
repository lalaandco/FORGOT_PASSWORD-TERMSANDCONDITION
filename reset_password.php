<?php
require 'config.php';

$message = '';
$token = $_GET['token'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'];
    $newPassword = password_hash($_POST['password'], PASSWORD_BCRYPT);

    // 1️⃣ Step 1: Verify token exists
    $stmt = $conn->prepare("SELECT * FROM users WHERE reset_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        // 2️⃣ Step 2: Check if token expired
        if (strtotime($row['token_expiry']) < time()) {
            // Optional: clear expired token
            $conn->query("UPDATE users SET reset_token = NULL, token_expiry = NULL WHERE reset_token = '$token'");
            $message = "❌ Your token has expired. Please request a new password reset link.";
        } else {
            // 3️⃣ Step 3: Update password and clear token
            $update = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, token_expiry = NULL WHERE reset_token = ?");
            $update->bind_param("ss", $newPassword, $token);

            if ($update->execute()) {
                $message = "✅ Your password has been reset successfully. <a href='user_login.php'>Login now</a>.";
            } else {
                $message = "❌ Something went wrong. Please try again.";
            }
        }
    } else {
        $message = "❌ Invalid token.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password - Lalal & Co.</title>
    <link rel="stylesheet" href="logins.css">
</head>
<body>
    <div class="login-container">
        <div class="form-box active">
            <?php if (empty($_POST)) : ?>
                <form action="" method="POST">
                    <h2>Reset Your Password</h2>
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                    <input type="password" name="password" placeholder="New Password" required><br>
                    <input type="password" name="confirm_password" placeholder="Confirm Password" required><br>
                    <input type="submit" value="Reset Password"><br>
                </form>
            <?php endif; ?>
            <?php if (!empty($message)) echo "<p style='text-align:center;margin-top:15px;'>$message</p>"; ?>
        </div>
    </div>
</body>
</html>

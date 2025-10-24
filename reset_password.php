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
    <link rel="icon" href="images/loginLogo.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="login.css">
    <style>
   

    .login-container {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        width: 90%;
        max-width: 400px;
        padding: 30px 25px;
        text-align: center;
    }

    h2 {
        margin-bottom: 20px;
        color: #333;
    }

    .password-wrapper {
        position: relative;
        width: 100%;
        margin-bottom: 18px;
    }

    .password-wrapper input {
        width: 100%;
        padding: 12px 42px 12px 14px;
        border: 1px solid #ccc;
        border-radius: 8px;
        font-size: 15px;
        box-sizing: border-box;
        transition: border-color 0.3s ease, box-shadow 0.3s ease;
    }

    .password-wrapper input:focus {
        border-color: #c19a6b;
        box-shadow: 0 0 3px rgba(193, 154, 107, 0.4);
        outline: none;
    }

    /* Eye icon (no layout shift) */
    .password-wrapper .toggle-icon {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        font-size: 18px;
        color: #161414;
        transition: color 0.3s ease;
        user-select: none;
        z-index: 2;
        background: none;
        border: none;
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .password-wrapper .toggle-icon:hover {
        color: #c19a6b;
    }

    /* ✅ Submit button fix */
    input[type="submit"] {
        background-color: #c19a6b;
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 12px 20px;
        font-size: 16px;
        cursor: pointer;
        width: 100%;
        box-sizing: border-box;
        transition: background-color 0.3s ease, transform 0.2s ease;
        margin-top: 10px;
    }

    input[type="submit"]:hover {
        background-color: #a88456;
        transform: scale(1.02);
    }

    p {
        color: #555;
        font-size: 14px;
    }

    a {
        color: #c19a6b;
        text-decoration: none;
    }

    a:hover {
        text-decoration: underline;
    }

    .message {
        margin-top: 15px;
        padding: 10px;
        border-radius: 6px;
        font-size: 14px;
    }

    .message.success {
        color: #0a7c0a;
        background: #e5f9e5;
    }

    .message.error {
        color: #b10000;
        background: #ffe5e5;
    }
</style>

</head>
<body>
    <div class="login-container">
        <div class="form-box active">
            <?php if (empty($_POST)) : ?>
                <form action="" method="POST" id="resetForm">
                    <h2>Reset Your Password</h2>
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <!-- use the same class name used in CSS -->
                <div class="password-wrapper">
                    <input type="password" name="password" placeholder="New Password" id="newPassword" required>
                    <i class='bx bx-show toggle-icon' id="toggleNewPassword" title="Show / hide password"></i>
                </div>
                <div class="password-wrapper">
                    <input type="password" name="confirm_password" placeholder="Confirm Password" id="confirmPassword" required>
                    <i class='bx bx-show toggle-icon' id="toggleConfirmPassword" title="Show / hide password"></i>
                </div>
                    <input type="submit" value="Reset Password"><br>
                </form>
            <?php endif; ?>
            <?php if (!empty($message)) echo "<p style='text-align:center;margin-top:15px;'>$message</p>"; ?>
        </div>
    </div>

    <script>
        function showForm(formId) {
            document.querySelectorAll('.form-box').forEach(form => {
                form.classList.remove('active');
            });
            document.getElementById(formId).classList.add('active');
        }

        function setupPasswordToggle(toggleId, inputId) {
            const toggle = document.getElementById(toggleId);
            const input = document.getElementById(inputId);

            if (toggle && input) {
                toggle.addEventListener('click', function() {
                    if (input.type === 'password') {
                        input.type = 'text';
                        this.classList.remove('bx-show');
                        this.classList.add('bx-hide');
                    } else {
                        input.type = 'password';
                        this.classList.remove('bx-hide');
                        this.classList.add('bx-show');
                    }
                });
            }
        }

        // Initialize password toggles for both fields
        setupPasswordToggle('toggleNewPassword', 'newPassword');
        setupPasswordToggle('toggleConfirmPassword', 'confirmPassword');

        // Optional: simple client-side match check before submitting
        document.getElementById('resetForm').addEventListener('submit', function(e){
            const p1 = document.getElementById('newPassword').value;
            const p2 = document.getElementById('confirmPassword').value;
            if (p1 !== p2) {
                e.preventDefault();
                alert('Passwords do not match.');
            }
        });
    </script>
</body>
</html>
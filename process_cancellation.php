<?php
session_start();
require_once 'config.php';
require_once 'vendor/autoload.php'; // ✅ include PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

// Check admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$cancellation_id = intval($_POST['cancellation_id'] ?? 0);
$action = $_POST['action'] ?? ''; // 'approve' or 'reject'
$admin_notes = trim($_POST['admin_notes'] ?? '');

if ($cancellation_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid cancellation ID']);
    exit();
}

if (!in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit();
}

try {
    $conn->begin_transaction();

    // Get cancellation and order details + user info
    $query = "
        SELECT oc.*, o.order_id, o.payment_method, o.total_amount, o.user_email, o.full_name
        FROM order_cancellations oc
        JOIN orders o ON oc.order_id = o.order_id
        WHERE oc.cancellation_id = ? AND oc.status = 'pending'
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $cancellation_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception('Cancellation request not found or already processed');
    }

    $cancellation = $result->fetch_assoc();
    $order_id = $cancellation['order_id'];
    $user_email = $cancellation['user_email'];
    $full_name = $cancellation['full_name'] ?? 'Customer';
    $stmt->close();

    if ($action === 'approve') {
        // Update cancellation status
        $update_cancel = $conn->prepare("
            UPDATE order_cancellations 
            SET status = 'approved', admin_notes = ?, processed_at = NOW() 
            WHERE cancellation_id = ?
        ");
        $update_cancel->bind_param("si", $admin_notes, $cancellation_id);
        $update_cancel->execute();
        $update_cancel->close();

        // Update order status to cancelled
        $update_order = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE order_id = ?");
        $update_order->bind_param("i", $order_id);
        $update_order->execute();
        $update_order->close();

        // If payment was already verified, mark it for refund
        $update_payment = $conn->prepare("
            UPDATE payment_verifications 
            SET verification_status = 'refund_pending' 
            WHERE order_id = ? AND verification_status = 'verified'
        ");
        $update_payment->bind_param("i", $order_id);
        $update_payment->execute();
        $update_payment->close();

        $message = 'Cancellation approved successfully. Customer will be refunded.';

    } else { // reject
        // Update cancellation status
        $update_cancel = $conn->prepare("
            UPDATE order_cancellations 
            SET status = 'rejected', admin_notes = ?, processed_at = NOW() 
            WHERE cancellation_id = ?
        ");
        $update_cancel->bind_param("si", $admin_notes, $cancellation_id);
        $update_cancel->execute();
        $update_cancel->close();

        // Revert order status back to original
        $update_order = $conn->prepare("UPDATE orders SET status = 'pending' WHERE order_id = ?");
        $update_order->bind_param("i", $order_id);
        $update_order->execute();
        $update_order->close();

        $message = 'Cancellation request rejected.';
    }

    $conn->commit();

    // -----------------------------
    // ✅ STEP 2: Send Email + Notify User
    // -----------------------------
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'lalaandc2025@gmail.com'; // your Gmail
        $mail->Password   = 'ujom buqb vbxx jacx';    // Gmail App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('lalaandc2025@gmail.com', 'Lalal & Co');
        $mail->addAddress($user_email);
        $mail->isHTML(true);

        if ($action === 'approve') {
            $mail->Subject = "✅ Order #{$order_id} - Cancellation Approved";
            $mail->Body = "
                Hi {$full_name},<br><br>
                Your cancellation request for <b>Order #{$order_id}</b> has been <b>approved</b>.<br>
                If payment was verified, your refund is now being processed.<br><br>
                Notes from Admin: {$admin_notes}<br><br>
                Thank you for your understanding.<br><br>
                <b>- Lalal & Co Team</b>
            ";

            // Insert user notification
            $notif_stmt = $conn->prepare("
                INSERT INTO user_notifications 
                (user_email, notification_type, title, message, order_id, severity, created_at)
                VALUES (?, 'cancellation_approved', 'Order Cancellation Approved', ?, ?, 'success', NOW())
            ");
            $notif_msg = "Your cancellation request for Order #{$order_id} was approved. Refund will be processed soon.";
            $notif_stmt->bind_param("ssi", $user_email, $notif_msg, $order_id);
            $notif_stmt->execute();
            $notif_stmt->close();
        } else {
            $mail->Subject = "❌ Order #{$order_id} - Cancellation Rejected";
            $mail->Body = "
                Hi {$full_name},<br><br>
                Your cancellation request for <b>Order #{$order_id}</b> has been <b>rejected</b>.<br>
                Notes from Admin: {$admin_notes}<br><br>
                Please contact support if you have any concerns.<br><br>
                <b>- Lalal & Co Team</b>
            ";

            // Insert user notification
            $notif_stmt = $conn->prepare("
                INSERT INTO user_notifications 
                (user_email, notification_type, title, message, order_id, severity, created_at)
                VALUES (?, 'cancellation_rejected', 'Order Cancellation Rejected', ?, ?, 'warning', NOW())
            ");
            $notif_msg = "Your cancellation request for Order #{$order_id} was rejected. Please contact support for details.";
            $notif_stmt->bind_param("ssi", $user_email, $notif_msg, $order_id);
            $notif_stmt->execute();
            $notif_stmt->close();
        }

        $mail->send();
    } catch (Exception $e) {
        error_log("Cancellation Email Error: " . $mail->ErrorInfo);
    }

    echo json_encode(['success' => true, 'message' => $message]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>

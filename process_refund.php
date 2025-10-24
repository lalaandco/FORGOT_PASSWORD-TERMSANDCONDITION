<?php
session_start();
require_once 'config.php';
require_once 'vendor/autoload.php'; // ✅ PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

// ✅ Check admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$refund_id = intval($_POST['refund_id'] ?? 0);
$action = $_POST['action'] ?? ''; // 'approve' or 'reject'
$admin_notes = trim($_POST['admin_notes'] ?? '');

if ($refund_id <= 0 || !in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

try {
    $conn->begin_transaction();

    // Get refund and order details
    $query = "
        SELECT rf.*, o.order_id, o.payment_method, o.full_name, o.user_email, o.total_amount
        FROM order_refunds rf
        JOIN orders o ON rf.order_id = o.order_id
        WHERE rf.refund_id = ? AND rf.status = 'pending'
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $refund_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception('Refund request not found or already processed');
    }

    $refund = $result->fetch_assoc();
    $order_id = $refund['order_id'];
    $user_email = $refund['user_email'];
    $full_name = $refund['full_name'];
    $total_amount = number_format($refund['total_amount'], 2);
    $stmt->close();

    // ==============================================================
    // ✅ APPROVE REFUND
    // ==============================================================
    if ($action === 'approve') {

        // Update refund status
        $update_refund = $conn->prepare("
            UPDATE order_refunds 
            SET status = 'approved', admin_notes = ?, processed_at = NOW() 
            WHERE refund_id = ?
        ");
        $update_refund->bind_param("si", $admin_notes, $refund_id);
        $update_refund->execute();
        $update_refund->close();

        // Update order status
        $update_order = $conn->prepare("UPDATE orders SET status = 'refunded' WHERE order_id = ?");
        $update_order->bind_param("i", $order_id);
        $update_order->execute();
        $update_order->close();

        // Log inventory as loss (NOT restocked)
        $items_query = "SELECT product_id, quantity, product_name FROM order_items WHERE order_id = ?";
        $stmt = $conn->prepare($items_query);
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        foreach ($items as $item) {
            $check = $conn->prepare("SELECT inventory_quantity, display_quantity FROM product_tbl WHERE product_id = ?");
            $check->bind_param("i", $item['product_id']);
            $check->execute();
            $res = $check->get_result()->fetch_assoc();
            $check->close();

            $inv_before = $res['inventory_quantity'];
            $inv_after = $inv_before; // no change
            $disp_before = $res['display_quantity'];
            $disp_after = $disp_before; // no change

            $notes = "Refund approved for Order #{$order_id}. Product '{$item['product_name']}' marked as loss.";
            $qty = -$item['quantity'];

            $trans = $conn->prepare("
                INSERT INTO inventory_transactions 
                (product_id, transaction_type, quantity, inventory_before, inventory_after, display_before, display_after, notes, admin_email)
                VALUES (?, 'adjustment', ?, ?, ?, ?, ?, ?, ?)
            ");
            $admin_email = $_SESSION['admin_email'];
            $trans->bind_param("iiiiisss", 
                $item['product_id'], $qty, $inv_before, $inv_after, 
                $disp_before, $disp_after, $notes, $admin_email
            );
            $trans->execute();
            $trans->close();
        }

        // Mark payment verification for refund
        $update_payment = $conn->prepare("
            UPDATE payment_verifications 
            SET verification_status = 'refund_approved' 
            WHERE order_id = ?
        ");
        $update_payment->bind_param("i", $order_id);
        $update_payment->execute();
        $update_payment->close();

        $message = "Refund approved successfully. Items marked as loss.";

    // ==============================================================
    // ❌ REJECT REFUND
    // ==============================================================
    } else {

        $update_refund = $conn->prepare("
            UPDATE order_refunds 
            SET status = 'rejected', admin_notes = ?, processed_at = NOW() 
            WHERE refund_id = ?
        ");
        $update_refund->bind_param("si", $admin_notes, $refund_id);
        $update_refund->execute();
        $update_refund->close();

        $update_order = $conn->prepare("UPDATE orders SET status = 'delivered' WHERE order_id = ?");
        $update_order->bind_param("i", $order_id);
        $update_order->execute();
        $update_order->close();

        $message = "Refund request rejected.";
    }

    $conn->commit();

    // ==============================================================
    // ✅ STEP 2: EMAIL + NOTIFICATION
    // ==============================================================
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
            $mail->Subject = "💰 Refund Approved - Order #{$order_id}";
            $mail->Body = "
                Hi {$full_name},<br><br>
                Your refund request for <b>Order #{$order_id}</b> amounting to ₱{$total_amount} has been <b>approved</b>.<br>
                Please wait for our team to process your refund.<br><br>
                Admin Notes: {$admin_notes}<br><br>
                Thank you for your understanding.<br><br>
                <b>Lalal & Co Team</b>
            ";

            $notif = $conn->prepare("
                INSERT INTO user_notifications 
                (user_email, notification_type, title, message, order_id, severity, created_at)
                VALUES (?, 'refund_approved', 'Refund Approved', ?, ?, 'success', NOW())
            ");
            $notif_msg = "Your refund request for Order #{$order_id} was approved.";
            $notif->bind_param("ssi", $user_email, $notif_msg, $order_id);
            $notif->execute();
            $notif->close();

        } else {
            $mail->Subject = "❌ Refund Rejected - Order #{$order_id}";
            $mail->Body = "
                Hi {$full_name},<br><br>
                Unfortunately, your refund request for <b>Order #{$order_id}</b> was <b>rejected</b>.<br>
                Admin Notes: {$admin_notes}<br><br>
                If you have questions, feel free to contact support.<br><br>
                <b>Lalal & Co Team</b>
            ";

            $notif = $conn->prepare("
                INSERT INTO user_notifications 
                (user_email, notification_type, title, message, order_id, severity, created_at)
                VALUES (?, 'refund_rejected', 'Refund Rejected', ?, ?, 'danger', NOW())
            ");
            $notif_msg = "Your refund request for Order #{$order_id} was rejected.";
            $notif->bind_param("ssi", $user_email, $notif_msg, $order_id);
            $notif->execute();
            $notif->close();
        }

        $mail->send();
    } catch (Exception $e) {
        error_log("Refund Email Error: " . $mail->ErrorInfo);
    }

    echo json_encode(['success' => true, 'message' => $message]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>

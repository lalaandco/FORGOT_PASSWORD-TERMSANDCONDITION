<?php
session_start();
require_once 'config.php';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
        $product_id = intval($_POST['product_id']); // Ensure integer value
        
        // First, get the image path to delete the image file
        $stmt = $conn->prepare("SELECT image_path FROM product_tbl WHERE product_id = ?");
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("i", $product_id);
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        $stmt->close();
        
        // Begin transaction
        $conn->begin_transaction();
        
        // Delete the product from database
        $delete_stmt = $conn->prepare("DELETE FROM product_tbl WHERE product_id = ?");
        if (!$delete_stmt) {
            throw new Exception("Prepare delete failed: " . $conn->error);
        }
        
        $delete_stmt->bind_param("i", $product_id);
        if (!$delete_stmt->execute()) {
            throw new Exception("Delete failed: " . $delete_stmt->error);
        }
        
        // If product was successfully deleted
        if ($delete_stmt->affected_rows > 0) {
            // If product had an image, delete it from the server
            if (!empty($product['image_path']) && file_exists($product['image_path'])) {
                if (!unlink($product['image_path'])) {
                    throw new Exception("Failed to delete image file");
                }
            }
            
            $conn->commit();
            $_SESSION['success_message'] = "Product deleted successfully.";
        } else {
            throw new Exception("Product not found or already deleted");
        }
        
        $delete_stmt->close();
        
    } else {
        throw new Exception("Invalid request method or missing product ID");
    }
} catch (Exception $e) {
    // Rollback transaction if error occurs
    if ($conn->connect_errno === 0) {
        $conn->rollback();
    }
    $_SESSION['error_message'] = "Error: " . $e->getMessage();
}

header("Location: adminInventory.php");
exit();
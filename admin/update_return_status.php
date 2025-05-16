<?php
session_start();
require_once '../config/database.php';

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check if required parameters are present
if (!isset($_POST['request_id']) || !isset($_POST['status'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit();
}

$request_id = $_POST['request_id'];
$status = $_POST['status'];

// Log the received parameters
error_log("Updating return request ID: $request_id to status: $status");

// Validate status
$valid_statuses = ['approved', 'rejected', 'completed'];
if (!in_array($status, $valid_statuses)) {
    error_log("Invalid status received: $status");
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit();
}

try {
    // Start transaction
    $pdo->beginTransaction();

    // First check if the request exists and get its current status
    $check_stmt = $pdo->prepare("SELECT id, status FROM return_requests WHERE id = ?");
    $check_stmt->execute([$request_id]);
    $current_request = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$current_request) {
        error_log("Return request ID $request_id not found");
        echo json_encode(['success' => false, 'message' => 'Return request not found']);
        exit();
    }

    error_log("Current status: " . $current_request['status'] . ", New status: " . $status);

    // Update return request status
    $stmt = $pdo->prepare("
        UPDATE return_requests 
        SET status = ?, 
            updated_at = CURRENT_TIMESTAMP 
        WHERE id = ?
    ");
    $result = $stmt->execute([$status, $request_id]);

    if ($result) {
        // If approved or completed, update the order status
        if ($status === 'approved' || $status === 'completed') {
            // Get the order_id from the return request
            $stmt = $pdo->prepare("
                SELECT rr.order_id, oi.type 
                FROM return_requests rr
                JOIN orders o ON rr.order_id = o.id
                JOIN order_items oi ON o.id = oi.order_id AND rr.book_id = oi.book_id
                WHERE rr.id = ? AND oi.type = 'rental'
            ");
            $stmt->execute([$request_id]);
            $return_request = $stmt->fetch();

            if ($return_request) {
                // Update the order status
                $stmt = $pdo->prepare("
                    UPDATE orders 
                    SET status = 'returned' 
                    WHERE id = ?
                ");
                $stmt->execute([$return_request['order_id']]);
                error_log("Updated order status to 'returned' for order ID: " . $return_request['order_id']);
            }
        }

        $pdo->commit();
        error_log("Successfully updated return request ID: $request_id to status: $status");
        echo json_encode(['success' => true, 'message' => 'Return request status updated successfully']);
    } else {
        $pdo->rollBack();
        error_log("Failed to update return request ID: $request_id");
        echo json_encode(['success' => false, 'message' => 'Failed to update return request status']);
    }
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Database error updating return request: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?> 
<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if order ID exists in session
if (!isset($_SESSION['current_order_id'])) {
    header('Location: cart.php');
    exit();
}

// Get payment method from session
$payment_method = $_SESSION['payment_method'] ?? '';

try {
    // Get order details
    $stmt = $pdo->prepare("
        SELECT o.*, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$_SESSION['current_order_id'], $_SESSION['user_id']]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new Exception("Order not found");
    }

    // Process payment based on method
    if ($payment_method === 'card') {
        // Validate card details
        if (empty($_POST['card_number']) || empty($_POST['expiry']) || empty($_POST['cvv']) || empty($_POST['card_name'])) {
            throw new Exception("Please fill in all card details");
        }

        // Here you would typically integrate with a payment gateway like Stripe
        // For now, we'll simulate a successful payment
        $payment_status = 'success';
        
    } elseif ($payment_method === 'upi') {
        // Validate UPI transaction
        if (empty($_POST['transaction_id'])) {
            throw new Exception("Please enter the transaction ID");
        }
        
        // Here you would typically verify the UPI transaction
        // For now, we'll simulate a successful payment
        $payment_status = 'success';
        
    } else {
        throw new Exception("Invalid payment method");
    }

    if ($payment_status === 'success') {
        // Update order status
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET status = 'paid', 
                payment_status = 'completed',
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$order['id']]);

        // Clear session variables
        unset($_SESSION['current_order_id']);
        unset($_SESSION['payment_method']);

        // Redirect to success page
        header('Location: order_success.php?id=' . $order['id']);
        exit();
    }

} catch (Exception $e) {
    $error = $e->getMessage();
    // Redirect back to payment page with error
    header('Location: payment_gateway.php?error=' . urlencode($error));
    exit();
} 
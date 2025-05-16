<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (isset($_GET['id'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmt->execute([$_GET['id'], $_SESSION['user_id']]);
        
        $_SESSION['success'] = "Item removed from cart successfully!";
    } catch (Exception $e) {
        $_SESSION['error'] = "Error removing item from cart: " . $e->getMessage();
    }
}

header('Location: cart.php');
exit(); 
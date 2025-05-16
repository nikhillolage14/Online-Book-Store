<?php
require_once '../config/database.php';

try {
    // First, update any existing statuses to match our new values
    $pdo->exec("UPDATE orders SET status = 'completed' WHERE status = 'delivered'");
    $pdo->exec("UPDATE orders SET status = 'processing' WHERE status = 'shipped'");
    
    // Then modify the column to use our new ENUM values
    $pdo->exec("ALTER TABLE orders MODIFY COLUMN status ENUM('pending', 'processing', 'completed', 'cancelled') DEFAULT 'pending'");
    
    echo "Orders table updated successfully!";
} catch(PDOException $e) {
    echo "Error updating orders table: " . $e->getMessage();
}
?> 
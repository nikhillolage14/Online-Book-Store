<?php
require_once '../config/database.php';

try {
    // Add rental_days column to order_items table
    $pdo->exec("ALTER TABLE order_items ADD COLUMN IF NOT EXISTS rental_days INT DEFAULT NULL");
    
    echo "Order items table updated successfully!";
} catch(PDOException $e) {
    echo "Error updating order items table: " . $e->getMessage();
} 
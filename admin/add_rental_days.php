<?php
require_once '../config/database.php';

try {
    // Add rental_days column
    $pdo->exec("ALTER TABLE order_items ADD COLUMN rental_days INT DEFAULT NULL");
    
    // Update existing rental items
    $pdo->exec("UPDATE order_items SET rental_days = 7 WHERE type = 'rental' AND rental_days IS NULL");
    
    echo "Rental days column added successfully!";
} catch(PDOException $e) {
    if ($e->getCode() == '42S21') {
        echo "Column already exists!";
    } else {
        echo "Error: " . $e->getMessage();
    }
} 
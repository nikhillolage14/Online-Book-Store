<?php
require_once __DIR__ . '/../config/database.php';

try {
    // Add bank details columns and updated_at to orders table
    $pdo->exec("
        ALTER TABLE orders
        ADD COLUMN bank_account VARCHAR(18) NULL,
        ADD COLUMN bank_ifsc VARCHAR(11) NULL,
        ADD COLUMN updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ");
    
    echo "Successfully added bank details columns and updated_at to orders table\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
} 
<?php
require_once __DIR__ . '/../config/database.php';

try {
    // Add updated_at column to orders table
    $pdo->exec("
        ALTER TABLE orders
        ADD COLUMN updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ");
    
    echo "Successfully added updated_at column to orders table\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
} 
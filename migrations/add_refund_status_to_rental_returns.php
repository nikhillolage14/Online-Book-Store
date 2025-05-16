<?php
require_once __DIR__ . '/../config/database.php';

try {
    // Check if columns already exist
    $stmt = $pdo->query("SHOW COLUMNS FROM rental_returns LIKE 'refund_status'");
    if ($stmt->rowCount() > 0) {
        echo "Columns already exist. Migration not needed.\n";
        exit;
    }

    // Add new columns to rental_returns table
    $pdo->exec("
        ALTER TABLE rental_returns
        ADD COLUMN refund_status ENUM('pending', 'processed') DEFAULT 'pending',
        ADD COLUMN refund_note TEXT,
        ADD COLUMN refund_date DATETIME
    ");
    
    echo "Migration completed successfully.\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
} 